@extends('layouts.app')
@section('title', 'البيانات الجمركية')
@section('content')
<div class="top">
  <h1>البيانات الجمركية</h1>
  <a class="btn p" href="{{ route('declarations.create') }}">+ بيان جديد</a>
</div>
<div class="card">
  <form class="row" method="get" style="margin-bottom:12px">
    <input name="q" value="{{ $q }}" placeholder="بحث برقم البيان أو البوليصة أو المستورد" style="max-width:320px">
    <select name="status" style="width:auto"><option value="">كل الحالات</option>
      @foreach(\App\Models\Declaration::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="type" style="width:auto"><option value="">وارد وصادر</option>
      @foreach(\App\Models\Declaration::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn">بحث</button>
  </form>
  <div class="tbl"><table>
    <tr><th>الرقم</th><th>النوع</th><th>المستورد</th><th>المنفذ</th><th class="n">الإجمالي (جنيه)</th><th>الحالة</th><th>التاريخ</th></tr>
    @forelse($declarations as $d)
      <tr>
        <td><a href="{{ route('declarations.show', $d) }}">{{ $d->number }}</a></td>
        <td>{{ $d->typeLabel() }}</td><td>{{ $d->importer->name }}</td><td>{{ $d->port }}</td>
        <td class="n">{{ number_format($d->grand_total, 2) }}</td>
        <td><span class="badge st-{{ $d->status }}">{{ $d->statusLabel() }}</span></td>
        <td class="muted">{{ $d->created_at->format('Y-m-d') }}</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">لا توجد بيانات</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $declarations->links('partials.pager') }}</div>
</div>
@endsection
