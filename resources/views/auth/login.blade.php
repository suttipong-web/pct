<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f8f6">
    <title>เข้าสู่ระบบ | PCT Care</title>
    @include('partials.install-head')
    @vite(['resources/css/report.css', 'resources/js/report.js'])
</head>
<body>
<main class="auth-page">
    <section class="auth-card" aria-labelledby="login-title">
        <a class="brand auth-brand" href="{{ route('login') }}">
            <span class="brand-mark">✳</span><span>PCT <strong>Care</strong><small>PHYSICAL THERAPY DEMO</small></span>
        </a>
        <div class="eyebrow">STAFF ACCESS <span>✦</span> สำหรับเจ้าหน้าที่</div>
        <h1 id="login-title">เข้าสู่ระบบ</h1>
        <p class="auth-description">ใช้บัญชีที่ผู้ดูแลระบบสร้างให้ ไม่มีการสมัครสมาชิกด้วยตนเอง</p>
        @if (session('status'))
            <p class="form-success" role="status">{{ session('status') }}</p>
        @endif
        <form method="post" action="{{ route('login') }}" class="patient-form auth-form">
            @csrf
            <label for="email">อีเมล</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
            <label for="password">รหัสผ่าน</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
            <button class="search-button auth-submit" type="submit">เข้าสู่ระบบ</button>
        </form>
        <p class="auth-note">หากยังไม่มีบัญชี ให้ติดต่อผู้ดูแลระบบของหน่วยงาน</p>
        @include('partials.install')
    </section>
</main>
</body>
</html>
