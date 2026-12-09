@extends('layouts.app')
@section('title', 'تسجيل الدخول')
@section('content')
<div class="login">
  <div class="card">
    <h1 style="margin-bottom:4px">نظام إدارة الجمارك</h1>
    <p class="muted" style="margin-top:0">سجّل دخولك للمتابعة</p>
    <form method="post" action="{{ url('/login') }}">@csrf
      <div class="f"><label>البريد الإلكتروني</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="f"><label>كلمة المرور</label><input type="password" name="password" required></div>
      <div class="f row"><input type="checkbox" name="remember" id="rm" style="width:auto"><label for="rm" style="margin:0">تذكرني</label></div>
      <button class="btn p" style="width:100%">دخول</button>
    </form>
  </div>
</div>
@endsection
