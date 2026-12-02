@if ($status === 'met')
    <span class="status status-met"><span aria-hidden="true">●</span> ครบเป้าหมาย</span>
@elseif ($status === 'below')
    <span class="status status-below"><span aria-hidden="true">●</span> ยังไม่ครบ</span>
@else
    <span class="status status-unknown"><span aria-hidden="true">●</span> ไม่มีข้อมูล</span>
@endif
