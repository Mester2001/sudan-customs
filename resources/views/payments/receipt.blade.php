@extends('layouts.app')
@section('title', 'إيصال '.$payment->receipt_no)
@section('content')
@php($d = $payment->declaration)
<div class="top noprint">
  @if($payment->invoice)<a class="btn" href="{{ route('invoices.show', $payment->invoice) }}">← العودة للفاتورة</a>@else<a class="btn" href="{{ route('declarations.show', $d) }}">← العودة للبيان</a>@endif
  <button class="btn p" onclick="window.print()">طباعة الإيصال</button>
</div>
<div class="card" style="max-width:720px;margin:auto">
  <div style="text-align:center;border-bottom:2px solid var(--brand);padding-bottom:10px;margin-bottom:14px">
    <h1>إيصال سداد رسوم جمركية</h1>
    <div class="muted">نظام إدارة الجمارك (نسخة تجريبية)</div>
  </div>
  <dl class="kv">
    <dt>رقم الإيصال</dt><dd>{{ $payment->receipt_no }}</dd>
    <dt>التاريخ</dt><dd>{{ $payment->paid_at->format('Y-m-d H:i') }}</dd>
    <dt>رقم الفاتورة</dt><dd>{{ $payment->invoice?->number ?? '—' }}</dd>
    <dt>رقم البيان</dt><dd>{{ $d->number }} ({{ $d->typeLabel() }})</dd>
    <dt>المستورد</dt><dd>{{ $d->importer->name }} · الرقم الضريبي {{ $d->importer->tax_id }}</dd>
    <dt>المخلّص</dt><dd>{{ $d->broker?->name ?? '—' }}</dd>
    <dt>المنفذ</dt><dd>{{ $d->port }}</dd>
    <dt>طريقة الدفع</dt><dd>{{ $payment->methodLabel() }}{{ $payment->reference ? ' · مرجع '.$payment->reference : '' }}</dd>
    <dt>المبلغ المدفوع</dt><dd style="font-size:20px">{{ number_format($payment->amount, 2) }} جنيه سوداني</dd>
  </dl>
  <table style="margin-top:16px">
    <tr><td>إجمالي الفاتورة</td><td class="n">{{ number_format($d->grand_total, 2) }}</td></tr>
    <tr><td>إجمالي المدفوع حتى الآن</td><td class="n">{{ number_format($d->paidAmount(), 2) }}</td></tr>
    <tr class="tot"><td>المتبقي</td><td class="n">{{ number_format($d->balance(), 2) }}</td></tr>
  </table>
  <div class="row" style="justify-content:space-between;margin-top:30px">
    <div>المستلم: {{ $payment->receiver?->name ?? '—' }}</div>
    <div>التوقيع: ....................</div>
  </div>
</div>
@endsection
