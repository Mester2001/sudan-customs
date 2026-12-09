<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrokerController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->string('q')->trim();
        $brokers = Broker::withCount('declarations')
            ->when($q->isNotEmpty(), fn ($query) => $query
                ->where('name', 'like', "%{$q}%")->orWhere('license_no', 'like', "%{$q}%"))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('brokers.index', compact('brokers', 'q'));
    }

    public function create()
    {
        return view('brokers.form', ['broker' => new Broker]);
    }

    public function store(Request $request)
    {
        Broker::create($this->validated($request));

        return redirect()->route('brokers.index')->with('success', 'تم تسجيل المخلّص');
    }

    public function edit(Broker $broker)
    {
        return view('brokers.form', compact('broker'));
    }

    public function update(Request $request, Broker $broker)
    {
        $broker->update($this->validated($request, $broker));

        return redirect()->route('brokers.index')->with('success', 'تم تحديث بيانات المخلّص');
    }

    public function destroy(Broker $broker)
    {
        if ($broker->declarations()->exists()) {
            return back()->with('error', 'لا يمكن حذف مخلّص له بيانات جمركية');
        }
        $broker->delete();

        return back()->with('success', 'تم حذف المخلّص');
    }

    private function validated(Request $request, ?Broker $broker = null): array
    {
        return $request->validate([
            'name'           => 'required|string|max:255',
            'license_no'     => ['required', 'string', 'max:30', Rule::unique('brokers')->ignore($broker?->id)],
            'license_expiry' => 'required|date',
            'phone'          => 'nullable|string|max:30',
        ], [], ['name' => 'الاسم', 'license_no' => 'رقم الترخيص', 'license_expiry' => 'تاريخ انتهاء الترخيص', 'phone' => 'الهاتف']);
    }
}
