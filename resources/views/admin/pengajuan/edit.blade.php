@extends('layouts.admin')

@section('title', 'Review & Edit Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Review & Edit Pengajuan Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Review Pengajuan {{ $pengajuan->nomor_pengajuan }}</h1>
        <p class="page-subtitle">Periksa kelengkapan data, dokumen identitas (private storage), dan ubah status persetujuan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="margin-block-end: 20px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Review &amp; Edit Pengajuan</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pengajuan.update', $pengajuan) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nomor_pengajuan">Nomor Pengajuan <span class="req">*</span></label>
                    <input type="text" id="nomor_pengajuan" name="nomor_pengajuan" value="{{ old('nomor_pengajuan', $pengajuan->nomor_pengajuan) }}" required class="form-control">
                    @error('nomor_pengajuan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="jenis_retribusi_id">Jenis Retribusi <span class="req">*</span></label>
                    <select id="jenis_retribusi_id" name="jenis_retribusi_id" required class="form-select">
                        <option value="">-- Pilih Jenis Retribusi --</option>
                        @foreach($jenisRetribusis as $jenis)
                            <option value="{{ $jenis->id }}" {{ old('jenis_retribusi_id', $pengajuan->jenis_retribusi_id) == $jenis->id ? 'selected' : '' }}>
                                {{ $jenis->kode }} - {{ $jenis->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_retribusi_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap Pemohon <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $pengajuan->nama_lengkap) }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nik">NIK <span class="req">*</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $pengajuan->nik) }}" maxlength="16" required class="form-control tabular">
                    @error('nik')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_usaha">Nama Usaha (Opsional)</label>
                    <input type="text" id="nama_usaha" name="nama_usaha" value="{{ old('nama_usaha', $pengajuan->nama_usaha) }}" class="form-control">
                    @error('nama_usaha')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $pengajuan->no_hp) }}" required class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan <span class="req">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id" required class="form-select">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" {{ old('kecamatan_id', $pengajuan->kecamatan_id) == $kecamatan->id ? 'selected' : '' }}>
                                {{ $kecamatan->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('kecamatan_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="desa_id">Desa <span class="req">*</span></label>
                    <select name="desa_id" id="desa_id" required class="form-select">
                        <option value="">-- Pilih Desa --</option>
                        @foreach($desas as $desa)
                            <option value="{{ $desa->id }}" {{ old('desa_id', $pengajuan->desa_id) == $desa->id ? 'selected' : '' }}>
                                {{ $desa->desa }}
                            </option>
                        @endforeach
                    </select>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="alamat">Alamat Lengkap <span class="req">*</span></label>
                    <textarea id="alamat" name="alamat" required rows="3" class="form-textarea">{{ old('alamat', $pengajuan->alamat) }}</textarea>
                    @error('alamat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rt">RT (3 digit) <span class="req">*</span></label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $pengajuan->rt) }}" maxlength="3" required class="form-control tabular">
                    @error('rt')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW (3 digit) <span class="req">*</span></label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $pengajuan->rw) }}" maxlength="3" required class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="koordinat">Titik Koordinat (Latitude, Longitude) <span class="req">*</span></label>
                    @php
                        $currentCoord = ($pengajuan->latitude !== null && $pengajuan->longitude !== null)
                            ? $pengajuan->latitude . ', ' . $pengajuan->longitude
                            : '';
                    @endphp
                    <input type="text" id="koordinat" name="koordinat" value="{{ old('koordinat', $currentCoord) }}" required placeholder="Contoh: -6.804825, 110.840660" class="form-control tabular">
                    @error('latitude')<span class="form-error">{{ $message }}</span>@enderror
                    @error('longitude')<span class="form-error">{{ $message }}</span>@enderror
                    @error('koordinat')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            {{-- Preview Dokumen Identitas (Private Storage — Terlindungi Auth & Permission) --}}
            <div style="margin-block: 20px; padding: 16px; background: var(--bg-subtle); border: 1px solid var(--border-subtle); border-radius: var(--radius-md);">
                <div class="form-section-title" style="margin-block-start: 0;">Dokumen Persyaratan (Private Storage)</div>
                @if($pengajuan->dokumen->isEmpty())
                    <p style="font-size: 13px; color: var(--text-muted);">Tidak ada dokumen yang diunggah.</p>
                @else
                    <div style="display: flex; flex-wrap: wrap; gap: 16px;">
                        @foreach($pengajuan->dokumen as $doc)
                            <div style="border: 1px solid var(--border-strong); border-radius: var(--radius-md); padding: 12px; background: var(--bg-surface); inline-size: 240px;">
                                <div style="font-size: 12px; font-weight: 700; color: var(--text-primary); margin-block-end: 8px;">
                                    {{ $doc->jenis_dokumen }}
                                </div>
                                <a href="{{ route('admin.pengajuan.dokumen', $doc) }}" target="_blank" rel="noopener">
                                    <img src="{{ route('admin.pengajuan.dokumen', $doc) }}" alt="Dokumen {{ $doc->jenis_dokumen }}" style="inline-size: 100%; max-block-size: 150px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);" onerror="this.style.display='none'">
                                    <div style="margin-block-start: 8px; font-size: 12.5px; color: var(--brand); font-weight: 600;">
                                        Buka Dokumen ({{ $doc->jenis_dokumen }}) &rarr;
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="status_pengajuan">Status Pengajuan <span class="req">*</span></label>
                    <select id="status_pengajuan" name="status_pengajuan" required class="form-select">
                        @foreach(['menunggu', 'perbaikan', 'survey', 'ditolak', 'disetujui'] as $status)
                            <option value="{{ $status }}" {{ old('status_pengajuan', $pengajuan->status_pengajuan) == $status ? 'selected' : '' }}>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status_pengajuan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="catatan_admin">Catatan Admin</label>
                    <textarea id="catatan_admin" name="catatan_admin" rows="3" class="form-textarea">{{ old('catatan_admin', $pengajuan->catatan_admin) }}</textarea>
                    @error('catatan_admin')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Histori Pengajuan --}}
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Riwayat Status Pengajuan</h2>
    </div>
    @if($pengajuan->histori->isEmpty())
        <div class="empty-state">Belum ada riwayat perubahan status.</div>
    @else
        <div class="table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Diproses Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengajuan->histori as $h)
                        <tr>
                            <td class="tabular" style="white-space: nowrap; color: var(--text-muted);">
                                {{ $h->created_at ? $h->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-' }}
                            </td>
                            <td><span class="badge badge-blue">{{ ucfirst($h->status) }}</span></td>
                            <td style="color: var(--text-secondary);">{{ $h->catatan ?? '-' }}</td>
                            <td class="cell-primary">{{ $h->user?->nama_lengkap ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const initialDesaId = @json(old('desa_id', $pengajuan->desa_id));
    document.getElementById('kecamatan_id').addEventListener('change', function() {
        const kecamatanId = this.value;
        const desaSelect = document.getElementById('desa_id');

        desaSelect.innerHTML = '<option value="">Memuat desa...</option>';

        if (!kecamatanId) {
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
            return;
        }

        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecamatanId))
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Desa --</option>';
                data.forEach(desa => {
                    const selected = String(desa.id) === String(initialDesaId ?? '') ? 'selected' : '';
                    options += `<option value="${desa.id}" ${selected}>${desa.desa}</option>`;
                });
                desaSelect.innerHTML = options;
            })
            .catch(() => {
                desaSelect.innerHTML = '<option value="">Gagal memuat desa</option>';
            });
    });
</script>
@endpush
