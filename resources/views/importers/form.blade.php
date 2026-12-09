@extends('layouts.app')
@section('title', $importer->exists ? 'تعديل مستورد' : 'مستورد جديد')
@section('content')
<div class="top"><h1>{{ $importer->exists ? 'تعديل '.$importer->name : 'تسجيل مستورد جديد' }}</h1></div>
<form method="post" action="{{ $importer->exists ? route('importers.update', $importer) : route('importers.store') }}" class="card" style="max-width:720px">
  @csrf @if($importer->exists) @method('PUT') @endif
  <div class="f"><label>اسم المنشأة</label><input name="name" value="{{ old('name', $importer->name) }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="grid g2">
    <div class="f"><label>الرقم الضريبي</label><input name="tax_id" value="{{ old('tax_id', $importer->tax_id) }}" required>@error('tax_id')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>السجل التجاري</label><input name="commercial_register" value="{{ old('commercial_register', $importer->commercial_register) }}">@error('commercial_register')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>الهاتف</label><input name="phone" value="{{ old('phone', $importer->phone) }}"></div>
    <div class="f"><label>العنوان</label><input name="address" value="{{ old('address', $importer->address) }}"></div>
  </div>
  <div class="row"><button class="btn p">حفظ</button><a class="btn" href="{{ route('importers.index') }}">إلغاء</a></div>
</form>
@endsection
