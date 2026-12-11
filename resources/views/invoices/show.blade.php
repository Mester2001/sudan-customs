@extends('layouts.app')
@section('title', 'فاتورة '.$invoice->number)
@section('content')
@php($inv = $invoice)
@php($d = $inv->declaration)
<div class="top noprint">
  <a class="btn" href="{{ route('declarations.show', $d) }}">← البيان {{ $d->number }}</a>
  <button class="btn p" onclick="window.print()">طباعة الفاتورة</button>
</div>

@if($errors->any())<div class="alert bad noprint">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="card" style="max-width:860px;margin-inline:auto">
  <div class="row" style="justify-content:space-between;border-bottom:2px solid var(--brand);padding-bottom:10px;margin-bottom:14px">
    <div>
      <h1>فاتورة رسوم جمركية</h1>
      <div class="muted">نظام إدارة الجمارك (نسخة تجريبية)</div>
    </div>
    <span class="badge {{ $inv->statusClass() }}" style="font-size:14px">{{ $inv->statusLabel() }}</span>
  </div>

  <div class="grid g2">
    <dl class="kv">
      <dt>رقم الفاتورة</dt><dd>{{ $inv->number }}</dd>
      <dt>تاريخ الإصدار</dt><dd>{{ $inv->issue_date->format('Y-m-d') }}</dd>
      <dt>تاريخ الاستحقاق</dt><dd>{{ $inv->due_date->format('Y-m-d') }}@if($inv->isOverdue()) <span class="err">(متأخرة {{ $inv->daysOverdue() }} يوم)</span>@endif</dd>
      <dt>أصدرها</dt><dd>{{ $inv->issuer?->name ?? '—' }}</dd>
    </dl>
    <dl class="kv">
      <dt>المستورد</dt><dd>{{ $inv->importer->name }}</dd>
      <dt>الرقم الضريبي</dt><dd>{{ $inv->importer->tax_id }}</dd>
      <dt>رقم البيان</dt><dd>{{ $d->number }} ({{ $d->typeLabel() }})</dd>
      <dt>المنفذ</dt><dd>{{ $d->port }}</dd>
    </dl>
  </div>

  <h2 style="margin-top:18px">الأصناف</h2>
  <div class="tbl"><table>
    <tr><th>البند</th><th>الوصف</th><th class="n">القيمة الجمركية</th><th class="n">الرسم</th><th class="n">الإنتاج</th><th class="n">ق. مضافة</th></tr>
    @foreach($d->items as $it)
      <tr><td>{{ $it->hsCode->code }}</td><td>{{ $it->description }}</td>
        <td class="n">{{ number_format($it->customs_value, 2) }}</td><td class="n">{{ number_format($it->duty, 2) }}</td>
        <td class="n">{{ number_format($it->excise, 2) }}</td><td class="n">{{ number_format($it->vat, 2) }}</td></tr>
    @endforeach
  </table></div>

  <h2 style="margin-top:18px">تفصيل المستحق (جنيه)</h2>
  <table>
    <tr><td>القيمة الجمركية (للعلم)</td><td class="n muted">{{ number_format($inv->customs_value, 2) }}</td></tr>
    <tr><td>الرسم الجمركي</td><td class="n">{{ number_format($inv->duty, 2) }}</td></tr>
    <tr><td>رسم الإنتاج</td><td class="n">{{ number_format($inv->excise, 2) }}</td></tr>
    <tr><td>القيمة المضافة</td><td class="n">{{ number_format($inv->vat, 2) }}</td></tr>
    <tr><td>رسوم الخدمات</td><td class="n">{{ number_format($inv->service_fee, 2) }}</td></tr>
    <tr class="tot"><td>إجمالي الفاتورة</td><td class="n">{{ number_format($inv->total, 2) }}</td></tr>
    <tr><td>المدفوع</td><td class="n">{{ number_format($inv->paid, 2) }}</td></tr>
    <tr class="tot"><td>المتبقي</td><td class="n">{{ $inv->status === 'cancelled' ? '—' : number_format($inv->balance(), 2) }}</td></tr>
  </table>

  @if($inv->status === 'cancelled')
    <div class="alert bad" style="margin-top:14px">فاتورة ملغاة. {{ $inv->cancel_reason }}</div>
  @endif

  @if($inv->payments->isNotEmpty())
  <h2 style="margin-top:18px">الدفعات</h2>
  <table>
    <tr><th>الإيصال</th><th>الطريقة</th><th>المرجع</th><th class="n">المبلغ</th><th>التاريخ</th></tr>
    @foreach($inv->payments as $p)
      <tr><td><a href="{{ route('payments.receipt', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->methodLabel() }}</td><td>{{ $p->reference ?: '—' }}</td>
        <td class="n">{{ number_format($p->amount, 2) }}</td><td class="muted">{{ $p->paid_at->format('Y-m-d H:i') }}</td></tr>
    @endforeach
  </table>
  @endif
</div>

@if(in_array($inv->status, ['unpaid', 'partial']) && auth()->user()->can('admin'))
<div class="card noprint" style="max-width:860px;margin-inline:auto">
  <h2>تسجيل دفعة</h2>
  <form method="post" action="{{ route('invoices.payments.store', $inv) }}" class="grid g3">@csrf
    <div class="f"><label>المبلغ (جنيه)</label><input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $inv->balance()) }}" max="{{ $inv->balance() }}" required></div>
    <div class="f"><label>طريقة الدفع</label><select name="method">@foreach(\App\Models\Payment::METHODS as $k=>$v)<option value="{{ $k }}" @selected(old('method')===$k)>{{ $v }}</option>@endforeach</select></div>
    <div class="f"><label>رقم المرجع (للتحويل أو الدفع الإلكتروني)</label><input name="reference" value="{{ old('reference') }}"></div>
    <div><button class="btn p">تسجيل الدفعة وإصدار إيصال</button></div>
  </form>
</div>
@endif
@endsection
