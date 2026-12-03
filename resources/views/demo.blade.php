<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8f6">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PCT Care | เดโมบริหารข้อไหล่</title>
    @include('partials.install-head')
    <script>
        window.demoAssetRoot = @json(rtrim(asset('/'), '/'));
        window.demoRoundUrl = @json(route('demo-rounds.store'));
        window.demoReportUrl = @json(route('reports.index'));
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ url('/') }}" aria-label="PCT Care หน้าหลัก">
        <span class="brand-icon">✳</span><span>PCT <strong>Care</strong><small>PHYSICAL THERAPY DEMO</small></span>
    </a>
    <nav class="demo-nav" aria-label="เมนูหลัก">
        <a href="{{ route('reports.index') }}">▦ ดูรายงานตัวอย่าง</a>
        <a href="{{ route('patients.index') }}">จัดการผู้ป่วย</a>
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.users.index') }}">บัญชีผู้ใช้</a>
        @endif
        <form class="demo-logout" method="post" action="{{ route('logout') }}">@csrf<button type="submit">ออกจากระบบ</button></form>
        <span class="demo-badge"><span></span> PROOF OF CONCEPT</span>
    </nav>
</header>

<main class="layout" id="main-layout">
    <section class="intro">
        <div class="eyebrow"><span>✦</span> กายภาพบำบัดที่บ้าน</div>
        <h1>ค่อย ๆ ขยับ<br><em>ไปด้วยกัน</em></h1>
        <p class="lead">ต้นแบบผู้ช่วยฝึกบริหารข้อไหล่ พร้อมภาพนำทางทีละขั้น เพื่อสาธิตความเป็นไปได้ของการใช้กล้องบนมือถือ</p>
        <div class="notice"><span>✳</span><p><strong>สำหรับการสาธิตเท่านั้น</strong><br>ไม่ใช่เครื่องมือแพทย์ และยังไม่ได้ตรวจสอบความแม่นยำทางคลินิก โปรดฝึกตามคำแนะนำของผู้รักษา</p></div>
        <div class="exercise-list">
            <div class="section-label"><span>โปรแกรมตัวอย่าง</span><span>01 / 05</span></div>
            <div class="exercise active"><span class="exercise-number">01</span><div><strong>ประสานมือยกหมุน</strong><small>ทดลองระบบนำทางด้วยกล้อง</small></div><span class="pill">เดโม</span></div>
            <div class="exercise muted"><span class="exercise-number">02</span><div><strong>จับไหล่ยก</strong><small>แนวทางสำหรับระยะถัดไป</small></div><span>—</span></div>
            <div class="exercise muted"><span class="exercise-number">03</span><div><strong>ไต่ผนัง</strong><small>แนวทางสำหรับระยะถัดไป</small></div><span>—</span></div>
            <div class="other-exercises">และท่ากางข้อศอก · กางและยกแขน</div>
        </div>
        <p class="privacy"><span>◈</span> ภาพกล้องประมวลผลบนอุปกรณ์ ไม่บันทึกหรือส่งภาพไปยังเซิร์ฟเวอร์</p>
    </section>

    <section class="demo-card" aria-label="หน้าจอสาธิต">
        @include('partials.install')
        <div id="exercise-overview">
            <div class="patient-select">
                <label for="demo-patient">เลือกผู้ป่วยตัวอย่างก่อนเริ่ม</label>
                <select id="demo-patient" required>
                    <option value="">-- เลือกผู้ป่วยตัวอย่าง --</option>
                    @foreach ($patients as $patient)
                        <option value="{{ $patient['id'] }}">{{ $patient['name'] }} ({{ strtoupper($patient['id']) }})</option>
                    @endforeach
                </select>
                <p>สำหรับทดสอบเท่านั้น ห้ามใช้ข้อมูลผู้ป่วยจริง</p>
            </div>
            <div class="overview-heading">
                <div class="overline">EXERCISE 01 · 5 ท่า</div>
                <h2>ประสานมือยกหมุน</h2>
                <p>ดูภาพรวมแต่ละท่าก่อนเริ่มฝึก ทำช้า ๆ ในระยะที่สบาย</p>
            </div>
            <ol class="movement-list" aria-label="รายการท่าในการฝึก">
                <li class="movement-card">
                    <span class="movement-number">01</span>
                    <svg class="movement-art art-hands" viewBox="0 0 64 72" aria-hidden="true"><circle cx="32" cy="10" r="6"/><path d="M22 27q10-8 20 0l3 27H19z"/><path d="M22 29 24 40l8 7 8-7 2-11"/></svg>
                    <span class="movement-copy"><strong>ประสานมือ</strong><small>นำมือมาอยู่ใกล้กันด้านหน้าลำตัว</small></span>
                    <span class="movement-check" aria-hidden="true">→</span>
                </li>
                <li class="movement-card">
                    <span class="movement-number">02</span>
                    <svg class="movement-art art-lift" viewBox="0 0 64 72" aria-hidden="true"><circle cx="32" cy="10" r="6"/><path d="M22 27q10-8 20 0l3 27H19z"/><path d="M22 29 26 36l6-3 6 3 4-7"/></svg>
                    <span class="movement-copy"><strong>ยกมือขึ้นด้านหน้า</strong><small>ยกมือที่ประสานขึ้นในระยะที่สบาย</small></span>
                    <span class="movement-check" aria-hidden="true">→</span>
                </li>
                <li class="movement-card">
                    <span class="movement-number">03</span>
                    <svg class="movement-art art-left" viewBox="0 0 64 72" aria-hidden="true"><circle cx="32" cy="10" r="6"/><path d="M22 27q10-8 20 0l3 27H19z"/><path d="M22 29 23 40l-8 5-7 1M42 29 38 40l-9 4-10 2"/></svg>
                    <span class="movement-copy"><strong>หมุนไปทางซ้าย</strong><small>เคลื่อนมือช้า ๆ ไปทางซ้าย</small></span>
                    <span class="movement-check" aria-hidden="true">→</span>
                </li>
                <li class="movement-card">
                    <span class="movement-number">04</span>
                    <svg class="movement-art art-right" viewBox="0 0 64 72" aria-hidden="true"><circle cx="32" cy="10" r="6"/><path d="M22 27q10-8 20 0l3 27H19z"/><path d="M22 29 26 40l9 4 10 2M42 29 41 40l8 5 7 1"/></svg>
                    <span class="movement-copy"><strong>หมุนไปทางขวา</strong><small>เคลื่อนมือช้า ๆ ไปทางขวา</small></span>
                    <span class="movement-check" aria-hidden="true">→</span>
                </li>
                <li class="movement-card">
                    <span class="movement-number">05</span>
                    <svg class="movement-art art-rest" viewBox="0 0 64 72" aria-hidden="true"><circle cx="32" cy="10" r="6"/><path d="M22 27q10-8 20 0l3 27H19z"/><path d="m22 29-5 11 1 11m24-22 5 11-1 11"/></svg>
                    <span class="movement-copy"><strong>ปล่อยแขนแนบลำตัว</strong><small>ค่อย ๆ วางแขนลงข้างลำตัว</small></span>
                    <span class="movement-check" aria-hidden="true">→</span>
                </li>
            </ol>
            <div class="overview-actions">
                <p>ใช้กล้องช่วยนำทาง หรือยืนยันขั้นด้วยตนเองได้</p>
                <button type="button" class="button primary" id="enter-training" disabled>เริ่มฝึก <span aria-hidden="true">→</span></button>
            </div>
        </div>
        <div id="training-view" hidden>
        <button type="button" class="back-to-overview" id="back-to-overview">← ดูรายการท่า</button>
        <div class="instruction-heading step-heading">
            <h3 id="step-title">ประสานมือ</h3>
            <span id="step-index">01</span>
        </div>
        <ol class="step-timeline" id="step-timeline" aria-label="ลำดับขั้นการสาธิต"></ol>
        <div class="camera-stage" id="camera-stage">
            <video id="camera" autoplay playsinline muted></video>
            <canvas id="overlay" aria-hidden="true"></canvas>
            <div class="camera-placeholder" id="placeholder">
                <div id="placeholder-start">
                    <svg viewBox="0 0 220 190" role="img" aria-label="ภาพประกอบท่าประสานมือ">
                        <circle cx="110" cy="40" r="20" fill="#d2e8de"/>
                        <path d="M75 95c5-23 18-34 35-34s30 11 35 34l9 54H66z" fill="#bcdcca"/>
                        <path d="M73 87c-8 13-9 29 1 43l25 19M147 87c8 13 9 29-1 43l-25 19" fill="none" stroke="#6aa88d" stroke-width="14" stroke-linecap="round"/>
                        <circle cx="110" cy="152" r="18" fill="#f3b99a" stroke="#fff" stroke-width="4"/>
                        <circle cx="110" cy="152" r="30" fill="none" stroke="#ebaa70" stroke-width="2" stroke-dasharray="5 5"/>
                    </svg>
                    <strong>เริ่มต้นด้วยท่าสบาย ๆ</strong>
                    <p>ตั้งกล้องให้เห็นไหล่ ศอก และมือทั้งสองข้าง<br>แล้วกดเปิดกล้องเพื่อทดลอง</p>
                </div>
                <div id="placeholder-complete" class="camera-complete" hidden>
                    <div class="celebration-art" aria-hidden="true">
                        <span class="celebration-spark spark-one">✦</span>
                        <span class="celebration-spark spark-two">✧</span>
                        <span class="celebration-spark spark-three">✦</span>
                        <svg viewBox="0 0 96 96">
                            <path class="award-ribbon" d="m31 59-5 27 22-12 22 12-5-27"/>
                            <circle class="award-medal" cx="48" cy="40" r="29"/>
                            <path class="award-star" d="m48 20 6 13 14 2-10 10 2 14-12-7-12 7 2-14-10-10 14-2z"/>
                        </svg>
                    </div>
                    <strong id="score-message">เยี่ยมมาก <span id="demo-score"></span> คะแนน</strong>
                    <span class="score-demo-note">คะแนนสุ่มสำหรับเดโมเท่านั้น ไม่ใช่คะแนนประเมินทางการแพทย์</span>
                    <p>ทำซ้ำและทำต่อเนื่อง อีก 4–5 รอบต่อเนื่องตามแผนที่ได้รับค่ะ</p>
                </div>
            </div>
            <span class="camera-label" id="camera-label" hidden><span></span> ภาพจากกล้อง</span>
            <div class="camera-status" id="camera-status" role="status">ยังไม่ได้เปิดกล้อง</div>
        </div>
        <div class="legend"><span><i class="legend-skeleton"></i> ตำแหน่งที่ตรวจพบ</span><span><i class="legend-target"></i> เป้าหมายบนภาพ</span><span>✓ ผ่านขั้น · ยืนยันเองจะแสดงกำกับ</span></div>
        <div class="controls">
            <button type="button" class="button primary" id="start-camera" disabled><span>◎</span> เปิดกล้อง</button>
            <button type="button" class="button secondary" id="stop-camera" hidden>หยุดกล้อง</button>
            <button type="button" class="button secondary" id="manual-next" disabled>ยืนยันขั้นเอง →</button>
            <button type="button" class="button secondary sound-toggle" id="sound-toggle" aria-pressed="true">🔊 เสียงตอบรับเปิด</button>
            <button type="button" class="button secondary" id="retry-save" hidden>ลองบันทึกอีกครั้ง</button>
            <button type="button" class="button secondary" id="restart" hidden>เริ่มรอบใหม่ (บันทึกผล)</button>
        </div>
        <p id="save-status" class="save-status" role="status" aria-live="polite"></p>
        <a id="patient-report" class="patient-report" hidden>ดูรายงานผู้ป่วยตัวอย่าง →</a>
        <p class="fineprint">มุมยกเป็นค่าประมาณ ไม่ใช่การวัดทางคลินิก ระบบตรวจตำแหน่งซ้าย–ขวา แต่ไม่ยืนยันการหมุนครบวงหรือการประสานนิ้ว สีเขียวไม่รับรองว่าท่าถูกต้องหรือปลอดภัย</p>
        </div>
    </section>
</main>
<footer>หากปวดมากขึ้นหรือมีอาการผิดปกติ ให้หยุดและติดต่อทีมรักษา <span>·</span> PCT CARE DEMO</footer>
</body>
</html>
