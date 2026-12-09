@extends('layouts.app')
@section('title', $broker->exists ? 'تعديل مخلّص' : 'مخلّص جديد')
@section('content')
<div class="top"><h1>{{ $broker->exists ? 'تعديل '.$broker->name : 'تسجيل مخلّص جديد' }}</h1></div>
<form method="post" action="{{ $broker->exists ? route('brokers.update', $broker) : route('brokers.store') }}" class="card" style="max-width:720px">
  @csrf @if($broker->exists) @method('PUT') @endif
  <div class="f"><label>الاسم</label><input name="name" value="{{ old('name', $broker->name) }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="grid g3">
    <div class="f"><label>رقم الترخيص</label><input name="license_no" value="{{ old('license_no', $broker->license_no) }}" required>@error('license_no')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>تاريخ انتهاء الترخيص</label><input type="date" name="license_expiry" value="{{ old('license_expiry', $broker->license_expiry?->format('Y-m-d')) }}" required>@error('license_expiry')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="f"><label>الهاتف</label><input name="phone" value="{{ old('phone', $broker->phone) }}"></div>
  </div>
  <div class="row"><button class="btn p">حفظ</button><a class="btn" href="{{ route('brokers.index') }}">إلغاء</a></div>
</form>
@endsection
