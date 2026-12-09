@extends('layouts.app')
@section('title', 'المستوردون')
@section('content')
<div class="top"><h1>المستوردون والمصدّرون</h1><a class="btn p" href="{{ route('importers.create') }}">+ مستورد جديد</a></div>
<div class="card">
  <form class="row" method="get" style="margin-bottom:12px"><input name="q" value="{{ $q }}" placeholder="بحث بالاسم أو الرقم الضريبي" style="max-width:300px"><button class="btn">بحث</button></form>
  <div class="tbl"><table>
    <tr><th>الاسم</th><th>الرقم الضريبي</th><th>السجل التجاري</th><th>الهاتف</th><th class="n">البيانات</th><th></th></tr>
    @forelse($importers as $i)
      <tr>
        <td>{{ $i->name }}</td><td>{{ $i->tax_id }}</td><td>{{ $i->commercial_register ?: '—' }}</td><td>{{ $i->phone ?: '—' }}</td>
        <td class="n">{{ $i->declarations_count }}</td>
        <td class="row"><a class="btn sm" href="{{ route('importers.edit', $i) }}">تعديل</a>
          <form method="post" action="{{ route('importers.destroy', $i) }}" onsubmit="return confirm('حذف المستورد؟')">@csrf @method('DELETE')<button class="btn sm d">حذف</button></form></td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">لا يوجد مستوردون</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $importers->links('partials.pager') }}</div>
</div>
@endsection
