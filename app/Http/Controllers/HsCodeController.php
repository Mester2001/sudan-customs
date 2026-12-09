<?php

namespace App\Http\Controllers;

use App\Models\HsCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HsCodeController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->trim();
        $codes = HsCode::when($q->isNotEmpty(), fn ($query) => $query
                ->where('code', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"))
            ->orderBy('code')->paginate(20)->withQueryString();

        return view('hs-codes.index', compact('codes', 'q'));
    }

    public function create()
    {
        return view('hs-codes.form', ['hs' => new HsCode(['vat_rate' => 17, 'unit' => 'وحدة', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        HsCode::create($this->validated($request));

        return redirect()->route('hs-codes.index')->with('success', 'تمت إضافة البند الجمركي');
    }

    public function edit(HsCode $hsCode)
    {
        return view('hs-codes.form', ['hs' => $hsCode]);
    }

    public function update(Request $request, HsCode $hsCode)
    {
        $hsCode->update($this->validated($request, $hsCode));

        return redirect()->route('hs-codes.index')->with('success', 'تم تحديث البند. البيانات المُقدَّرة سابقاً تحتفظ بنسبها القديمة.');
    }

    public function destroy(HsCode $hsCode)
    {
        if (\App\Models\DeclarationItem::where('hs_code_id', $hsCode->id)->exists()) {
            return back()->with('error', 'لا يمكن حذف بند مستخدم في بيانات جمركية. يمكنك إيقافه بدلاً من ذلك.');
        }
        $hsCode->delete();

        return back()->with('success', 'تم حذف البند');
    }

    private function validated(Request $request, ?HsCode $hs = null): array
    {
        $data = $request->validate([
            'code'        => ['required', 'string', 'max:12', 'regex:/^[0-9.]+$/', Rule::unique('hs_codes')->ignore($hs?->id)],
            'description' => 'required|string|max:255',
            'unit'        => 'required|string|max:20',
            'duty_rate'   => 'required|numeric|min:0|max:100',
            'excise_rate' => 'required|numeric|min:0|max:300',
            'vat_rate'    => 'required|numeric|min:0|max:100',
        ], [], [
            'code' => 'رمز البند', 'description' => 'الوصف', 'unit' => 'الوحدة',
            'duty_rate' => 'نسبة الرسم الجمركي', 'excise_rate' => 'نسبة رسم الإنتاج', 'vat_rate' => 'نسبة القيمة المضافة',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
