<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * إدارة المستخدمين (للمدير فقط عبر can:admin في المسارات).
 * لا يوجد حذف: الحساب يُوقف فقط، لأن البيانات والدفعات مرتبطة بمن أنشأها.
 */
class UserController extends Controller
{
    public function index()
    {
        // الحسابات بانتظار التفعيل أولاً
        $users = User::orderBy('is_active')->orderByDesc('created_at')->paginate(20);
        $pending = User::where('is_active', false)->count();

        return view('users.index', compact('users', 'pending'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'clerk'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $user = User::create($data);
        $user->forceFill(['role' => $data['role'], 'is_active' => $request->boolean('is_active')])->save();

        return redirect()->route('users.index')->with('success', 'تم إنشاء حساب '.$user->name);
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        $active = $request->boolean('is_active');

        // المدير لا يستطيع إيقاف نفسه أو سحب صلاحيته، حتى لا يبقى النظام بلا مدير
        if ($user->is($request->user()) && (! $active || $data['role'] !== 'admin')) {
            return back()->withInput()->with('error', 'لا يمكنك إيقاف حسابك أو تغيير صلاحيته بنفسك.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->fill($data)->forceFill(['role' => $data['role'], 'is_active' => $active])->save();

        return redirect()->route('users.index')->with('success', 'تم تحديث حساب '.$user->name);
    }

    private function validated(Request $request, ?User $user): array
    {
        return $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role'     => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
    }
}
