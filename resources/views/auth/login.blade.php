<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Sistem Pemeliharaan Aset Dinas</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="login-screen" id="login-container">
    <section class="login-card" id="login-card">
        <div class="login-accent"></div>
        <div class="login-head">
            <div class="login-anchor-mark">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="3"/><path d="M12 22V8"/><path d="M5 12H2a10 10 0 0 0 20 0h-3"/><path d="M5 12a7 7 0 0 0 14 0"/></svg>
            </div>
            <h1>Sistem Pemeliharaan Aset Dinas</h1>
            <p class="login-office">Distrik Navigasi Tipe A Kelas I Palembang</p>
            <p class="login-ministry">Kementerian Perhubungan RI</p>
        </div>

        @if ($errors->any())
            <div class="error-box"><span class="error-icon">!</span> {{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="login-form">
            @csrf
            <div class="form-row">
                <label>Username</label>
                <div class="input-shell">
                    <span><svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></span>
                    <input id="login-username-input" class="field" name="username" type="text" value="{{ old('username') }}" autocomplete="username" placeholder="Masukkan username admin" required>
                </div>
            </div>
            <div class="form-row">
                <label>Password</label>
                <div class="input-shell">
                    <span><svg viewBox="0 0 24 24"><path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-3-3L21 2"/><path d="M15 7l2 2"/></svg></span>
                    <input id="login-password-input" class="field" name="password" type="password" value="" autocomplete="current-password" placeholder="Masukkan password" required>
                </div>
            </div>
            <div class="login-divider"></div>
            <button id="login-submit-button" class="btn btn-dark login-submit" type="submit">
                <svg viewBox="0 0 24 24"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.6a1 1 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                Masuk ke Dashboard
            </button>
        </form>

        <div class="login-footer">
            Dukungan Teknis Staf &amp; Bidang Logistik Navigasi<br>
            <span>v1.0.0 (admin / navigasi)</span>
        </div>
    </section>
</main>
</body>
</html>
