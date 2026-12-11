@extends('layouts.app')
@section('title', 'المستخدمون')
@section('content')
<div class="top"><h1>المستخدمون</h1><a class="btn p" href="{{ route('users.create') }}">+ مستخدم جديد</a></div>
@if($pending)<div class="alert bad">{{ $pending }} حساب بانتظار التفعيل. افتح الحساب وفعّله إذا كان صاحبه موظفاً معروفاً لديك.</div>@endif
<div class="card">
  <div class="tbl"><table>
    <tr><th>الاسم</th><th>البريد الإلكتروني</th><th>الصلاحية</th><th>الحالة</th><th>تاريخ التسجيل</th><th></th></tr>
    @foreach($users as $u)
      <tr>
        <td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->roleLabel() }}</td>
        <td>{!! $u->is_active ? '<span class="badge st-released">مفعّل</span>' : '<span class="badge st-rejected">بانتظار التفعيل / موقوف</span>' !!}</td>
        <td class="muted">{{ $u->created_at?->format('Y-m-d') }}</td>
        <td><a class="btn sm" href="{{ route('users.edit', $u) }}">{{ $u->is_active ? 'تعديل' : 'مراجعة وتفعيل' }}</a></td>
      </tr>
    @endforeach
  </table></div>
  <div class="pager">{{ $users->links('partials.pager') }}</div>
</div>
@endsection
