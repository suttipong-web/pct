@extends('reports.layout')

@section('title', 'รายงานการฝึก')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">OVERVIEW <span>✦</span> ภาพรวมการฝึก</div>
        <h1>รายงานการฝึก</h1>
        <p>ติดตามความสม่ำเสมอของผู้ป่วยในภาพรวม</p>
    </div>
    <div class="date-pill" id="report-date"><span>◷</span> วันนี้ {{ $today->format('d/m/Y') }} <small>เวลาประเทศไทย</small></div>
</div>
<div class="demo-alert"><span>✳</span><p><strong>ข้อมูลสำหรับสาธิตเท่านั้น</strong> · คะแนนเป็นคะแนนสุ่มจากหน้าฝึก ไม่ใช่การประเมินทางการแพทย์ รวมข้อมูลสมมติกับผลทดสอบ ห้ามใช้ข้อมูลผู้ป่วยจริง เป้าหมายรายบุคคลเป็นเพียงตัวอย่าง รวมผู้ป่วยที่ปิดใช้งานแล้ว</p></div>

<section class="summary-grid" id="report-summary" aria-label="สรุปสถานะวันนี้">
    <article class="summary-card"><div class="summary-top">ผู้ป่วยตัวอย่าง <span class="summary-icon sage">♧</span></div><div class="summary-number">{{ $total }} <small>คน</small></div><p>ทั้งหมดในระบบตัวอย่าง</p></article>
    <article class="summary-card"><div class="summary-top">ครบเป้าหมายวันนี้ <span class="summary-icon green">✓</span></div><div class="summary-number">{{ $met }} <small>คน</small></div><p>ตามเป้าหมายรายบุคคล</p></article>
    <article class="summary-card"><div class="summary-top">ยังไม่ครบวันนี้ <span class="summary-icon red">!</span></div><div class="summary-number">{{ $below }} <small>คน</small></div><p>ต่ำกว่าเป้าหมายรายบุคคล</p></article>
    <article class="summary-card"><div class="summary-top">ไม่มีข้อมูลวันนี้ <span class="summary-icon grey">—</span></div><div class="summary-number">{{ $unknown }} <small>คน</small></div><p>ยังไม่มีบันทึก ไม่ใช่ 0 รอบ</p></article>
</section>

<section class="panel patient-panel">
    <div class="panel-heading">
        <div><div class="overline">PATIENT LIST</div><h2>รายชื่อผู้ป่วย</h2><p>เลือกชื่อเพื่อดูกราฟและรายละเอียดการฝึกย้อนหลัง</p></div>
        <div class="goal-pill">ท่าที่แสดง <strong>{{ $exercises[$exercise] }}</strong></div>
    </div>
    <form class="search-form" method="get" action="{{ route('reports.index') }}">
        <label class="sr-only" for="patient-search">ค้นหาชื่อหรือรหัสผู้ป่วยตัวอย่าง</label>
        <div class="search-field"><span aria-hidden="true">⌕</span><input id="patient-search" type="search" name="q" value="{{ $query }}" maxlength="80" placeholder="ค้นหาชื่อ หรือรหัสผู้ป่วยตัวอย่าง"></div>
        <label for="report-exercise">ท่า</label>
        <select id="report-exercise" name="exercise">
            @foreach ($exercises as $key => $name)
                <option value="{{ $key }}" @selected($exercise === $key)>{{ $name }}{{ $key !== 'clasp' ? ' (ยังไม่มีหน้าฝึก)' : '' }}</option>
            @endforeach
        </select>
        <button class="search-button" type="submit">ค้นหา</button>
        @if ($query !== '') <a class="clear-search" href="{{ route('reports.index', ['exercise' => $exercise]) }}">ล้างการค้นหา</a> @endif
    </form>
    @error('q') <p class="form-error">{{ $message }}</p> @enderror
    <div class="table-wrap">
        <table>
            <thead><tr><th>ผู้ป่วยตัวอย่าง</th><th>วันนี้</th><th>สถานะวันนี้</th><th>รวม 7 วัน</th><th>คะแนนล่าสุด</th><th>ฝึกล่าสุด</th><th><span class="sr-only">รายละเอียด</span></th></tr></thead>
            <tbody id="report-patient-rows">
            @forelse ($patients as $patient)
                <tr>
                    <td><div class="patient-cell"><span class="avatar">{{ mb_substr($patient['name'], 0, 1) }}</span><div><a class="patient-name" href="{{ route('reports.show', ['patient' => $patient['id'], 'exercise' => $exercise]) }}">{{ $patient['name'] }}</a><small>{{ strtoupper($patient['id']) }}{{ $patient['active'] ? '' : ' · ปิดใช้งาน' }}</small></div></div></td>
                    <td><strong>{{ $patient['today']['count'] === null ? '—' : $patient['today']['count'] }} / {{ $patient['today']['goal'] }}</strong><small>รอบ</small></td>
                    <td>@include('reports._status', ['status' => $patient['today']['status']])</td>
                    <td><strong>{{ $patient['total'] }}</strong><small>รอบที่บันทึก</small></td>
                    <td><strong>{{ $patient['last_score'] === null ? '—' : $patient['last_score'].' / 100' }}</strong><small>{{ $patient['last_score'] === null ? 'ไม่มีคะแนนเดโม' : 'คะแนนสุ่มจากรอบล่าสุด' }}</small></td>
                    <td>{{ $patient['last_event'] ? $patient['last_event']['time']->format('d/m/Y') : '—' }}<small>{{ $patient['last_event'] ? $patient['last_event']['time']->format('H:i').' น.' : 'ไม่มีรายการ' }}</small></td>
                    <td><a class="detail-link" href="{{ route('reports.show', ['patient' => $patient['id'], 'exercise' => $exercise]) }}">ดูรายละเอียด <span>→</span></a></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">ไม่พบผู้ป่วยตัวอย่างที่ตรงกับคำค้น</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer" id="report-table-footer"><span>แสดง {{ $patients->count() }} จาก {{ $patients->total() }} รายการ{{ $query !== '' ? ' ที่ตรงกับคำค้น' : '' }}</span>
        @if ($patients->hasPages())
            <div class="pagination">
                @if ($patients->previousPageUrl()) <a href="{{ $patients->previousPageUrl() }}">← ก่อนหน้า</a> @endif
                <span>หน้า {{ $patients->currentPage() }} / {{ $patients->lastPage() }}</span>
                @if ($patients->nextPageUrl()) <a href="{{ $patients->nextPageUrl() }}">ถัดไป →</a> @endif
            </div>
        @endif
    </div>
</section>
<p class="page-note">“ยังไม่ครบ” หมายถึงจำนวนที่บันทึกต่ำกว่าเป้าหมายตัวอย่าง รวมถึง 0 รอบที่มีการบันทึกไว้ วันนี้ยังไม่สิ้นสุด ส่วน “ไม่มีข้อมูล” ไม่สรุปว่าผู้ป่วยไม่ได้ฝึก</p>
@endsection
