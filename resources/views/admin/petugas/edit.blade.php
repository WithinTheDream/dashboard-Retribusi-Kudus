@extends('layouts.admin')

@section('title', 'Edit Petugas Lapangan - Retribusi Sampah Kudus')
@section('page-title', 'Edit Petugas & Penugasan')

@section('content')
@php
    $currentKecamatanId = old('kecamatan_id', $penugasan?->kecamatan_id);
    $currentDesaId = old('desa_id', $penugasan?->desa_id);
    $currentRw = old('rw', $penugasan?->rw);
    $currentTipe = old('tipe_penugasan', $penugasan?->tipe_penugasan ?? 'keduanya');
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Petugas: {{ $petugas->nama_lengkap }}</h1>
        <p class="page-subtitle">Perbarui data akun petugas lapangan atau sesuaikan wilayah penugasannya.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 920px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Petugas</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.petugas.update', $petugas) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-section-title" style="margin-block-start: 0;">1. Informasi Akun Petugas</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap Petugas <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $petugas->nama_lengkap) }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username Login <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username', $petugas->username) }}" required class="form-control">
                    @error('username')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Petugas <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $petugas->email) }}" required class="form-control">
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP / WhatsApp <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $petugas->no_hp) }}" required class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="password">Password Baru (Opsional)</label>
                    <input type="password" id="password" name="password" placeholder="Biarkan kosong jika tidak ingin mengubah password" class="form-control">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-section-title">2. Wilayah Penugasan Penagihan &amp; Pengambilan</div>
            <div class="ui-alert ui-alert-info">
                <strong>Petunjuk:</strong> Perubahan wilayah penugasan akan langsung memperbarui daftar tagihan &amp; rute yang terlihat di aplikasi mobile petugas.
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan Penugasan <span class="req">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id" required class="form-select">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" {{ $currentKecamatanId == $kecamatan->id ? 'selected' : '' }}>
                                {{ $kecamatan->kecamatan }}
                            </option>
                        @endforeach
                    </select>
                    @error('kecamatan_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="desa_id">Desa / Kelurahan Penugasan (Opsional)</label>
                    <select name="desa_id" id="desa_id" class="form-select">
                        <option value="">-- Seluruh Desa di Kecamatan (Default) --</option>
                        @foreach($desas as $desa)
                            <option value="{{ $desa->id }}" {{ $currentDesaId == $desa->id ? 'selected' : '' }}>
                                {{ $desa->desa }}
                            </option>
                        @endforeach
                    </select>
                    <span class="form-hint">Kosongkan jika petugas bertanggung jawab untuk seluruh desa di kecamatan ini.</span>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW Spesifik (Opsional)</label>
                    <input type="text" id="rw" name="rw" value="{{ $currentRw }}" maxlength="3" placeholder="Contoh: 001 (Kosongkan untuk semua RW)" class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tipe_penugasan">Tipe Penugasan <span class="req">*</span></label>
                    <select id="tipe_penugasan" name="tipe_penugasan" class="form-select">
                        <option value="keduanya" {{ $currentTipe === 'keduanya' ? 'selected' : '' }}>Penagihan &amp; Pengambilan Sampah</option>
                        <option value="penagihan" {{ $currentTipe === 'penagihan' ? 'selected' : '' }}>Khusus Penagihan Retribusi</option>
                        <option value="pengambilan" {{ $currentTipe === 'pengambilan' ? 'selected' : '' }}>Khusus Pengambilan Sampah / TPS</option>
                    </select>
                    @error('tipe_penugasan')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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

        desaSelect.innerHTML = '<option value="">Memuat daftar desa...</option>';

        if (!kecamatanId) {
            desaSelect.innerHTML = '<option value="">-- Seluruh Desa di Kecamatan (Default) --</option>';
            return;
        }

        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecamatanId))
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Seluruh Desa di Kecamatan (Default) --</option>';
                data.forEach(desa => {
                    options += `<option value="${desa.id}">${desa.desa}</option>`;
                });
                desaSelect.innerHTML = options;
            })
            .catch(() => {
                desaSelect.innerHTML = '<option value="">-- Seluruh Desa di Kecamatan (Default) --</option>';
            });
    });
</script>
@endpush
