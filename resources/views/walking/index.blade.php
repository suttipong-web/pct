@extends('reports.layout')

@section('title', 'แดชบอร์ดตรวจจับการเดิน')

@section('content')
<div class="page-heading walking-heading">
    <div>
        <div class="eyebrow">WALKING MONITOR <span>✦</span> ระบบตัวอย่าง</div>
        <h1>แดชบอร์ดตรวจจับการเดิน</h1>
        <p>ติดตามการเดินออกกำลังกายผ่านจุดตรวจ 1 → 2 ประจำวัน</p>
    </div>
    <div class="walking-date">◷ วันนี้ {{ $today->format('d/m/Y') }} <small>เวลาประเทศไทย</small></div>
</div>

<div class="demo-alert walking-alert">
    <span>✳</span>
    <p><strong>โหมดสาธิต · ยังไม่เชื่อมต่อ RFID Reader</strong> · ข้อมูลด้านล่างเป็นตัวอย่างการไหลของข้อมูล และจะไม่ถือเป็นการยืนยันการเดินจริง</p>
</div>

@if (session('success'))
    <p class="form-success" role="status">{{ session('success') }}</p>
@endif

<section class="summary-grid walking-summary" aria-label="สรุปการเดินวันนี้">
    <article class="summary-card">
        <div class="summary-top">รอบที่ผ่านครบ 1 → 2 <span class="summary-icon green">↗</span></div>
        <div class="summary-number">{{ $round_count }} <small>รอบ</small></div>
        <p>นับเมื่อพบจุด 1 แล้วตามด้วยจุด 2</p>
    </article>
    <article class="summary-card">
        <div class="summary-top">เวลาเดินรวม <span class="summary-icon sage">◷</span></div>
        <div class="summary-number">{{ intdiv($total_seconds, 60) }} <small>นาที {{ $total_seconds % 60 }} วินาที</small></div>
        <p>รวมเฉพาะรอบที่ผ่านครบทั้งสองจุด</p>
    </article>
    <article class="summary-card">
        <div class="summary-top">กำลังรอจุดที่ 2 <span class="summary-icon sage">◎</span></div>
        <div class="summary-number">{{ $walking_count }} <small>คน</small></div>
        <p>เริ่มผ่านจุด 1 แล้ว แต่ยังไม่พบจุด 2</p>
    </article>
    <article class="summary-card reader-summary">
        <div class="summary-top">สถานะ Reader <span class="summary-icon grey">⌁</span></div>
        <div class="reader-status"><span></span> DEMO · ยังไม่เชื่อมต่อ</div>
        <p>เตรียมจุดรับข้อมูลจากอุปกรณ์จริง</p>
    </article>
</section>

<section class="panel walking-panel" id="walking-dashboard">
    <div class="panel-heading">
        <div><div class="overline">PATIENT WALKING STATUS</div><h2>ผู้ป่วยและรายละเอียดการเดิน</h2><p>สรุปจำนวนรอบและเวลาที่ใช้วันนี้ แยกตามห้อง</p></div>
        <span class="goal-pill">เส้นทาง <strong>จุด 1 → จุด 2</strong></span>
    </div>
    <div class="walk-flow" aria-label="ลำดับการนับรอบ">
        <span class="walk-point">จุดที่ 1 <small>เริ่มจับเวลา</small></span>
        <span class="walk-connector" aria-hidden="true">→</span>
        <span class="walk-point">จุดที่ 2 <small>บันทึกเวลาครบ 1 รอบ</small></span>
        <span class="walk-rule">กลับมาจุดที่ 1 เพื่อเริ่มรอบถัดไป</span>
    </div>
    <div class="table-wrap">
        <table class="walking-table">
            <thead>
                <tr><th>ชื่อผู้ป่วย</th><th>ห้อง</th><th>รหัสตรวจจับ</th><th>สถานะวันนี้</th><th>รอบที่เดิน</th><th>เวลาเดินรวม</th><th>เฉลี่ย / รอบ</th><th>จำลองข้อมูล</th></tr>
            </thead>
            <tbody>
            @forelse ($patients as $patient)
                <tr>
                    <td><strong>{{ $patient['name'] }}</strong><small>{{ strtoupper($patient['id']) }}</small></td>
                    <td><span class="room-chip">ห้อง {{ $patient['room'] }}</span></td>
                    <td><code class="rfid-code">{{ $patient['rfid_code'] }}</code></td>
                    <td>
                        @if ($patient['walking'])
                            <span class="walk-state is-walking"><i></i> รอจุดที่ 2</span>
                            <small>เริ่ม {{ $patient['last_detection']->format('H:i') }} น.</small>
                        @elseif ($patient['rounds_today'] > 0)
                            <span class="walk-state is-done"><i></i> เดินแล้ววันนี้</span>
                        @else
                            <span class="walk-state is-idle"><i></i> ยังไม่มีข้อมูล</span>
                        @endif
                    </td>
                    <td><strong>{{ $patient['rounds_today'] }}</strong> รอบ</td>
                    <td>{{ intdiv($patient['seconds_today'], 60) }} นาที {{ $patient['seconds_today'] % 60 }} วินาที</td>
                    <td>
                        @if ($patient['average_seconds'] !== null)
                            {{ intdiv($patient['average_seconds'], 60) }} นาที {{ $patient['average_seconds'] % 60 }} วินาที
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        <form class="walk-simulate-form" method="post" action="{{ route('walking.simulate') }}">
                            @csrf
                            <input type="hidden" name="patient_id" value="{{ $patient['id'] }}">
                            <label class="sr-only" for="duration-{{ $patient['id'] }}">เวลาเดินตัวอย่างเป็นวินาที</label>
                            <input id="duration-{{ $patient['id'] }}" type="number" name="duration_seconds" value="60" min="5" max="3600" required>
                            <span>วินาที</span>
                            <button class="search-button" type="submit">จำลอง 1 รอบ</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td class="empty" colspan="8">ยังไม่มีผู้ป่วยที่เปิดใช้งาน</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel walking-history">
    <div class="panel-heading"><div><div class="overline">COMPLETED WALKS</div><h2>รายการเดินที่ผ่านครบสองจุด</h2><p>แสดงรายการล่าสุดไม่เกิน 20 รอบ · {{ $today->format('d/m/Y') }}</p></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ผู้ป่วย</th><th>ห้อง</th><th>เวลาเริ่ม · จุด 1</th><th>เวลาสิ้นสุด · จุด 2</th><th>ใช้เวลา</th><th>แหล่งข้อมูล</th></tr></thead>
            <tbody>
            @forelse ($rounds as $round)
                @php $patient = $patients->firstWhere('id', $round['patient_id']); @endphp
                @if ($patient)
                    <tr>
                        <td><strong>{{ $patient['name'] }}</strong></td>
                        <td>ห้อง {{ $patient['room'] }}</td>
                        <td>{{ $round['start_time']->format('H:i:s') }} น.</td>
                        <td>{{ $round['end_time']->format('H:i:s') }} น.</td>
                        <td><strong>{{ intdiv($round['duration_seconds'], 60) }} นาที {{ $round['duration_seconds'] % 60 }} วินาที</strong></td>
                        <td><span class="demo-source">{{ $round['source'] }}</span></td>
                    </tr>
                @endif
            @empty
                <tr><td class="empty" colspan="6">ยังไม่มีรอบเดินวันนี้ กด “จำลอง 1 รอบ” ในรายชื่อผู้ป่วยเพื่อทดลอง</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="panel integration-note">
    <div class="overline">FUTURE RFID INTEGRATION</div>
    <h2>โครงสร้างข้อมูลสำหรับเชื่อมต่อ Reader</h2>
    <p>เมื่อเชื่อมอุปกรณ์จริง Reader จะส่ง <code>รหัสตรวจจับ + หมายเลขจุด + เวลาที่อ่านได้</code> ระบบจับคู่จุด 1 กับจุด 2 ของผู้ป่วยจากรหัส RFID แล้วคำนวณจำนวนรอบและเวลาที่ใช้ โดยข้อมูลตัวอย่างจากปุ่มจำลองจะถูกแยกแหล่งข้อมูลไว้อย่างชัดเจน</p>
</section>
<p class="page-note">หน้านี้เป็นตัวอย่างระบบติดตามกิจกรรม ไม่ใช้แทนการประเมินการเดินหรือคำแนะนำจากทีมรักษา</p>
@endsection
