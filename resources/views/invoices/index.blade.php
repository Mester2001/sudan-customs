@extends('layouts.app')
@section('title', 'الفواتير')
@section('content')
<div class="top"><h1>فواتير الرسوم</h1></div>

<div class="grid g4" style="margin-bottom:18px">
  <div class="tile"><div class="k">فواتير مفتوحة</div><div class="v">{{ number_format($summary['open_count']) }}</div><div class="s">غير مسددة أو مسددة جزئياً</div></div>
  <div class="tile"><div class="k">المستحق على الفواتير المفتوحة</div><div class="v">{{ number_format($summary['open_total'], 2) }}</div><div class="s">جنيه</div></div>
  <div class="tile"><a href="{{ route('invoices.index', ['status' => 'overdue']) }}" style="color:inherit"><div class="k">فواتير متأخرة</div><div class="v">{{ number_format($summary['overdue_count']) }}</div><div class="s">تجاوزت تاريخ الاستحقاق</div></a></div>
  <div class="tile"><div class="k">مبالغ متأخرة</div><div class="v">{{ number_format($summary['overdue_total'], 2) }}</div><div class="s">جنيه</div></div>
</div>

<div class="card">
  <form class="row" method="get" style="margin-bottom:12px">
    <input name="q" value="{{ $q }}" placeholder="رقم الفاتورة أو البيان أو اسم المستورد" style="max-width:320px">
    <select name="status" style="width:auto"><option value="">كل الحالات</option>
      <option value="overdue" @selected($status === 'overdue')>متأخرة</option>
      @foreach(\App\Models\Invoice::STATUSES as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn">بحث</button>
  </form>
  <div class="tbl"><table>
    <tr><th>الفاتورة</th><th>البيان</th><th>المستورد</th><th>الإصدار</th><th>الاستحقاق</th><th class="n">الإجمالي</th><th class="n">المتبقي</th><th>الحالة</th></tr>
    @forelse($invoices as $inv)
      <tr>
        <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
        <td><a href="{{ route('declarations.show', $inv->declaration) }}">{{ $inv->declaration->number }}</a></td>
        <td>{{ $inv->importer->name }}</td>
        <td class="muted">{{ $inv->issue_date->format('Y-m-d') }}</td>
        <td class="muted">{{ $inv->due_date->format('Y-m-d') }}@if($inv->isOverdue())<div class="err">متأخرة {{ $inv->daysOverdue() }} يوم</div>@endif</td>
        <td class="n">{{ number_format($inv->total, 2) }}</td>
        <td class="n">{{ $inv->status === 'cancelled' ? '—' : number_format($inv->balance(), 2) }}</td>
        <td><span class="badge {{ $inv->statusClass() }}">{{ $inv->statusLabel() }}</span></td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">لا توجد فواتير</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $invoices->links('partials.pager') }}</div>
</div>
@endsection
