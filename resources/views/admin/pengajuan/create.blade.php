@extends('layouts.admin')

@section('title', 'Tambah Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Pengajuan Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Pengajuan Retribusi</h1>
        <p class="page-subtitle">Input permohonan pendaftaran wajib retribusi baru secara manual dari panel admin.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 960px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Pengajuan</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pengajuan.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="form-section-title col-span-full">Data Permohonan &amp; Pemohon</div>

                <div class="form-group">
                    <label class="form-label" for="nomor_pengajuan">Nomor Pengajuan <span class="req">*</span></label>
                    <input type="text" id="nomor_pengajuan" name="nomor_pengajuan" value="{{ old('nomor_pengajuan') }}" required placeholder="Contoh: REG-2026-001" class="form-control">
                    @error('nomor_pengajuan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="jenis_retribusi_id">Jenis Retribusi <span class="req">*</span></label>
                    <select id="jenis_retribusi_id" name="jenis_retribusi_id" required class="form-select">
                        <option value="">-- Pilih Jenis Retribusi --</option>
                        @foreach($jenisRetribusis as $jenis)
                            <option value="{{ $jenis->id }}" {{ old('jenis_retribusi_id') == $jenis->id ? 'selected' : '' }}>
                                {{ $jenis->kode }} - {{ $jenis->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_retribusi_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap Pemohon <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nik">NIK <span class="req">*</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="16" required placeholder="16 digit NIK" class="form-control tabular">
                    @error('nik')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_usaha">Nama Usaha (Opsional)</label>
                    <input type="text" id="nama_usaha" name="nama_usaha" value="{{ old('nama_usaha') }}" class="form-control">
                    @error('nama_usaha')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" required placeholder="Contoh: 08123456789" class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-section-title col-span-full">Wilayah &amp; Lokasi Objek</div>

                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan <span class="req">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id" required class="form-select">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" {{ old('kecamatan_id') == $kecamatan->id ? 'selected' : '' }}>
                                {{ $kecamatan->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('kecamatan_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="desa_id">Desa <span class="req">*</span></label>
                    <select name="desa_id" id="desa_id" required class="form-select">
                        <option value="">-- Pilih Kecamatan Terlebih Dahulu --</option>
                    </select>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="alamat">Alamat Lengkap <span class="req">*</span></label>
                    <textarea id="alamat" name="alamat" required rows="3" class="form-textarea">{{ old('alamat') }}</textarea>
                    @error('alamat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rt">RT <span class="req">*</span></label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt') }}" maxlength="3" required placeholder="Contoh: 001" class="form-control tabular">
                    @error('rt')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW <span class="req">*</span></label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw') }}" maxlength="3" required placeholder="Contoh: 005" class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="koordinat">Titik Koordinat Google Maps (Latitude, Longitude) <span class="req">*</span></label>
                    <input type="text" id="koordinat" name="koordinat" value="{{ old('koordinat', (old('lat') && old('lokasi_long')) ? old('lat').', '.old('lokasi_long') : '') }}" required placeholder="Contoh: -6.804825, 110.840660" class="form-control tabular">
                    <span class="form-hint">Salin &amp; tempel titik koordinat dari Google Maps (format: lat, long).</span>
                    @error('lat')<span class="form-error">{{ $message }}</span>@enderror
                    @error('lokasi_long')<span class="form-error">{{ $message }}</span>@enderror
                    @error('koordinat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="status_pengajuan">Status Pengajuan <span class="req">*</span></label>
                    <select id="status_pengajuan" name="status_pengajuan" required class="form-select">
                        @foreach(['menunggu', 'perbaikan', 'survey', 'ditolak', 'disetujui'] as $status)
                            <option value="{{ $status }}" {{ old('status_pengajuan', 'menunggu') == $status ? 'selected' : '' }}>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status_pengajuan')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pengajuan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('kecamatan_id').addEventListener('change', function() {
        const kecamatanId = this.value;
        const desaSelect = document.getElementById('desa_id');

        desaSelect.innerHTML = '<option value="">Memuat desa...</option>';

        if (!kecamatanId) {
            desaSelect.innerHTML = '<option value="">-- Pilih Kecamatan Terlebih Dahulu --</option>';
            return;
        }

        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecamatanId))
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Desa --</option>';
                data.forEach(desa => {
                    options += `<option value="${desa.id}">${desa.desa}</option>`;
                });
                desaSelect.innerHTML = options;
            })
            .catch(() => {
                desaSelect.innerHTML = '<option value="">Gagal memuat desa</option>';
            });
    });
</script>
@endpush
