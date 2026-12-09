@extends('layouts.app')
@section('title', $hs->exists ? 'تعديل بند' : 'بند جديد')
@section('content')
<div class="top"><h1>{{ $hs->exists ? 'تعديل البند '.$hs->code : 'بند جمركي جديد' }}</h1></div>
<form method="post" action="{{ $hs->exists ? route('hs-codes.update', $hs) : route('hs-codes.store') }}" class="card" style="max-width:720px">
  @csrf @if($hs->exists) @method('PUT') @endif
  <div class="grid g2">
    <div class="f"><label>رمز البند (HS)</label><input name="code" value="{{ old('code', $hs->code) }}" placeholder="8703.23" required>@error('code')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>وحدة القياس</label><input name="unit" value="{{ old('unit', $hs->unit) }}" required>@error('unit')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  <div class="f"><label>الوصف</label><input name="description" value="{{ old('description', $hs->description) }}" required>@error('description')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="grid g3">
    <div class="f"><label>الرسم الجمركي %</label><input type="number" step="0.01" name="duty_rate" value="{{ old('duty_rate', $hs->duty_rate ?? 0) }}" required>@error('duty_rate')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>رسم الإنتاج %</label><input type="number" step="0.01" name="excise_rate" value="{{ old('excise_rate', $hs->excise_rate ?? 0) }}" required>@error('excise_rate')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>القيمة المضافة %</label><input type="number" step="0.01" name="vat_rate" value="{{ old('vat_rate', $hs->vat_rate) }}" required>@error('vat_rate')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  <div class="f row"><input type="checkbox" name="is_active" value="1" id="act" style="width:auto" @checked(old('is_active', $hs->is_active))><label for="act" style="margin:0">فعّال (يظهر عند إنشاء البيانات)</label></div>
  <div class="row"><button class="btn p">حفظ</button><a class="btn" href="{{ route('hs-codes.index') }}">إلغاء</a></div>
</form>
@endsection
