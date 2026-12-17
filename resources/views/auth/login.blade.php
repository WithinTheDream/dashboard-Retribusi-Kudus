<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Retribusi Sampah Kudus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin-ui.css') }}?v={{ filemtime(public_path('css/admin-ui.css')) }}">
</head>
<body>

<div class="auth-shell">
    <!-- Brand Visual Panel -->
    <aside class="auth-visual" aria-label="Tentang Portal Retribusi Kudus">
        <div style="display: flex; align-items: center; gap: 12px;">
            <div class="brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                </svg>
            </div>
            <div>
                <div style="font-size: 16px; font-weight: 800; letter-spacing: -0.02em;">Retribusi Kudus</div>
                <div style="font-size: 12px; color: rgba(236, 253, 245, 0.78);">Dinas Lingkungan Hidup Kab. Kudus</div>
            </div>
        </div>

        <div style="max-inline-size: 460px;">
            <span class="hero-pill" style="margin-block-end: 16px;">Portal Administrasi Terpadu</span>
            <h1 style="font-size: clamp(1.75rem, 1.4rem + 1.4vw, 2.35rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1.15; margin-block-end: 14px;">
                Kelola Retribusi Persampahan Lebih Transparan &amp; Real-Time.
            </h1>
            <p style="font-size: 14.5px; line-height: 1.65; color: rgba(236, 253, 245, 0.84);">
                Pantau wajib retribusi aktif, verifikasi pengajuan warga, tagihan, setoran tunai petugas, monitoring pengambilan sampah, hingga audit log dari satu panel.
            </p>
        </div>

        <div style="font-size: 12px; color: rgba(236, 253, 245, 0.7);">
            &copy; {{ date('Y') }} Sistem Retribusi Pelayanan Persampahan Kabupaten Kudus
        </div>
    </aside>

    <!-- Login Form Panel -->
    <main class="auth-form-pane">
        <div class="auth-card">
            <div style="margin-block-end: 24px;">
                <h2 style="font-size: 22px; font-weight: 800; letter-spacing: -0.025em; color: var(--text-primary); margin-block-end: 6px;">
                    Masuk ke Dashboard
                </h2>
                <p style="font-size: 13.5px; color: var(--text-muted);">
                    Gunakan akun operator, bendahara, atau pimpinan Anda.
                </p>
            </div>

            @if ($errors->any())
                <div class="ui-alert ui-alert-error">
                    <strong>Gagal masuk:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login.process') }}" method="POST" class="form-grid cols-1" style="gap: 16px;">
                @csrf

                <div class="form-group">
                    <label class="form-label" for="username">Username / Email <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus class="form-control" placeholder="Masukkan username atau email...">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" required class="form-control" placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label class="form-label" for="captcha">Kode Keamanan (Captcha) <span class="req">*</span></label>
                    <div style="display: flex; align-items: center; gap: 10px; margin-block-end: 4px;">
                        <img id="captcha-img" src="{{ route('captcha.image') }}" alt="Captcha" style="block-size: 42px; border-radius: var(--radius-sm); border: 1px solid var(--border-strong); user-select: none;">
                        <button type="button" onclick="refreshCaptcha()" title="Ganti Captcha" class="btn btn-secondary" style="padding-inline: 12px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                                <path d="M21 3v5h-5"/>
                            </svg>
                            <span>Muat Ulang</span>
                        </button>
                    </div>
                    <input type="text" id="captcha" name="captcha" required placeholder="Ketik kode gambar di atas..." autocomplete="off" class="form-control" style="text-transform: uppercase; letter-spacing: 0.12em;">
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="inline-size: 100%; margin-block-start: 4px;">
                    Masuk ke Portal
                </button>
            </form>
        </div>
    </main>
</div>

<script>
    function refreshCaptcha() {
        document.getElementById('captcha-img').src = "{{ route('captcha.image') }}?" + Math.random();
    }
</script>
</body>
</html>
