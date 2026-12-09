<?php

namespace App\Http\Controllers;

use App\Models\Importer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ImporterController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->trim();
        $importers = Importer::withCount('declarations')
            ->when($q->isNotEmpty(), fn ($query) => $query
                ->where('name', 'like', "%{$q}%")->orWhere('tax_id', 'like', "%{$q}%"))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('importers.index', compact('importers', 'q'));
    }

    public function create()
    {
        return view('importers.form', ['importer' => new Importer]);
    }

    public function store(Request $request)
    {
        Importer::create($this->validated($request));

        return redirect()->route('importers.index')->with('success', 'تم تسجيل المستورد');
    }

    public function edit(Importer $importer)
    {
        return view('importers.form', compact('importer'));
    }

    public function update(Request $request, Importer $importer)
    {
        $importer->update($this->validated($request, $importer));

        return redirect()->route('importers.index')->with('success', 'تم تحديث بيانات المستورد');
    }

    public function destroy(Importer $importer)
    {
        if ($importer->declarations()->exists()) {
            return back()->with('error', 'لا يمكن حذف مستورد له بيانات جمركية');
        }
        $importer->delete();

        return back()->with('success', 'تم حذف المستورد');
    }

    private function validated(Request $request, ?Importer $importer = null): array
    {
        return $request->validate([
            'name'                => 'required|string|max:255',
            'tax_id'              => ['required', 'string', 'max:30', Rule::unique('importers')->ignore($importer?->id)],
            'commercial_register' => 'nullable|string|max:30',
            'phone'               => 'nullable|string|max:30',
            'address'             => 'nullable|string|max:255',
        ], [], ['name' => 'الاسم', 'tax_id' => 'الرقم الضريبي', 'commercial_register' => 'السجل التجاري', 'phone' => 'الهاتف', 'address' => 'العنوان']);
    }
}
