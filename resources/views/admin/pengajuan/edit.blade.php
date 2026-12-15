@extends('layouts.admin')

@section('title', 'Edit Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Edit & Verifikasi Pengajuan')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit / Verifikasi Pengajuan</h1>
        <p class="page-subtitle">Nomor Pengajuan: <strong class="tabular">{{ $pengajuan->nomor_pengajuan }}</strong> &bull; {{ $pengajuan->nama_lengkap }}</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengajuan.show', $pengajuan) }}" class="btn btn-soft-blue">Lihat Detail</a>
        <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 960px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit &amp; Status Verifikasi</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pengajuan.update', $pengajuan) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-section-title col-span-full">Data Permohonan &amp; Pemohon</div>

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

                <div class="form-section-title col-span-full">Wilayah &amp; Lokasi Objek</div>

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
                    <label class="form-label" for="rt">RT <span class="req">*</span></label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $pengajuan->rt) }}" maxlength="3" required class="form-control tabular">
                    @error('rt')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW <span class="req">*</span></label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $pengajuan->rw) }}" maxlength="3" required class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="koordinat">Titik Koordinat Google Maps (Latitude, Longitude) <span class="req">*</span></label>
                    @php
                        $currentCoord = ($pengajuan->lat && $pengajuan->lokasi_long) ? $pengajuan->lat . ', ' . $pengajuan->lokasi_long : '';
                    @endphp
                    <input type="text" id="koordinat" name="koordinat" value="{{ old('koordinat', $currentCoord) }}" required placeholder="Contoh: -6.804825, 110.840660" class="form-control tabular">
                    <span class="form-hint">Salin &amp; tempel titik koordinat dari Google Maps (format: lat, long).</span>
                    @error('lat')<span class="form-error">{{ $message }}</span>@enderror
                    @error('lokasi_long')<span class="form-error">{{ $message }}</span>@enderror
                    @error('koordinat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-section-title col-span-full">Keputusan Verifikasi</div>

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
                    <label class="form-label" for="catatan_admin">Catatan Admin / Verifikator</label>
                    <textarea id="catatan_admin" name="catatan_admin" rows="3" class="form-textarea" placeholder="Tambahkan catatan perbaikan atau alasan persetujuan/penolakan...">{{ old('catatan_admin', $pengajuan->catatan_admin) }}</textarea>
                    @error('catatan_admin')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan &amp; Update Status</button>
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
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
            return;
        }

        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecamatanId))
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Desa --</option>';
                data.forEach(desa => {
                    const selected = desa.id == {{ old('desa_id', $pengajuan->desa_id) }} ? 'selected' : '';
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
