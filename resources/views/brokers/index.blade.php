@extends('layouts.app')
@section('title', 'المخلّصون')
@section('content')
<div class="top"><h1>المخلّصون الجمركيون</h1><a class="btn p" href="{{ route('brokers.create') }}">+ مخلّص جديد</a></div>
<div class="card">
  <form class="row" method="get" style="margin-bottom:12px"><input name="q" value="{{ $q }}" placeholder="بحث بالاسم أو رقم الترخيص" style="max-width:300px"><button class="btn">بحث</button></form>
  <div class="tbl"><table>
    <tr><th>الاسم</th><th>رقم الترخيص</th><th>انتهاء الترخيص</th><th>الهاتف</th><th class="n">البيانات</th><th></th></tr>
    @forelse($brokers as $b)
      <tr>
        <td>{{ $b->name }}</td><td>{{ $b->license_no }}</td>
        <td>{{ $b->license_expiry->format('Y-m-d') }} {!! $b->isLicenseValid() ? '<span class="badge st-released">ساري</span>' : '<span class="badge st-rejected">منتهي</span>' !!}</td>
        <td>{{ $b->phone ?: '—' }}</td><td class="n">{{ $b->declarations_count }}</td>
        <td class="row"><a class="btn sm" href="{{ route('brokers.edit', $b) }}">تعديل</a>
          <form method="post" action="{{ route('brokers.destroy', $b) }}" onsubmit="return confirm('حذف المخلّص؟')">@csrf @method('DELETE')<button class="btn sm d">حذف</button></form></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">لا يوجد مخلّصون</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $brokers->links('partials.pager') }}</div>
</div>
@endsection
