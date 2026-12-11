@extends('layouts.app')
@section('title', 'التعريفة الجمركية')
@section('content')
<div class="top"><h1>التعريفة الجمركية</h1>@can('admin')<a class="btn p" href="{{ route('hs-codes.create') }}">+ بند جديد</a>@endcan</div>
<div class="card">
  <p class="muted" style="margin-top:0">النسب المعروضة بيانات تجريبية للتوضيح، وليست التعريفة الرسمية.</p>
  <form class="row" method="get" style="margin-bottom:12px"><input name="q" value="{{ $q }}" placeholder="بحث بالرمز أو الوصف" style="max-width:300px"><button class="btn">بحث</button></form>
  <div class="tbl"><table>
    <tr><th>الرمز</th><th>الوصف</th><th>الوحدة</th><th class="n">الرسم %</th><th class="n">الإنتاج %</th><th class="n">ق.م %</th><th>الحالة</th><th></th></tr>
    @forelse($codes as $h)
      <tr>
        <td>{{ $h->code }}</td><td>{{ $h->description }}</td><td>{{ $h->unit }}</td>
        <td class="n">{{ +$h->duty_rate }}</td><td class="n">{{ +$h->excise_rate }}</td><td class="n">{{ +$h->vat_rate }}</td>
        <td>{!! $h->is_active ? '<span class="badge st-released">فعّال</span>' : '<span class="badge st-draft">موقوف</span>' !!}</td>
        <td class="row">@can('admin')<a class="btn sm" href="{{ route('hs-codes.edit', $h) }}">تعديل</a>
          <form method="post" action="{{ route('hs-codes.destroy', $h) }}" onsubmit="return confirm('حذف البند؟')">@csrf @method('DELETE')<button class="btn sm d">حذف</button></form>@endcan</td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">لا توجد بنود</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $codes->links('partials.pager') }}</div>
</div>
@endsection
