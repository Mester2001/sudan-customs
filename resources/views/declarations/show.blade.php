@extends('layouts.app')
@section('title', 'بيان '.$declaration->number)
@section('content')
@php($d = $declaration)
@php($balance = $d->balance())
<div class="top">
  <div>
    <h1>بيان {{ $d->typeLabel() }} رقم {{ $d->number }}</h1>
    <span class="badge st-{{ $d->status }}">{{ $d->statusLabel() }}</span>
  </div>
  <div class="row noprint">
    @if($d->status === 'draft')
      <a class="btn" href="{{ route('declarations.edit', $d) }}">تعديل</a>
      <form method="post" action="{{ route('declarations.submit', $d) }}">@csrf<button class="btn p">تقديم للمراجعة</button></form>
      <form method="post" action="{{ route('declarations.destroy', $d) }}" onsubmit="return confirm('حذف المسودة نهائياً؟')">@csrf @method('DELETE')<button class="btn d">حذف</button></form>
    @can('admin')
    @if($d->status === 'submitted')
      <form method="post" action="{{ route('declarations.assess', $d) }}">@csrf<button class="btn p">اعتماد التقدير وتثبيت الرسوم</button></form>
      <form method="post" action="{{ route('declarations.return', $d) }}">@csrf<button class="btn">إعادة للمسودة</button></form>
    @elseif($d->status === 'paid')
      <form method="post" action="{{ route('declarations.release', $d) }}">@csrf<button class="btn p">إفراج عن البضاعة</button></form>
    @elseif($d->status === 'rejected')
      <form method="post" action="{{ route('declarations.return', $d) }}">@csrf<button class="btn">إعادة للمسودة للتصحيح</button></form>
    @endif
    @endcan
    @endif
  </div>
</div>

@if($errors->any())<div class="alert bad">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

@if($d->invoice)
  <div class="card row noprint" style="justify-content:space-between">
    <div>
      <strong>فاتورة الرسوم {{ $d->invoice->number }}</strong>
      <span class="badge {{ $d->invoice->statusClass() }}">{{ $d->invoice->statusLabel() }}</span>
      <div class="muted">تستحق في {{ $d->invoice->due_date->format('Y-m-d') }} · المتبقي {{ $d->invoice->status === 'cancelled' ? '—' : number_format($d->invoice->balance(), 2).' جنيه' }}</div>
    </div>
    <a class="btn p" href="{{ route('invoices.show', $d->invoice) }}">{{ in_array($d->invoice->status, ['unpaid','partial']) ? 'فتح الفاتورة والسداد' : 'عرض الفاتورة' }}</a>
  </div>
@endif

<div class="grid g2">
  <div class="card">
    <h2>بيانات الشحنة</h2>
    <dl class="kv">
      <dt>المستورد</dt><dd>{{ $d->importer->name }} <span class="muted">({{ $d->importer->tax_id }})</span></dd>
      <dt>المخلّص</dt><dd>{{ $d->broker?->name ?? '—' }}</dd>
      <dt>المنفذ</dt><dd>{{ $d->port }}</dd>
      <dt>بلد المنشأ</dt><dd>{{ $d->origin_country }}</dd>
      <dt>وسيلة النقل</dt><dd>{{ $d->transportLabel() }}</dd>
      <dt>رقم البوليصة</dt><dd>{{ $d->bill_of_lading ?: '—' }}</dd>
      <dt>العملة وسعر الصرف</dt><dd>{{ $d->currency }} @ {{ +$d->exchange_rate }}</dd>
      <dt>أنشأه</dt><dd>{{ $d->creator?->name ?? '—' }} · {{ $d->created_at->format('Y-m-d H:i') }}</dd>
      @if($d->notes)<dt>ملاحظات</dt><dd style="white-space:pre-line">{{ $d->notes }}</dd>@endif
    </dl>
  </div>
  <div class="card">
    <h2>ملخص الرسوم (جنيه)</h2>
    @if(in_array($d->status, ['draft','submitted']))<p class="muted" style="margin-top:-8px">تقدير مبدئي. تُثبَّت الرسوم عند اعتماد التقدير.</p>@endif
    <table>
      <tr><td>القيمة الجمركية</td><td class="n">{{ number_format($d->customs_value, 2) }}</td></tr>
      <tr><td>الرسم الجمركي</td><td class="n">{{ number_format($d->duty_total, 2) }}</td></tr>
      <tr><td>رسم الإنتاج</td><td class="n">{{ number_format($d->excise_total, 2) }}</td></tr>
      <tr><td>القيمة المضافة</td><td class="n">{{ number_format($d->vat_total, 2) }}</td></tr>
      <tr><td>رسوم الخدمات</td><td class="n">{{ number_format($d->service_fee, 2) }}</td></tr>
      <tr class="tot"><td>إجمالي المستحق</td><td class="n">{{ number_format($d->grand_total, 2) }}</td></tr>
      <tr><td>المدفوع</td><td class="n">{{ number_format($d->paidAmount(), 2) }}</td></tr>
      <tr class="tot"><td>المتبقي</td><td class="n">{{ number_format($balance, 2) }}</td></tr>
    </table>
  </div>
</div>

<div class="card">
  <h2>الأصناف</h2>
  <div class="tbl"><table>
    <tr><th>البند</th><th>الوصف</th><th class="n">الكمية</th><th class="n">القيمة ({{ $d->currency }})</th><th class="n">القيمة الجمركية</th><th class="n">الرسم</th><th class="n">رسم الإنتاج</th><th class="n">ق. مضافة</th></tr>
    @foreach($d->items as $it)
      <tr>
        <td>{{ $it->hsCode->code }}</td><td>{{ $it->description }}</td>
        <td class="n">{{ +$it->quantity }} {{ $it->hsCode->unit }}</td>
        <td class="n">{{ number_format($it->value_foreign, 2) }}</td>
        <td class="n">{{ number_format($it->customs_value, 2) }}</td>
        <td class="n">{{ number_format($it->duty, 2) }} <span class="muted">({{ +$it->duty_rate }}%)</span></td>
        <td class="n">{{ number_format($it->excise, 2) }} <span class="muted">({{ +$it->excise_rate }}%)</span></td>
        <td class="n">{{ number_format($it->vat, 2) }} <span class="muted">({{ +$it->vat_rate }}%)</span></td>
      </tr>
    @endforeach
  </table></div>
</div>

<div class="grid g2">
  @can('admin')
  @if($d->status === 'assessed')
  @if($d->payments->isEmpty())
  <div class="card noprint">
    <h2>رفض البيان</h2>
    <form method="post" action="{{ route('declarations.reject', $d) }}">@csrf
      <div class="f"><label>سبب الرفض</label><textarea name="reason" rows="3" required></textarea></div>
      <button class="btn d">رفض</button>
      <p class="muted">سيتم إلغاء فاتورة الرسوم تلقائياً.</p>
    </form>
  </div>
  @endif
  @elseif($d->status === 'submitted')
  <div class="card noprint">
    <h2>رفض البيان</h2>
    <form method="post" action="{{ route('declarations.reject', $d) }}">@csrf
      <div class="f"><label>سبب الرفض</label><textarea name="reason" rows="3" required></textarea></div>
      <button class="btn d">رفض</button>
    </form>
  </div>
  @endif
  @endcan

  @if($d->payments->isNotEmpty())
  <div class="card">
    <h2>المدفوعات</h2>
    <table>
      <tr><th>الإيصال</th><th>الطريقة</th><th class="n">المبلغ</th><th>التاريخ</th></tr>
      @foreach($d->payments as $p)
        <tr><td><a href="{{ route('payments.receipt', $p) }}">{{ $p->receipt_no }}</a></td><td>{{ $p->methodLabel() }}</td><td class="n">{{ number_format($p->amount, 2) }}</td><td class="muted">{{ $p->paid_at->format('Y-m-d H:i') }}</td></tr>
      @endforeach
    </table>
  </div>
  @endif
</div>
@endsection
