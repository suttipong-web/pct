<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8f6">
    <title>@yield('title') | PCT Care</title>
    @include('partials.install-head')
    @vite(['resources/css/report.css', 'resources/js/report.js'])
</head>
<body>
<header class="report-header">
    <div class="header-inner">
        <a class="brand" href="{{ route('demo') }}"><span class="brand-mark">✳</span><span>PCT <strong>Care</strong><small>PHYSICAL THERAPY DEMO</small></span></a>
        <nav class="navigation" aria-label="เมนูหลัก">
            <a href="{{ route('demo') }}">หน้าฝึก</a>
            <a @class(['active' => request()->routeIs('reports.*')]) href="{{ route('reports.index') }}">รายงาน</a>
            <a @class(['active' => request()->routeIs('walking.*')]) href="{{ route('walking.index') }}">ตรวจจับการเดิน</a>
            <a @class(['active' => request()->routeIs('patients.*')]) href="{{ route('patients.index') }}">จัดการผู้ป่วย</a>
            @if (auth()->user()->isAdmin())
                <a @class(['active' => request()->routeIs('admin.users.*')]) href="{{ route('admin.users.index') }}">บัญชีผู้ใช้</a>
            @endif
        </nav>
        <div class="header-account">
            <span class="header-tag">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">ออกจากระบบ</button></form>
        </div>
    </div>
</header>
<main class="report-main">
    @include('partials.install')
    @if (request()->routeIs('reports.*'))
        <p id="live-status" class="live-status" role="status">● รายงานอัปเดตอัตโนมัติทุก 5 วินาที</p>
    @endif
    @yield('content')
</main>
<footer class="report-footer">PCT Care Demo <span>·</span> ข้อมูลสมมติเพื่อการนำเสนอ ไม่ใช่ข้อมูลผู้ป่วยจริง</footer>
</body>
</html>
