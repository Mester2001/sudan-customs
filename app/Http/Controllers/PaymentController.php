<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::with('declaration.importer', 'invoice')
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->input('method')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('receipt_no', 'like', '%'.$request->input('q').'%')
                ->orWhereHas('invoice', fn ($i) => $i->where('number', 'like', '%'.$request->input('q').'%'))
                ->orWhereHas('declaration', fn ($d) => $d->where('number', 'like', '%'.$request->input('q').'%'))))
            ->latest('paid_at')->paginate(20)->withQueryString();

        return view('payments.index', compact('payments'));
    }

    public function store(Request $request, Invoice $invoice, InvoiceService $service)
    {
        $data = $request->validate([
            'amount'    => ['required', 'numeric', 'gt:0'],
            'method'    => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference' => [Rule::requiredIf($request->input('method') !== 'cash'), 'nullable', 'string', 'max:100'],
        ], [
            'reference.required' => 'رقم المرجع مطلوب للتحويل البنكي والدفع الإلكتروني',
        ], ['amount' => 'المبلغ', 'method' => 'طريقة الدفع', 'reference' => 'رقم المرجع']);

        $payment = $service->recordPayment($invoice, $data, $request->user()->id);

        return redirect()->route('payments.receipt', $payment)->with('success', 'تم تسجيل السداد وإصدار الإيصال');
    }

    public function receipt(Payment $payment)
    {
        $payment->load('declaration.importer', 'declaration.broker', 'invoice', 'receiver');

        return view('payments.receipt', compact('payment'));
    }
}
