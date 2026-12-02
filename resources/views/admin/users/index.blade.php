@extends('reports.layout')

@section('title', 'จัดการบัญชีผู้ใช้')

@section('content')
<div class="page-heading">
    <div>
        <div class="eyebrow">ACCOUNT MANAGEMENT <span>✦</span> สำหรับผู้ดูแลระบบ</div>
        <h1>จัดการบัญชีผู้ใช้</h1>
        <p>สร้างบัญชีเจ้าหน้าที่และผู้ดูแล ปิดใช้งานบัญชีแทนการลบเพื่อเก็บประวัติ</p>
    </div>
    <a class="search-button action-link" href="{{ route('admin.users.create') }}">+ เพิ่มบัญชี</a>
</div>
@if (session('success')) <p class="form-success" role="status">{{ session('success') }}</p> @endif
@if ($errors->any()) <div class="form-error" role="alert">{{ $errors->first() }}</div> @endif

<section class="panel management-table">
    <div class="table-wrap">
        <table>
            <thead><tr><th>ชื่อ</th><th>อีเมล</th><th>บทบาท</th><th>สถานะ</th><th><span class="sr-only">จัดการ</span></th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><strong>{{ $user->name }}</strong></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->isAdmin() ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่ / นักกายภาพ' }}</td>
                    <td><span class="account-state {{ $user->is_active ? 'is-active' : 'is-inactive' }}">{{ $user->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</span></td>
                    <td><a class="detail-link" href="{{ route('admin.users.edit', $user) }}">แก้ไขบัญชี →</a></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="5">ยังไม่มีบัญชีผู้ใช้</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="table-footer">
            <span>หน้า {{ $users->currentPage() }} / {{ $users->lastPage() }}</span>
            <div class="pagination">
                @if ($users->previousPageUrl()) <a href="{{ $users->previousPageUrl() }}">← ก่อนหน้า</a> @endif
                @if ($users->nextPageUrl()) <a href="{{ $users->nextPageUrl() }}">ถัดไป →</a> @endif
            </div>
        </div>
    @endif
</section>
<p class="page-note">บัญชีผู้ดูแลที่ใช้งานอยู่ต้องมีอย่างน้อยหนึ่งบัญชี ระบบไม่อนุญาตให้ผู้ดูแลลดสิทธิ์หรือปิดบัญชีของตนเองขณะเข้าสู่ระบบ</p>
@endsection
