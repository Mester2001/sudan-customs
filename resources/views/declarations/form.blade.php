@extends('layouts.app')
@section('title', $declaration->exists ? 'تعديل بيان' : 'بيان جديد')
@section('content')
@php
  $items = old('items', $declaration->exists ? $declaration->items->map->only(['hs_code_id','description','quantity','value_foreign'])->all() : [['hs_code_id'=>'','description'=>'','quantity'=>'','value_foreign'=>'']]);
@endphp
<div class="top"><h1>{{ $declaration->exists ? 'تعديل البيان '.$declaration->number : 'بيان جمركي جديد' }}</h1></div>

@if($errors->any())
  <div class="alert bad">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<form method="post" action="{{ $declaration->exists ? route('declarations.update', $declaration) : route('declarations.store') }}">
  @csrf @if($declaration->exists) @method('PUT') @endif
  <div class="card">
    <h2>بيانات الشحنة</h2>
    <div class="grid g3">
      <div class="f"><label>نوع البيان</label><select name="type">@foreach(\App\Models\Declaration::TYPES as $k=>$v)<option value="{{ $k }}" @selected(old('type',$declaration->type)===$k)>{{ $v }}</option>@endforeach</select></div>
      <div class="f"><label>المستورد / المصدّر</label><select name="importer_id" required><option value="">اختر</option>@foreach($importers as $i)<option value="{{ $i->id }}" @selected(old('importer_id',$declaration->importer_id)==$i->id)>{{ $i->name }} ({{ $i->tax_id }})</option>@endforeach</select></div>
      <div class="f"><label>المخلّص الجمركي</label><select name="broker_id"><option value="">بدون</option>@foreach($brokers as $b)<option value="{{ $b->id }}" @selected(old('broker_id',$declaration->broker_id)==$b->id)>{{ $b->name }}{{ $b->isLicenseValid() ? '' : ' (ترخيص منتهي)' }}</option>@endforeach</select></div>
      <div class="f"><label>المنفذ</label><select name="port" required>@foreach(\App\Models\Declaration::PORTS as $p)<option @selected(old('port',$declaration->port)===$p)>{{ $p }}</option>@endforeach</select></div>
      <div class="f"><label>بلد المنشأ</label><input name="origin_country" value="{{ old('origin_country',$declaration->origin_country) }}" required></div>
      <div class="f"><label>وسيلة النقل</label><select name="transport_mode">@foreach(\App\Models\Declaration::TRANSPORT as $k=>$v)<option value="{{ $k }}" @selected(old('transport_mode',$declaration->transport_mode)===$k)>{{ $v }}</option>@endforeach</select></div>
      <div class="f"><label>رقم البوليصة</label><input name="bill_of_lading" value="{{ old('bill_of_lading',$declaration->bill_of_lading) }}"></div>
      <div class="f"><label>العملة</label><select name="currency">@foreach(\App\Models\Declaration::CURRENCIES as $c)<option @selected(old('currency',$declaration->currency)===$c)>{{ $c }}</option>@endforeach</select></div>
      <div class="f"><label>سعر الصرف (جنيه لكل وحدة عملة)</label><input name="exchange_rate" type="number" step="0.0001" min="0" value="{{ old('exchange_rate',$declaration->exchange_rate) }}" required></div>
    </div>
  </div>

  <div class="card">
    <h2>الأصناف</h2>
    <p class="muted" style="margin-top:-8px">القيمة هي قيمة CIF (البضاعة + الشحن + التأمين) بعملة البيان</p>
    <div class="tbl"><table id="items">
      <thead><tr><th style="min-width:220px">البند الجمركي (HS)</th><th style="min-width:180px">وصف الصنف</th><th>الكمية</th><th>القيمة CIF</th><th></th></tr></thead>
      <tbody>
      @foreach($items as $i => $it)
        <tr>
          <td><select name="items[{{ $i }}][hs_code_id]" required><option value="">اختر البند</option>@foreach($hsCodes as $h)<option value="{{ $h->id }}" @selected(($it['hs_code_id'] ?? '')==$h->id)>{{ $h->code }} - {{ $h->description }} (رسم {{ +$h->duty_rate }}%)</option>@endforeach</select></td>
          <td><input name="items[{{ $i }}][description]" value="{{ $it['description'] ?? '' }}" required></td>
          <td><input name="items[{{ $i }}][quantity]" type="number" step="0.001" min="0" value="{{ $it['quantity'] ?? '' }}" required></td>
          <td><input name="items[{{ $i }}][value_foreign]" type="number" step="0.01" min="0" value="{{ $it['value_foreign'] ?? '' }}" required></td>
          <td><button type="button" class="btn sm d" onclick="removeRow(this)">حذف</button></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    <button type="button" class="btn" onclick="addRow()" style="margin-top:10px">+ إضافة صنف</button>
  </div>

  <div class="card">
    <div class="f"><label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes',$declaration->notes) }}</textarea></div>
    <div class="row">
      <button class="btn p">حفظ كمسودة وحساب الرسوم</button>
      <a class="btn" href="{{ $declaration->exists ? route('declarations.show',$declaration) : route('declarations.index') }}">إلغاء</a>
    </div>
  </div>
</form>
@endsection

@push('scripts')
<script>
  let idx = {{ count($items) }};
  function addRow() {
    const tbody = document.querySelector('#items tbody');
    const row = tbody.rows[0].cloneNode(true);
    row.querySelectorAll('input,select').forEach(el => {
      el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
      el.value = '';
    });
    tbody.appendChild(row);
    idx++;
  }
  function removeRow(btn) {
    const tbody = document.querySelector('#items tbody');
    if (tbody.rows.length > 1) btn.closest('tr').remove();
  }
</script>
@endpush
