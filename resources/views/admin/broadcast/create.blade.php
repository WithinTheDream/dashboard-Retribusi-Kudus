@extends('layouts.admin')

@section('title', 'Buat Broadcast Pengumuman - Retribusi Kudus')
@section('page-title', 'Kirim Pengumuman Push Notification (FCM)')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Siarkan Pengumuman Baru</h1>
        <p class="page-subtitle">Pesan dikirim via Google Firebase Cloud Messaging langsung ke smartphone target secara real-time.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.broadcast.index') }}" class="btn btn-secondary">&larr; Kembali ke Riwayat</a>
    </div>
</div>

@if(isset($errors) && $errors->any())
    <div class="ui-alert ui-alert-error">
        <strong>Periksa kembali input Anda:</strong>
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="dash-grid-main">
    <!-- Form Broadcast (Left) -->
    <div class="ui-card" style="margin-block-end: 0;">
        <div class="ui-card-head">
            <h2 class="ui-card-title">Detail Pengumuman &amp; Target Audiens</h2>
        </div>
        <div class="ui-card-body">
            <form action="{{ route('admin.broadcast.store') }}" method="POST" id="broadcastForm" onsubmit="return confirm('Kirimkan notifikasi push massal sekarang ke seluruh target yang dipilih?');">
                @csrf

                <div class="form-group" style="margin-block-end: 20px;">
                    <label class="form-label">Target Audiens Penerima <span class="req">*</span></label>
                    <div class="radio-card-grid">
                        <label class="radio-card" id="label_semua">
                            <input type="radio" name="target_tipe" value="semua_warga" {{ old('target_tipe', 'semua_warga') == 'semua_warga' ? 'checked' : '' }} onchange="toggleTargetFields()">
                            <div>
                                <div class="cell-primary" style="font-size: 13px;">Semua Warga</div>
                                <div class="cell-sub">Seluruh Wajib Retribusi aktif</div>
                            </div>
                        </label>

                        <label class="radio-card" id="label_kecamatan">
                            <input type="radio" name="target_tipe" value="kecamatan" {{ old('target_tipe') == 'kecamatan' ? 'checked' : '' }} onchange="toggleTargetFields()">
                            <div>
                                <div class="cell-primary" style="font-size: 13px;">Per Kecamatan</div>
                                <div class="cell-sub">Spesifik satu kecamatan</div>
                            </div>
                        </label>

                        <label class="radio-card" id="label_desa">
                            <input type="radio" name="target_tipe" value="desa" {{ old('target_tipe') == 'desa' ? 'checked' : '' }} onchange="toggleTargetFields()">
                            <div>
                                <div class="cell-primary" style="font-size: 13px;">Per Desa</div>
                                <div class="cell-sub">Spesifik satu desa/kelurahan</div>
                            </div>
                        </label>

                        <label class="radio-card" id="label_petugas">
                            <input type="radio" name="target_tipe" value="petugas" {{ old('target_tipe') == 'petugas' ? 'checked' : '' }} onchange="toggleTargetFields()">
                            <div>
                                <div class="cell-primary" style="font-size: 13px;">Semua Petugas</div>
                                <div class="cell-sub">Armada pengangkut sampah</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Filter Kecamatan -->
                <div id="field_kecamatan" class="form-group" style="display: none; margin-block-end: 18px;">
                    <label class="form-label">Pilih Kecamatan Target <span class="req">*</span></label>
                    <select name="target_kecamatan" class="form-select">
                        <option value="">-- Pilih Kecamatan di Kudus --</option>
                        @foreach($kecamatans as $kec)
                            <option value="{{ $kec->kecamatan }}" {{ old('target_kecamatan') == $kec->kecamatan ? 'selected' : '' }}>
                                Kecamatan {{ $kec->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Desa -->
                <div id="field_desa" class="form-group" style="display: none; margin-block-end: 18px;">
                    <label class="form-label">Pilih Desa / Kelurahan Target <span class="req">*</span></label>
                    <select name="target_desa" class="form-select">
                        <option value="">-- Pilih Desa / Kelurahan --</option>
                        @foreach($desas as $desa)
                            <option value="{{ $desa->desa }}" {{ old('target_desa') == $desa->desa ? 'selected' : '' }}>
                                Desa {{ $desa->desa }} (Kec. {{ $desa->kecamatan?->kecamatan ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Judul -->
                <div class="form-group" style="margin-block-end: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="judulInput">Judul Pengumuman <span class="req">*</span></label>
                        <span id="charCountTitle" class="form-hint tabular">0/100</span>
                    </div>
                    <input type="text" name="judul" id="judulInput" value="{{ old('judul') }}" maxlength="100" required class="form-control" placeholder="Contoh: Info Jadwal Penjemputan Sampah Libur Nasional" oninput="updatePreview()">
                </div>

                <!-- Isi Pesan -->
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <label class="form-label" for="pesanInput">Isi Pesan / Pengumuman <span class="req">*</span></label>
                        <span id="charCountBody" class="form-hint tabular">0/500</span>
                    </div>
                    <textarea name="pesan" id="pesanInput" rows="4" maxlength="500" required class="form-textarea" placeholder="Tuliskan detail pengumuman yang jelas untuk warga..." oninput="updatePreview()">{{ old('pesan') }}</textarea>
                </div>

                <div class="form-actions">
                    <a href="{{ route('admin.broadcast.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m22 2-7 20-4-9-9-4Z"/>
                            <path d="M22 2 11 13"/>
                        </svg>
                        <span>Siarkan Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Live Smartphone Preview & Audience Stats (Right) -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <div class="ui-card" style="margin-block-end: 0;">
            <div class="ui-card-head">
                <h2 class="ui-card-title">Live Smartphone Preview</h2>
                <span class="badge badge-emerald">Android FCM</span>
            </div>
            <div class="ui-card-body">
                <div style="background: var(--bg-subtle); border: 1px solid var(--border-strong); border-radius: var(--radius-lg); padding: 16px; box-shadow: var(--shadow-sm);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-block-end: 10px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div style="inline-size: 22px; block-size: 22px; background: var(--brand); border-radius: 6px; display: grid; place-items: center; color: #fff; font-size: 10px; font-weight: 800;">
                                RK
                            </div>
                            <span style="font-size: 11.5px; font-weight: 700; color: var(--text-secondary);">Retribusi Sampah Kudus</span>
                        </div>
                        <span style="font-size: 11px; color: var(--text-muted);">Baru saja</span>
                    </div>

                    <div id="previewTitle" style="font-size: 13.5px; font-weight: 800; color: var(--text-primary); margin-block-end: 4px;">
                        Judul Pengumuman
                    </div>
                    <div id="previewBody" style="font-size: 12.5px; color: var(--text-secondary); line-height: 1.45;">
                        Isi pengumuman yang ditulis admin akan tampil di sini saat ponsel warga menerima push notification.
                    </div>
                </div>
                <p class="form-hint" style="text-align: center; margin-block-start: 12px;">
                    Simulasi tampilan notifikasi heads-up di perangkat Android pengguna.
                </p>
            </div>
        </div>

        <div class="ui-card" style="margin-block-end: 0;">
            <div class="ui-card-head">
                <h2 class="ui-card-title">Estimasi Jangkauan</h2>
            </div>
            <div class="ui-card-body">
                <div class="detail-grid" style="grid-template-columns: 1fr;">
                    <div class="detail-item" style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="detail-label">Total Akun Warga</span>
                        <span class="detail-value tabular" style="margin: 0;">{{ number_format($totalWarga, 0, ',', '.') }}</span>
                    </div>
                    <div class="detail-item" style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="detail-label">Total Petugas</span>
                        <span class="detail-value tabular" style="margin: 0;">{{ number_format($totalPetugas, 0, ',', '.') }}</span>
                    </div>
                    <div class="detail-item" style="display: flex; justify-content: space-between; align-items: center; background: var(--brand-soft); border-color: var(--brand-border);">
                        <span class="detail-label" style="color: var(--brand-strong);">Device Siap FCM</span>
                        <span class="detail-value tabular" style="margin: 0; color: var(--brand-strong);">{{ number_format($totalDeviceAktif, 0, ',', '.') }} HP</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleTargetFields() {
        const checked = document.querySelector('input[name="target_tipe"]:checked');
        if (!checked) return;
        const tipe = checked.value;
        document.getElementById('field_kecamatan').style.display = (tipe === 'kecamatan') ? 'flex' : 'none';
        document.getElementById('field_desa').style.display = (tipe === 'desa') ? 'flex' : 'none';
    }

    function updatePreview() {
        const title = document.getElementById('judulInput').value.trim();
        const body = document.getElementById('pesanInput').value.trim();

        document.getElementById('previewTitle').innerText = title || 'Judul Pengumuman';
        document.getElementById('previewBody').innerText = body || 'Isi pengumuman yang ditulis admin akan tampil di sini saat ponsel warga menerima push notification.';

        document.getElementById('charCountTitle').innerText = title.length + '/100';
        document.getElementById('charCountBody').innerText = body.length + '/500';
    }

    document.addEventListener('DOMContentLoaded', function() {
        toggleTargetFields();
        updatePreview();
    });
</script>
@endsection
