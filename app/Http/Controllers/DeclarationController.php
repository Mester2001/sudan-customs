<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use App\Models\Declaration;
use App\Models\HsCode;
use App\Models\Importer;
use App\Services\DutyCalculator;
use App\Services\InvoiceService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeclarationController extends Controller
{
    public function __construct(private DutyCalculator $calculator, private InvoiceService $invoices) {}

    public function index(Request $request)
    {
        $q = $request->string('q')->trim();
        $declarations = Declaration::with('importer')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->type))
            ->when($q->isNotEmpty(), fn ($query) => $query->where(fn ($w) => $w
                ->where('number', 'like', "%{$q}%")
                ->orWhere('bill_of_lading', 'like', "%{$q}%")
                ->orWhereHas('importer', fn ($i) => $i->where('name', 'like', "%{$q}%"))))
            ->latest()->paginate(20)->withQueryString();

        return view('declarations.index', compact('declarations', 'q'));
    }

    public function create()
    {
        return view('declarations.form', $this->formData(new Declaration([
            'type' => 'import', 'currency' => 'USD', 'transport_mode' => 'sea',
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $declaration = DB::transaction(function () use ($data, $request) {
            $prefix = $data['type'] === 'import' ? 'IM' : 'EX';
            $declaration = Declaration::create($data['header'] + [
                'number'     => NumberGenerator::next('declarations', 'number', $prefix),
                'status'     => 'draft',
                'created_by' => $request->user()->id,
            ]);
            $declaration->items()->createMany($data['items']);

            return $this->calculator->assess($declaration);
        });

        return redirect()->route('declarations.show', $declaration)->with('success', 'تم حفظ البيان كمسودة. راجع الرسوم المقدّرة ثم قدّمه.');
    }

    public function show(Declaration $declaration)
    {
        $declaration->load(['importer', 'broker', 'items.hsCode', 'payments.receiver', 'creator', 'invoice']);

        return view('declarations.show', compact('declaration'));
    }

    public function edit(Declaration $declaration)
    {
        abort_unless($declaration->isEditable(), 403, 'لا يمكن تعديل بيان بعد تقديمه');
        $declaration->load('items');

        return view('declarations.form', $this->formData($declaration));
    }

    public function update(Request $request, Declaration $declaration)
    {
        abort_unless($declaration->isEditable(), 403, 'لا يمكن تعديل بيان بعد تقديمه');
        $data = $this->validated($request);

        DB::transaction(function () use ($declaration, $data) {
            $declaration->update($data['header']);
            $declaration->items()->delete();
            $declaration->items()->createMany($data['items']);
            $this->calculator->assess($declaration->fresh());
        });

        return redirect()->route('declarations.show', $declaration)->with('success', 'تم تحديث البيان');
    }

    public function destroy(Declaration $declaration)
    {
        abort_unless($declaration->isEditable(), 403, 'لا يمكن حذف بيان بعد تقديمه');
        $declaration->delete();

        return redirect()->route('declarations.index')->with('success', 'تم حذف المسودة');
    }

    // ---------- انتقالات الحالة ----------

    public function submit(Declaration $declaration)
    {
        $this->requireStatus($declaration, 'draft');
        if ($declaration->items()->doesntExist()) {
            return back()->with('error', 'لا يمكن تقديم بيان بدون أصناف');
        }
        if ($declaration->broker && ! $declaration->broker->isLicenseValid()) {
            return back()->with('error', 'ترخيص المخلّص منتهي. حدّث الترخيص أو غيّر المخلّص قبل التقديم.');
        }
        $declaration->update(['status' => 'submitted', 'submitted_at' => now()]);

        return back()->with('success', 'تم تقديم البيان للمراجعة');
    }

    /** التقدير: إعادة حساب الرسوم بنسب التعريفة الحالية وتثبيتها على البيان */
    public function assess(Request $request, Declaration $declaration)
    {
        $this->requireStatus($declaration, 'submitted');
        $invoice = DB::transaction(function () use ($declaration, $request) {
            $this->calculator->assess($declaration);
            $declaration->update(['status' => 'assessed', 'assessed_at' => now()]);
            // بيان أُعيد تقديره بعد رفض سابق: الفاتورة الملغاة القديمة تُستبدل بفاتورة جديدة
            $declaration->invoice()->where('status', 'cancelled')->delete();

            return $this->invoices->issueFor($declaration->fresh(), $request->user()->id);
        });

        return redirect()->route('invoices.show', $invoice)->with('success', 'تم اعتماد التقدير وإصدار فاتورة الرسوم');
    }

    public function reject(Request $request, Declaration $declaration)
    {
        $this->requireStatus($declaration, ['submitted', 'assessed']);
        if ($declaration->payments()->exists()) {
            return back()->with('error', 'لا يمكن رفض بيان عليه مدفوعات');
        }
        $reason = $request->validate(['reason' => 'required|string|max:500'], [], ['reason' => 'سبب الرفض'])['reason'];
        DB::transaction(function () use ($declaration, $reason) {
            $declaration->update([
                'status' => 'rejected',
                'notes'  => trim(($declaration->notes ? $declaration->notes."\n" : '').'سبب الرفض: '.$reason),
            ]);
            if ($declaration->invoice) {
                $this->invoices->cancel($declaration->invoice, 'رفض البيان: '.$reason);
            }
        });

        return back()->with('success', 'تم رفض البيان');
    }

    public function returnToDraft(Declaration $declaration)
    {
        $this->requireStatus($declaration, ['submitted', 'rejected']);
        $declaration->update(['status' => 'draft', 'submitted_at' => null]);

        return back()->with('success', 'أُعيد البيان إلى مسودة للتعديل');
    }

    public function release(Declaration $declaration)
    {
        $this->requireStatus($declaration, 'paid');
        $declaration->update(['status' => 'released', 'released_at' => now()]);

        return back()->with('success', 'تم الإفراج عن البضاعة');
    }

    // ---------- مساعدات ----------

    private function requireStatus(Declaration $declaration, string|array $statuses): void
    {
        abort_unless(in_array($declaration->status, (array) $statuses, true), 422, 'هذا الإجراء غير متاح في حالة البيان الحالية');
    }

    private function formData(Declaration $declaration): array
    {
        return [
            'declaration' => $declaration,
            'importers'   => Importer::orderBy('name')->get(),
            'brokers'     => Broker::orderBy('name')->get(),
            'hsCodes'     => HsCode::where('is_active', true)->orderBy('code')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'type'                 => ['required', Rule::in(array_keys(Declaration::TYPES))],
            'importer_id'          => 'required|exists:importers,id',
            'broker_id'            => 'nullable|exists:brokers,id',
            'port'                 => ['required', Rule::in(Declaration::PORTS)],
            'origin_country'       => 'required|string|max:100',
            'transport_mode'       => ['required', Rule::in(array_keys(Declaration::TRANSPORT))],
            'bill_of_lading'       => 'nullable|string|max:100',
            'currency'             => ['required', Rule::in(Declaration::CURRENCIES)],
            'exchange_rate'        => 'required|numeric|gt:0',
            'notes'                => 'nullable|string|max:2000',
            'items'                => 'required|array|min:1',
            'items.*.hs_code_id'   => ['required', Rule::exists('hs_codes', 'id')->where('is_active', true)],
            'items.*.description'  => 'required|string|max:255',
            'items.*.quantity'     => 'required|numeric|gt:0',
            'items.*.value_foreign' => 'required|numeric|gt:0',
        ], [
            'items.required' => 'أضف صنفاً واحداً على الأقل',
        ], [
            'type' => 'نوع البيان', 'importer_id' => 'المستورد', 'broker_id' => 'المخلّص', 'port' => 'المنفذ',
            'origin_country' => 'بلد المنشأ', 'transport_mode' => 'وسيلة النقل', 'currency' => 'العملة',
            'exchange_rate' => 'سعر الصرف', 'items.*.hs_code_id' => 'البند الجمركي',
            'items.*.description' => 'وصف الصنف', 'items.*.quantity' => 'الكمية', 'items.*.value_foreign' => 'القيمة',
        ]);

        $header = collect($v)->except('items')->all();
        $items = collect($v['items'])->map(fn ($i) => collect($i)->only(['hs_code_id', 'description', 'quantity', 'value_foreign'])->all())->values()->all();

        return ['type' => $v['type'], 'header' => $header, 'items' => $items];
    }
}
