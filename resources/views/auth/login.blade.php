<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">

    {{-- Panel kiri (desktop) --}}
    <section class="auth-hero">
        <div class="brand">
            <div class="brand-logo"><i class="bi bi-folder2-open"></i></div>
            <div>
                <div class="brand-name fs-5">{{ config('app.name') }}</div>
                <div class="brand-sub">Manajemen berkas fakultas</div>
            </div>
        </div>

        <div>
            <h1 class="auth-title mb-3">Semua berkas unit,<br><span>satu tempat rapi.</span></h1>
            <p class="auth-lead mb-4">Kelola dokumen tiap unit dan siapkan bukti akreditasi tanpa repot mencari file satu per satu.</p>

            <div class="auth-feature">
                <div class="ico"><i class="bi bi-folder-check"></i></div>
                <div><b>Folder per unit</b><small>Setiap unit punya ruang penyimpanan sendiri.</small></div>
            </div>
            <div class="auth-feature">
                <div class="ico"><i class="bi bi-clipboard-check"></i></div>
                <div><b>Siap untuk akreditasi</b><small>Kelompokkan dokumen sesuai kebutuhan event dan pantau progresnya.</small></div>
            </div>
            <div class="auth-feature">
                <div class="ico"><i class="bi bi-shield-lock"></i></div>
                <div><b>Tersimpan aman</b><small>File tersimpan di Google Drive, akses diatur per unit.</small></div>
            </div>
        </div>

        <small class="text-white-50">&copy; {{ date('Y') }} {{ config('app.name') }}</small>
    </section>

    {{-- Panel form --}}
    <section class="auth-panel">
        <div class="auth-card">
            <div class="brand d-lg-none mb-4">
                <div class="brand-logo"><i class="bi bi-folder2-open"></i></div>
                <div>
                    <div class="fw-bold fs-5" style="color:var(--navy-900)">{{ config('app.name') }}</div>
                    <div class="text-muted small">Manajemen berkas fakultas</div>
                </div>
            </div>

            <h3 class="mb-1">Selamat datang 👋</h3>
            <p class="text-muted mb-4">Masuk untuk mengelola berkas unit Anda.</p>

            @if($errors->any())
                <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" id="loginForm">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <div class="input-group input-icon">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               class="form-control" placeholder="nama@kampus.ac.id" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group input-icon">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        <button type="button" class="btn btn-eye" id="togglePw" tabindex="-1" aria-label="Tampilkan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Ingat saya</label>
                </div>

                <button class="btn btn-primary w-100 py-2" id="loginBtn">Masuk</button>
            </form>

            <p class="text-center text-muted small mt-4 mb-0">Lupa password? Hubungi admin unit atau admin fakultas.</p>
        </div>
    </section>
</div>

<script>
    const pw = document.getElementById('password');
    document.getElementById('togglePw').addEventListener('click', function () {
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        this.innerHTML = '<i class="bi ' + (show ? 'bi-eye-slash' : 'bi-eye') + '"></i>';
    });

    document.getElementById('loginForm').addEventListener('submit', function () {
        const b = document.getElementById('loginBtn');
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
    });
</script>
</body>
</html>