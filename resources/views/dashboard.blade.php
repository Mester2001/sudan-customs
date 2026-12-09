@extends('layouts.app')
@section('title', 'لوحة التقارير')
@section('content')
<div class="top">
  <h1>لوحة التقارير</h1>
  <form class="row" method="get">
    <label style="margin:0">من</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" style="width:auto">
    <label style="margin:0">إلى</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" style="width:auto">
    <button class="btn">عرض</button>
  </form>
</div>

<div class="grid g4" style="margin-bottom:18px">
  <div class="tile"><div class="k">الإيرادات المحصّلة</div><div class="v">{{ number_format($stats['revenue'], 2) }}</div><div class="s">جنيه · {{ $stats['payments_count'] }} إيصال خلال الفترة</div></div>
  <div class="tile"><div class="k">بيانات جديدة</div><div class="v">{{ number_format($stats['declarations']) }}</div><div class="s">خلال الفترة</div></div>
  <div class="tile"><div class="k">بانتظار المراجعة</div><div class="v">{{ number_format($stats['pending_review']) }}</div><div class="s">بيان مقدَّم</div></div>
  <div class="tile"><a href="{{ route('invoices.index', ['status' => 'unpaid']) }}" style="color:inherit"><div class="k">مستحقات غير مسددة</div><div class="v">{{ number_format($stats['outstanding'], 2) }}</div><div class="s">جنيه · {{ $stats['awaiting_pay'] }} فاتورة مفتوحة@if($stats['overdue']) · <span class="err">{{ $stats['overdue'] }} متأخرة</span>@endif</div></a></div>
</div>

<div class="grid g2">
  <div class="card">
    <h2>الإيرادات حسب المنفذ</h2>
    <div class="tbl"><table>
      <tr><th>المنفذ</th><th class="n">عدد البيانات</th><th class="n">المحصّل (جنيه)</th></tr>
      @forelse($byPort as $p)
        <tr><td>{{ $p->port }}</td><td class="n">{{ $p->decls }}</td><td class="n">{{ number_format($p->total, 2) }}</td></tr>
      @empty
        <tr><td colspan="3" class="muted">لا توجد مدفوعات خلال الفترة</td></tr>
      @endforelse
    </table></div>
  </div>
  <div class="card">
    <h2>تفصيل الإيرادات حسب نوع الرسم</h2>
    <p class="muted" style="margin-top:-8px">للبيانات المسددة بالكامل خلال الفترة</p>
    <table>
      <tr><td>الرسم الجمركي</td><td class="n">{{ number_format($byTax->duty ?? 0, 2) }}</td></tr>
      <tr><td>رسم الإنتاج</td><td class="n">{{ number_format($byTax->excise ?? 0, 2) }}</td></tr>
      <tr><td>القيمة المضافة</td><td class="n">{{ number_format($byTax->vat ?? 0, 2) }}</td></tr>
      <tr><td>رسوم الخدمات</td><td class="n">{{ number_format($byTax->fee ?? 0, 2) }}</td></tr>
    </table>
  </div>
</div>

<div class="grid g2">
  <div class="card">
    <h2>البيانات حسب الحالة</h2>
    <table>
      @foreach(\App\Models\Declaration::STATUSES as $k => $label)
        <tr><td><a href="{{ route('declarations.index', ['status' => $k]) }}"><span class="badge st-{{ $k }}">{{ $label }}</span></a></td><td class="n">{{ $byStatus[$k] ?? 0 }}</td></tr>
      @endforeach
    </table>
  </div>
  <div class="card">
    <h2>أحدث البيانات</h2>
    <div class="tbl"><table>
      <tr><th>الرقم</th><th>المستورد</th><th>الحالة</th></tr>
      @forelse($recent as $d)
        <tr><td><a href="{{ route('declarations.show', $d) }}">{{ $d->number }}</a></td><td>{{ $d->importer->name }}</td><td><span class="badge st-{{ $d->status }}">{{ $d->statusLabel() }}</span></td></tr>
      @empty
        <tr><td colspan="3" class="muted">لا توجد بيانات بعد</td></tr>
      @endforelse
    </table></div>
  </div>
</div>
@endsection
