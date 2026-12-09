@extends('layouts.app')
@section('title', 'المدفوعات')
@section('content')
<div class="top"><h1>المدفوعات والإيصالات</h1></div>
<div class="card">
  <form class="row" method="get" style="margin-bottom:12px">
    <input name="q" value="{{ request('q') }}" placeholder="رقم الإيصال أو الفاتورة أو البيان" style="max-width:300px">
    <select name="method" style="width:auto"><option value="">كل الطرق</option>
      @foreach(\App\Models\Payment::METHODS as $k=>$v)<option value="{{ $k }}" @selected(request('method')===$k)>{{ $v }}</option>@endforeach
    </select>
    <button class="btn">بحث</button>
  </form>
  <div class="tbl"><table>
    <tr><th>الإيصال</th><th>الفاتورة</th><th>البيان</th><th>المستورد</th><th>الطريقة</th><th class="n">المبلغ (جنيه)</th><th>التاريخ</th></tr>
    @forelse($payments as $p)
      <tr>
        <td><a href="{{ route('payments.receipt', $p) }}">{{ $p->receipt_no }}</a></td>
        <td>@if($p->invoice)<a href="{{ route('invoices.show', $p->invoice) }}">{{ $p->invoice->number }}</a>@else — @endif</td>
        <td><a href="{{ route('declarations.show', $p->declaration) }}">{{ $p->declaration->number }}</a></td>
        <td>{{ $p->declaration->importer->name }}</td><td>{{ $p->methodLabel() }}</td>
        <td class="n">{{ number_format($p->amount, 2) }}</td><td class="muted">{{ $p->paid_at->format('Y-m-d H:i') }}</td>
      </tr>
    @empty
      <tr><td colspan="7" class="muted">لا توجد مدفوعات</td></tr>
    @endforelse
  </table></div>
  <div class="pager">{{ $payments->links('partials.pager') }}</div>
</div>
@endsection
