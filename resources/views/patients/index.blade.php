@extends('reports.layout')

@section('title', 'จัดการผู้ป่วยตัวอย่าง')

@section('content')
<div class="page-heading">
    <div><div class="eyebrow">DEMO PATIENTS</div><h1>จัดการผู้ป่วยตัวอย่าง</h1><p>เพิ่ม แก้ไข และกำหนดเป้าหมายแยกตามท่า</p></div>
    <a class="search-button action-link" href="{{ route('patients.create') }}">+ เพิ่มผู้ป่วยตัวอย่าง</a>
</div>
<div class="demo-alert"><span>✳</span><p><strong>สำหรับสาธิตเท่านั้น</strong> · ข้อมูลผู้ป่วยในหน้านี้เป็นข้อมูลสมมติ ห้ามใช้ชื่อหรือข้อมูลผู้ป่วยจริง</p></div>
<section class="panel">
    <div class="panel-heading"><div><h2>รายชื่อผู้ป่วยตัวอย่าง</h2><p>ผู้ป่วยที่ปิดใช้งานจะไม่ปรากฏในหน้าฝึก แต่ประวัติยังอยู่ในรายงาน</p></div></div>
    <div class="table-wrap management-table"><table>
        <thead><tr><th>ชื่อ</th><th>ห้อง</th><th>รหัส RFID</th><th>รหัสตัวอย่าง</th><th>สถานะผู้ป่วย</th><th>บัญชีเข้าสู่ระบบ</th><th>จัดการ</th></tr></thead>
        <tbody>
        @foreach ($patients as $patient)
            <tr><td><strong>{{ $patient['name'] }}</strong></td><td>{{ $patient['room'] }}</td><td><code>{{ $patient['rfid_code'] }}</code></td><td>{{ strtoupper($patient['id']) }}</td><td>{{ $patient['active'] ? 'ใช้งาน' : 'ปิดใช้งาน' }}</td><td><span class="login-not-configured">ยังไม่ตั้งค่า</span></td><td><a class="detail-link" href="{{ route('patients.edit', $patient['id']) }}">แก้ไขข้อมูล →</a></td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endsection
