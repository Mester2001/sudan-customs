@extends('layouts.app')
@section('title', $user->exists ? 'تعديل مستخدم' : 'مستخدم جديد')
@section('content')
<div class="top"><h1>{{ $user->exists ? 'تعديل '.$user->name : 'إضافة مستخدم جديد' }}</h1></div>
<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card" style="max-width:720px">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="grid g2">
    <div class="f"><label>الاسم</label><input name="name" value="{{ old('name', $user->name) }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>الصلاحية</label>
      <select name="role">@foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select>
      @error('role')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>{{ $user->exists ? 'كلمة مرور جديدة (اتركها فارغة لعدم التغيير)' : 'كلمة المرور' }}</label>
      <input type="password" name="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password">@error('password')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  <div class="f row"><input type="checkbox" name="is_active" value="1" id="act" style="width:auto" @checked(old('is_active', $user->exists ? $user->is_active : true))><label for="act" style="margin:0">الحساب مفعّل (يستطيع الدخول)</label></div>
  <p class="muted">مدخل البيانات: ينشئ البيانات ويقدّمها ويطّلع على الفواتير. لا يعتمد التقدير ولا يرفض ولا يفرج ولا يسجّل دفعات ولا يعدّل التعريفة.</p>
  <div class="row"><button class="btn p">حفظ</button><a class="btn" href="{{ route('users.index') }}">إلغاء</a></div>
</form>
@endsection
