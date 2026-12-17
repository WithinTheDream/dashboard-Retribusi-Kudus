@extends('layouts.admin')

@section('title', 'Buat Broadcast FCM - Retribusi Kudus')
@section('page-title', 'Kirim Broadcast Notifikasi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Buat Broadcast Notifikasi Massal</h1>
        <p class="page-subtitle">Gunakan pratinjau penerima untuk memeriksa jumlah perangkat aktif sebelum mengirim pengumuman.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.broadcast.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="stat-strip">
    <div class="stat-tile">
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Akun Warga</div>
            <div class="stat-tile-val tabular">{{ number_format($totalWarga, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="stat-tile">
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Akun Petugas</div>
            <div class="stat-tile-val tabular">{{ number_format($totalPetugas, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="stat-tile">
        <div class="stat-tile-body">
            <div class="stat-tile-label">Pengguna Berperangkat FCM Aktif</div>
            <div class="stat-tile-val tabular" style="color: var(--brand-strong);">{{ number_format($totalDeviceAktif, 0, ',', '.') }}</div>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="ui-alert ui-alert-error">
        <strong>Terdapat kesalahan input:</strong>
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Broadcast Pengumuman</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.broadcast.store') }}" method="POST" id="broadcastForm">
            @csrf

            <div class="form-grid">
                <div class="form-group col-span-full">
                    <label class="form-label" for="judul">Judul Notifikasi <span class="req">*</span></label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul') }}" maxlength="150" required placeholder="Contoh: Pengingat Pembayaran Retribusi Bulan Ini" class="form-control">
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="pesan">Isi Pesan <span class="req">*</span></label>
                    <textarea id="pesan" name="pesan" rows="4" maxlength="500" required placeholder="Tuliskan informasi resmi untuk warga atau petugas..." class="form-textarea">{{ old('pesan') }}</textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="target_tipe">Segmen Penerima <span class="req">*</span></label>
                    <select id="target_tipe" name="target_tipe" required class="form-select">
                        <option value="semua_warga" {{ old('target_tipe') === 'semua_warga' ? 'selected' : '' }}>Semua Warga</option>
                        <option value="belum_bayar_bulan_ini" {{ old('target_tipe') === 'belum_bayar_bulan_ini' ? 'selected' : '' }}>Warga Belum Bayar Bulan Ini</option>
                        <option value="kecamatan" {{ old('target_tipe') === 'kecamatan' ? 'selected' : '' }}>Warga Berdasarkan Kecamatan</option>
                        <option value="desa" {{ old('target_tipe') === 'desa' ? 'selected' : '' }}>Warga Berdasarkan Desa</option>
                        <option value="petugas" {{ old('target_tipe') === 'petugas' ? 'selected' : '' }}>Semua Petugas Lapangan</option>
                    </select>
                </div>

                <div class="form-group" id="wrap_kecamatan" style="display: none;">
                    <label class="form-label" for="target_kecamatan">Pilih Kecamatan</label>
                    <select id="target_kecamatan" name="target_kecamatan" class="form-select">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach($kecamatans as $k)
                            <option value="{{ $k->id }}" {{ old('target_kecamatan') == $k->id ? 'selected' : '' }}>{{ $k->kecamatan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" id="wrap_desa" style="display: none;">
                    <label class="form-label" for="target_desa">Pilih Desa / Kelurahan</label>
                    <select id="target_desa" name="target_desa" class="form-select">
                        <option value="">-- Pilih Desa --</option>
                        @foreach($desas as $d)
                            <option value="{{ $d->id }}" {{ old('target_desa') == $d->id ? 'selected' : '' }}>{{ $d->desa }} ({{ $d->kecamatan?->kecamatan }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Live Audience Preview Box -->
            <div class="ui-alert ui-alert-info" id="previewBox" style="margin-top: 18px;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
                    <div>
                        <strong>Pratinjau Target Penerima:</strong>
                        <div id="previewText" style="margin-top: 4px;">Klik tombol <em>Cek Estimasi Penerima</em> untuk menghitung perangkat aktif &amp; preferensi notifikasi.</div>
                    </div>
                    <button type="button" id="btnPreview" class="btn btn-sm btn-secondary">Cek Estimasi Penerima</button>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.broadcast.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Kirim Broadcast Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tipeEl = document.getElementById('target_tipe');
    const wrapKec = document.getElementById('wrap_kecamatan');
    const wrapDesa = document.getElementById('wrap_desa');
    const kecEl = document.getElementById('target_kecamatan');
    const desaEl = document.getElementById('target_desa');
    const btnPreview = document.getElementById('btnPreview');
    const previewText = document.getElementById('previewText');

    function syncVisibility() {
        wrapKec.style.display = tipeEl.value === 'kecamatan' ? 'flex' : 'none';
        wrapDesa.style.display = tipeEl.value === 'desa' ? 'flex' : 'none';
    }

    async function fetchPreview() {
        previewText.textContent = 'Menghitung estimasi target penerima...';
        const params = new URLSearchParams({ target_tipe: tipeEl.value });
        if (tipeEl.value === 'kecamatan' && kecEl.value) params.set('target_kecamatan', kecEl.value);
        if (tipeEl.value === 'desa' && desaEl.value) params.set('target_desa', desaEl.value);

        try {
            const res = await fetch(`{{ route('admin.broadcast.preview') }}?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (res.ok && json.success) {
                const d = json.data;
                previewText.innerHTML = `Total pengguna target: <strong>${d.total_users}</strong> &bull; Memenuhi syarat &amp; punya perangkat aktif: <strong>${d.eligible_users}</strong> (${d.total_devices} token perangkat) &bull; Nonaktif preferensi: <strong>${d.blocked_by_preference}</strong> &bull; Belum ada token FCM: <strong>${d.without_device_token}</strong>.`;
            } else {
                previewText.textContent = json.message || 'Gagal memuat pratinjau penerima.';
            }
        } catch (_) {
            previewText.textContent = 'Terjadi kesalahan saat menghitung pratinjau penerima.';
        }
    }

    tipeEl.addEventListener('change', function () {
        syncVisibility();
        fetchPreview();
    });
    kecEl.addEventListener('change', fetchPreview);
    desaEl.addEventListener('change', fetchPreview);
    btnPreview.addEventListener('click', fetchPreview);

    syncVisibility();
    fetchPreview();
});
</script>
@endpush
