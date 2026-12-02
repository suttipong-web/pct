@extends('reports.layout')

@section('title', 'รายละเอียดผู้ป่วยตัวอย่าง')

@section('content')
<a class="back-link" href="{{ route('reports.index', ['exercise' => $exercise]) }}">← กลับไปยังรายชื่อผู้ป่วย</a>
<div class="page-heading detail-heading" id="report-detail-heading">
    <div class="patient-heading">
        <span class="avatar large">{{ mb_substr($patient['name'], 0, 1) }}</span>
        <div><div class="eyebrow">PATIENT DETAIL <span>✦</span> ข้อมูลตัวอย่าง</div><h1>{{ $patient['name'] }}</h1><p>{{ strtoupper($patient['id']) }} · {{ $exercises[$exercise] }}{{ $patient['active'] ? '' : ' · ปิดใช้งาน' }}</p><a class="detail-link" href="{{ route('patients.edit', $patient['id']) }}">แก้ไขผู้ป่วยและเป้าหมาย</a></div>
    </div>
    <div class="goal-pill">เป้าหมายตัวอย่าง <strong>{{ $goal }} รอบ / วัน</strong></div>
</div>
<form class="exercise-filter" method="get">
    <label for="report-exercise">เลือกท่า</label>
    <select id="report-exercise" name="exercise">
        @foreach ($exercises as $key => $name)
            <option value="{{ $key }}" @selected($exercise === $key)>{{ $name }}{{ $key !== 'clasp' ? ' (ยังไม่มีหน้าฝึก)' : '' }}</option>
        @endforeach
    </select>
    <button class="search-button" type="submit">ดูรายงาน</button>
</form>
<div class="demo-alert"><span>✳</span><p><strong>ข้อมูลสำหรับสาธิตเท่านั้น</strong> · คะแนนในรายงานเป็นคะแนนสุ่ม 85–99 เพื่อทดลองหน้าจอ ไม่ใช่ผลประเมินหรือคะแนนทางคลินิก ห้ามใช้ข้อมูลผู้ป่วยจริง</p></div>

<section class="detail-stats" id="report-detail-stats" aria-label="สรุปข้อมูล 7 วัน">
    <article class="summary-card"><div class="summary-top">รอบที่บันทึกวันนี้ <span class="summary-icon sage">◷</span></div><div class="summary-number">{{ $patient['today']['count'] === null ? '—' : $patient['today']['count'] }} <small>/ {{ $goal }} รอบ</small></div>@include('reports._status', ['status' => $patient['today']['status']])</article>
    <article class="summary-card"><div class="summary-top">รอบทั้งหมด <span class="summary-icon green">↗</span></div><div class="summary-number">{{ $patient['total'] }} <small>รอบ</small></div><p>จากข้อมูลที่มีใน 7 วัน</p></article>
    <article class="summary-card"><div class="summary-top">วันที่ครบเป้าหมาย <span class="summary-icon sage">✓</span></div><div class="summary-number">{{ $patient['met_days'] }} <small>/ {{ $patient['recorded_days'] }} วันที่มีข้อมูล</small></div><p>ไม่นับวันที่ไม่มีข้อมูล</p></article>
    <article class="summary-card score-summary"><div class="summary-top">คะแนนเฉลี่ย 7 วัน <span class="summary-icon green">★</span></div><div class="summary-number">{{ $patient['score_average'] ?? '—' }} <small>{{ $patient['score_average'] === null ? '' : '/ 100' }}</small></div><p>{{ $patient['score_count'] }} รอบที่มีคะแนน · คะแนนเดโมสุ่ม</p></article>
</section>

<section class="panel chart-panel" id="report-chart">
    <div class="panel-heading"><div><div class="overline">ACTIVITY</div><h2>ความสม่ำเสมอในการฝึก</h2><p>จำนวนรอบที่บันทึกในแต่ละวัน · ย้อนหลัง 7 วัน</p></div><span class="chart-date">{{ $patient['days']->first()['date']->format('d/m') }} – {{ $patient['days']->last()['date']->format('d/m/Y') }}</span></div>
    @php $chartMax = max($goal + 1, $patient['days']->max(fn ($day) => $day['count'] ?? 0)); @endphp
    <div class="chart-key"><span><i class="key-dot met"></i> ครบเป้าหมาย</span><span><i class="key-dot below"></i> ยังไม่ครบ</span><span><i class="key-dot unknown"></i> ไม่มีข้อมูล</span><span><i class="key-line"></i> เป้าหมายวันนี้ {{ $goal }} รอบ</span></div>
    <div class="chart" role="img" aria-label="กราฟจำนวนรอบย้อนหลัง 7 วัน รายละเอียดตัวเลขอยู่ในตารางสรุปรายวันด้านล่าง">
        <div class="chart-y"><span>{{ $chartMax }}</span><span>0</span></div>
        <div class="chart-plot">
            <div class="goal-line" style="bottom: {{ 100 * $goal / $chartMax }}%"><span>{{ $goal }} รอบ</span></div>
            <div class="bar-series">
                @foreach ($patient['days'] as $day)
                    @php $height = $day['count'] === null ? 0 : 100 * $day['count'] / $chartMax; @endphp
                    <div class="bar-column">
                        @if ($day['count'] === null)
                            <span class="bar-value" style="bottom: 4px">—</span>
                        @else
                            <span class="bar-value" style="bottom: calc({{ $height }}% + 5px)">{{ $day['count'] }}</span>
                            <span class="bar bar-{{ $day['status'] }}" style="height: {{ $height }}%"></span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="chart-labels" aria-hidden="true">@foreach ($patient['days'] as $day)<span>{{ $day['date']->format('d/m') }}</span>@endforeach</div>
    <p class="chart-note">เส้นประแสดงเป้าหมายวันนี้ สีแต่ละวันเทียบกับเป้าหมายที่มีผลในวันนั้น และ — คือไม่มีข้อมูล</p>
</section>

<section class="panel" id="report-daily">
    <div class="panel-heading"><div><div class="overline">DAILY SUMMARY</div><h2>สรุปรายวัน</h2><p>จำนวนรอบและสถานะในแต่ละวัน</p></div><span class="chart-date">ย้อนหลัง 7 วัน</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>วันที่</th><th>จำนวนรอบ</th><th>เป้าหมาย</th><th>สถานะ</th></tr></thead>
        <tbody>@foreach ($patient['days']->reverse() as $day)
            <tr><td>{{ $day['date']->format('d/m/Y') }}{{ $day['date']->isSameDay($patient['today']['date']) ? ' · วันนี้' : '' }}</td><td><strong>{{ $day['count'] === null ? '—' : $day['count'] }}</strong> รอบ</td><td>{{ $day['goal'] }} รอบ</td><td>@include('reports._status', ['status' => $day['status']])</td></tr>
        @endforeach</tbody>
    </table></div>
</section>

<section class="panel" id="report-events">
    <div class="panel-heading"><div><div class="overline">ACTIVITY LOG</div><h2>รายละเอียดรายการฝึก</h2><p>หนึ่งรายการทดสอบคือทำครบ 5 ขั้นเดโม ไม่ใช่การนับวงหมุนจริง · เวลาประเทศไทย</p></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>วันที่ / เวลา</th><th>ท่าที่ฝึก</th><th>จำนวน</th><th>คะแนนเดโม</th><th>วิธีบันทึก</th><th>ประเภทข้อมูล</th></tr></thead>
        <tbody>
        @php $events = $patient['days']->reverse()->flatMap(fn ($day) => array_reverse($day['events'])); @endphp
        @forelse ($events as $event)
            <tr><td>{{ $event['time']->format('d/m/Y') }} <small>{{ $event['time']->format('H:i') }} น.</small></td><td>{{ $exercises[$exercise] }}</td><td>1 รอบ</td><td>{{ $event['score'] === null ? '—' : $event['score'].' / 100' }}</td><td>{{ $event['source'] }}</td><td>{{ $event['kind'] }}</td></tr>
        @empty
            <tr><td class="empty" colspan="6">ไม่มีรายการฝึกที่บันทึกในช่วงนี้</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
<p class="page-note">ข้อมูลตัวอย่างไม่สรุปความถูกต้องของท่าหรือผลการรักษา หากมีอาการผิดปกติให้หยุดและติดต่อทีมรักษา</p>
@endsection
