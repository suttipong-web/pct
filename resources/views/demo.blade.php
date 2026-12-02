<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8f6">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PCT Care | เดโมบริหารข้อไหล่</title>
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

<main class="layout">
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
        <div class="card-header">
            <div><div class="overline">EXERCISE 01</div><h2>ประสานมือยกหมุน</h2><p>ขยับช้า ๆ ในระยะที่รู้สึกสบาย</p></div>
            <span class="step-badge" id="step-counter">ขั้น 1 / 5</span>
        </div>
        <ol class="step-timeline" id="step-timeline" aria-label="ลำดับขั้นการสาธิต"></ol>
        <div class="camera-stage" id="camera-stage">
            <video id="camera" autoplay playsinline muted></video>
            <canvas id="overlay" aria-hidden="true"></canvas>
            <div class="camera-placeholder" id="placeholder">
                <svg viewBox="0 0 220 190" role="img" aria-label="ภาพประกอบท่าประสานมือ">
                    <circle cx="110" cy="40" r="20" fill="#d2e8de"/>
                    <path d="M75 95c5-23 18-34 35-34s30 11 35 34l9 54H66z" fill="#bcdcca"/>
                    <path d="M73 87c-8 13-9 29 1 43l25 19M147 87c8 13 9 29-1 43l-25 19" fill="none" stroke="#6aa88d" stroke-width="14" stroke-linecap="round"/>
                    <circle cx="110" cy="152" r="18" fill="#f3b99a" stroke="#fff" stroke-width="4"/>
                    <circle cx="110" cy="152" r="30" fill="none" stroke="#ebaa70" stroke-width="2" stroke-dasharray="5 5"/>
                </svg>
                <strong>เริ่มต้นด้วยท่าสบาย ๆ</strong>
                <p>ตั้งมือถือให้เห็นไหล่ ศอก มือ และสะโพก<br>แล้วกดเปิดกล้องเพื่อทดลอง</p>
            </div>
            <span class="camera-label" id="camera-label" hidden><span></span> ภาพจากกล้อง</span>
            <div class="camera-status" id="camera-status" role="status">ยังไม่ได้เปิดกล้อง</div>
        </div>
        <div class="legend"><span><i class="legend-skeleton"></i> ตำแหน่งที่ตรวจพบ</span><span><i class="legend-target"></i> เป้าหมายบนภาพ</span><span>✓ ผ่านขั้น · ยืนยันเองจะแสดงกำกับ</span></div>
        <div class="instruction-card">
            <div class="instruction-heading">
                <h3 id="step-title">ประสานมือ</h3>
                <span id="step-index">01</span>
            </div>
            <div class="instruction-content">
                <div class="instruction-copy">
                    <div class="instruction-top"><span id="step-mode">กล้องช่วยตรวจตำแหน่งมือ</span></div>
                    <p id="step-instruction">ค่อย ๆ นำมือมาอยู่ใกล้กันด้านหน้าลำตัว</p>
                    <div id="feedback" class="feedback" role="status" aria-live="polite">เริ่มกล้อง หรือเลือกยืนยันขั้นด้วยตนเอง</div>
                </div>
                <figure class="pose-example" id="pose-example" data-step="hands">
                    <span class="pose-example-label">ท่าตัวอย่าง</span>
                    <svg viewBox="0 0 120 140" role="img" aria-labelledby="pose-title pose-description">
                        <title id="pose-title">ภาพตัวอย่างท่าประสานมือ</title>
                        <desc id="pose-description">ภาพประกอบท่ายืนและตำแหน่งแขนสำหรับขั้นปัจจุบัน</desc>
                        <circle class="pose-head" cx="60" cy="21" r="10"/>
                        <path class="pose-body" d="M47 48 Q60 43 73 48 L78 99 H42 Z"/>
                        <g class="pose-variant hands">
                            <path d="M47 49 Q49 61 57 70 M73 49 Q71 61 63 70 M57 70 Q60 73 63 70"/>
                        </g>
                        <g class="pose-variant lift">
                            <path d="M47 49 Q51 56 56 59 M73 49 Q69 56 64 59 M56 59 Q60 62 64 59"/>
                        </g>
                        <g class="pose-variant left">
                            <path d="M47 49 Q48 60 43 66 L34 67 M73 49 Q67 60 58 63 L42 66"/>
                        </g>
                        <g class="pose-variant right">
                            <path d="M47 49 Q53 60 62 63 L78 66 M73 49 Q72 60 77 66 L86 67"/>
                        </g>
                        <g class="pose-variant rest">
                            <path d="M47 49 L42 64 L40 84 M73 49 L78 64 L80 84"/>
                        </g>
                        <circle class="pose-hands" cx="60" cy="70" r="3"/>
                    </svg>
                    <figcaption id="pose-caption">ประสานมือด้านหน้าลำตัว</figcaption>
                </figure>
            </div>
        </div>
        <div class="controls">
            <button type="button" class="button primary" id="start-camera" disabled><span>◎</span> เปิดกล้อง</button>
            <button type="button" class="button secondary" id="stop-camera" hidden>หยุดกล้อง</button>
            <button type="button" class="button secondary" id="manual-next" disabled>ยืนยันขั้นเอง →</button>
            <button type="button" class="button secondary" id="retry-save" hidden>ลองบันทึกอีกครั้ง</button>
            <button type="button" class="button secondary" id="restart" hidden>เริ่มรอบใหม่ (บันทึกผล)</button>
        </div>
        <p id="save-status" class="save-status" role="status" aria-live="polite"></p>
        <a id="patient-report" class="patient-report" hidden>ดูรายงานผู้ป่วยตัวอย่าง →</a>
        <div id="repeat-guidance" class="repeat-guidance" hidden>
            <strong>ทำซ้ำเพิ่มเติม</strong>
            <p>หากผู้รักษากำหนด สามารถทำท่านี้ซ้ำอีก 4–5 รอบต่อเนื่องตามแผนที่ได้รับ หากปวดหรือมีอาการผิดปกติให้หยุด</p>
            <p>ไม่ต้องกดเริ่มรอบใหม่ กล้องหยุดแล้ว ระบบจะไม่ตรวจจับหรือบันทึกรอบเพิ่มเติม</p>
        </div>
        <p class="fineprint">มุมยกเป็นค่าประมาณ ไม่ใช่การวัดทางคลินิก ระบบตรวจตำแหน่งซ้าย–ขวา แต่ไม่ยืนยันการหมุนครบวงหรือการประสานนิ้ว สีเขียวไม่รับรองว่าท่าถูกต้องหรือปลอดภัย</p>
    </section>
</main>
<footer>หากปวดมากขึ้นหรือมีอาการผิดปกติ ให้หยุดและติดต่อทีมรักษา <span>·</span> PCT CARE DEMO</footer>
</body>
</html>
