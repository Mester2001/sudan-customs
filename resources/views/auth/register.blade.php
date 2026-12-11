@extends('layouts.app')
@section('title', 'إنشاء حساب')
@section('content')
<div class="login">
  <div class="card">
    <h1 style="margin-bottom:4px">إنشاء حساب جديد</h1>
    <p class="muted" style="margin-top:0">يُفعَّل الحساب بعد موافقة مدير النظام.</p>
    <form method="post" action="{{ url('/register') }}">@csrf
      <div class="f"><label>الاسم الكامل</label><input name="name" value="{{ old('name') }}" required autofocus>
        @error('name')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="f"><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" required>
        @error('email')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="f"><label>كلمة المرور (8 أحرف على الأقل)</label><input type="password" name="password" required autocomplete="new-password">
        @error('password')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="f"><label>تأكيد كلمة المرور</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
      <button class="btn p" style="width:100%">إنشاء الحساب</button>
    </form>
    <p class="muted" style="text-align:center">لديك حساب؟ <a href="{{ route('login') }}">تسجيل الدخول</a></p>
  </div>
</div>
@endsection
