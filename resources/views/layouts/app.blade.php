<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'لوحة التحكم') - نظام إدارة الجمارك</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
<div class="app">
  <aside class="side">
    <div class="logo">نظام إدارة الجمارك</div>
    <div class="sub">نسخة تجريبية</div>
    @php($r = request()->route()?->getName() ?? '')
    <a href="{{ route('dashboard') }}" class="{{ $r === 'dashboard' ? 'on' : '' }}">لوحة التقارير</a>
    <a href="{{ route('declarations.index') }}" class="{{ str_starts_with($r, 'declarations') ? 'on' : '' }}">البيانات الجمركية</a>
    <a href="{{ route('invoices.index') }}" class="{{ str_starts_with($r, 'invoices') ? 'on' : '' }}">الفواتير</a>
    <a href="{{ route('payments.index') }}" class="{{ str_starts_with($r, 'payments') ? 'on' : '' }}">المدفوعات والإيصالات</a>
    <a href="{{ route('hs-codes.index') }}" class="{{ str_starts_with($r, 'hs-codes') ? 'on' : '' }}">التعريفة الجمركية</a>
    <a href="{{ route('importers.index') }}" class="{{ str_starts_with($r, 'importers') ? 'on' : '' }}">المستوردون</a>
    <a href="{{ route('brokers.index') }}" class="{{ str_starts_with($r, 'brokers') ? 'on' : '' }}">المخلّصون</a>
    @can('admin')
      @php($pendingUsers = \App\Models\User::where('is_active', false)->count())
      <a href="{{ route('users.index') }}" class="{{ str_starts_with($r, 'users') ? 'on' : '' }}">المستخدمون @if($pendingUsers)<span class="badge st-rejected">{{ $pendingUsers }}</span>@endif</a>
    @endcan
    <form method="post" action="{{ route('logout') }}">@csrf
      <div class="user">{{ auth()->user()->name }} <span class="muted">· {{ auth()->user()->roleLabel() }}</span></div>
      <button class="btn sm" style="margin:8px 12px">تسجيل الخروج</button>
    </form>
  </aside>
  <main class="main">
    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert bad">{{ session('error') }}</div>@endif
    @yield('content')
  </main>
</div>
@else
  @yield('content')
@endauth
@stack('scripts')
</body>
</html>
