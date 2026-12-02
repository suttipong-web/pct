@extends('reports.layout')

@section('title', $user ? 'แก้ไขบัญชีผู้ใช้' : 'เพิ่มบัญชีผู้ใช้')

@section('content')
<a class="back-link" href="{{ route('admin.users.index') }}">← กลับไปจัดการบัญชี</a>
<div class="page-heading">
    <div>
        <div class="eyebrow">USER ACCOUNT <span>✦</span> ผู้ดูแลระบบ</div>
        <h1>{{ $user ? 'แก้ไขบัญชีผู้ใช้' : 'เพิ่มบัญชีผู้ใช้' }}</h1>
        <p>{{ $user ? 'เปลี่ยนชื่อ อีเมล สิทธิ์ สถานะ หรือกำหนดรหัสผ่านใหม่' : 'สร้างบัญชีให้เจ้าหน้าที่หรือผู้ดูแลระบบ' }}</p>
    </div>
</div>
@if ($errors->any()) <div class="form-error" role="alert">{{ $errors->first() }}</div> @endif

<form class="panel patient-form user-form" method="post" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf
    @if ($user) @method('put') @endif
    <label for="name">ชื่อที่แสดง</label>
    <input id="name" name="name" value="{{ old('name', $user?->name) }}" maxlength="120" required>
    @error('name') <p class="field-error">{{ $message }}</p> @enderror

    <label for="email">อีเมลสำหรับเข้าสู่ระบบ</label>
    <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" autocomplete="off" required>
    @error('email') <p class="field-error">{{ $message }}</p> @enderror

    <label for="role">สิทธิ์</label>
    <select id="role" name="role" required>
        <option value="staff" @selected(old('role', $user?->role ?? 'staff') === 'staff')>เจ้าหน้าที่ / นักกายภาพ</option>
        <option value="admin" @selected(old('role', $user?->role) === 'admin')>ผู้ดูแลระบบ</option>
    </select>
    @error('role') <p class="field-error">{{ $message }}</p> @enderror

    @if ($user)
        <label for="is_active">สถานะบัญชี</label>
        <select id="is_active" name="is_active" required>
            <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>ใช้งาน</option>
            <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>ปิดใช้งาน</option>
        </select>
        @error('is_active') <p class="field-error">{{ $message }}</p> @enderror
    @endif

    <label for="password">{{ $user ? 'รหัสผ่านใหม่ (เว้นว่างหากไม่เปลี่ยน)' : 'รหัสผ่าน (อย่างน้อย 12 ตัวอักษร)' }}</label>
    <input id="password" name="password" type="password" autocomplete="new-password" {{ $user ? '' : 'required' }}>
    @error('password') <p class="field-error">{{ $message }}</p> @enderror
    <label for="password_confirmation">ยืนยันรหัสผ่าน</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" {{ $user ? '' : 'required' }}>

    <button class="search-button auth-submit" type="submit">{{ $user ? 'บันทึกการเปลี่ยนแปลง' : 'สร้างบัญชี' }}</button>
</form>
@endsection
