@extends('reports.layout')

@section('title', $patient ? 'แก้ไขผู้ป่วยตัวอย่าง' : 'เพิ่มผู้ป่วยตัวอย่าง')

@section('content')
<a class="back-link" href="{{ route('patients.index') }}">← กลับไปจัดการผู้ป่วย</a>
<div class="page-heading"><div><div class="eyebrow">DEMO PATIENT</div><h1>{{ $patient ? 'แก้ไขผู้ป่วยตัวอย่าง' : 'เพิ่มผู้ป่วยตัวอย่าง' }}</h1><p>กำหนดจำนวนรอบขั้นต่ำต่อวันแยกตามท่า</p></div></div>
<div class="demo-alert"><span>✳</span><p><strong>ข้อมูลสมมติเท่านั้น</strong> · ห้ามใส่ข้อมูลผู้ป่วยจริง เป้าหมายเป็นตัวอย่าง ไม่ใช่คำแนะนำทางการแพทย์</p></div>
@if (session('success')) <p class="form-success" role="status">{{ session('success') }}</p> @endif
@if ($errors->any()) <p class="form-error" role="alert">กรุณาตรวจสอบข้อมูล ชื่อต้องไม่ว่าง และเป้าหมายแต่ละท่าต้องเป็นจำนวนเต็ม 1–1,000 รอบ</p> @endif
<form class="panel patient-form" method="post" action="{{ $patient ? route('patients.update', $patient['id']) : route('patients.store') }}">
    @csrf
    @if ($patient) @method('PUT') @endif
    <label for="patient-name">ชื่อผู้ป่วยตัวอย่าง</label>
    <input id="patient-name" name="name" type="text" maxlength="80" required value="{{ old('name', $patient['name'] ?? '') }}">
    @error('name') <p class="form-error">{{ $message }}</p> @enderror
    @if ($patient)
        <label for="patient-active">สถานะ</label>
        <select id="patient-active" name="active">
            <option value="1" @selected((string) old('active', $patient['active']) === '1')>ใช้งาน</option>
            <option value="0" @selected((string) old('active', $patient['active']) === '0')>ปิดใช้งาน (เก็บประวัติไว้)</option>
        </select>
    @endif
    <h2>ข้อมูลห้องและ RFID</h2>
    <p>เตรียมข้อมูลสำหรับเดโมระบบตรวจจับการเดิน ยังไม่เชื่อมต่อ RFID Reader จริง</p>
    <label for="patient-room">ห้อง</label>
    <input id="patient-room" name="room" type="text" maxlength="30" required value="{{ old('room', $patient['room'] ?? '') }}" placeholder="เช่น 101 หรือ A-12">
    @error('room') <p class="form-error">{{ $message }}</p> @enderror
    <label for="patient-rfid">รหัสตรวจจับ RFID</label>
    <input id="patient-rfid" name="rfid_code" type="text" minlength="3" maxlength="64" pattern="[A-Za-z0-9-]+" required value="{{ old('rfid_code', $patient['rfid_code'] ?? '') }}" placeholder="เช่น PCT-DEMO-01" autocomplete="off">
    <p>ใช้ตัวอักษรภาษาอังกฤษ ตัวเลข และขีดกลางเท่านั้น รหัสต้องไม่ซ้ำกัน</p>
    @error('rfid_code') <p class="form-error">{{ $message }}</p> @enderror
    <section class="login-placeholder" aria-labelledby="login-placeholder-title">
        <div class="overline">ACCOUNT ACCESS</div>
        <h2 id="login-placeholder-title">ข้อมูลการเข้าสู่ระบบ</h2>
        <div class="login-placeholder-status"><span aria-hidden="true">○</span><strong>ยังไม่ได้ตั้งค่าบัญชี</strong></div>
        <p>ส่วนนี้เตรียมไว้สำหรับข้อมูลบัญชีผู้ป่วยในอนาคต ผู้ป่วยยังไม่ต้องเข้าสู่ระบบ ขณะนี้บัญชีที่เปิดใช้มีเฉพาะผู้ดูแลและเจ้าหน้าที่</p>
    </section>
    <h2>เป้าหมายแต่ละท่า</h2>
    <p>ค่าเริ่มต้น 2 รอบ/วัน การเปลี่ยนแปลงมีผลตั้งแต่วันนี้ วันก่อนหน้ายังคงเป้าหมายเดิม</p>
    <p>ขณะนี้หน้าฝึกพร้อมใช้งานเฉพาะท่าประสานมือยกหมุน ท่าอื่นตั้งเป้าหมายล่วงหน้าได้</p>
    <div class="goal-fields">
        @foreach ($exercises as $key => $name)
            <div class="goal-field">
                <label for="goal-{{ $key }}">{{ $name }}{{ $key !== 'clasp' ? ' (ยังไม่มีหน้าฝึก)' : '' }}</label>
                <div><input id="goal-{{ $key }}" name="goals[{{ $key }}]" type="number" min="1" max="1000" required value="{{ old('goals.'.$key, $goals[$key]) }}"> <span>รอบ / วัน</span></div>
                @error('goals.'.$key) <p class="form-error">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>
    <button class="search-button" type="submit">บันทึกข้อมูล</button>
</form>
@endsection
