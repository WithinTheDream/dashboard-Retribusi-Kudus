@extends('layouts.admin')

@section('title', 'Tambah Petugas Lapangan - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Petugas & Penugasan')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Petugas &amp; Penugasan Wilayah</h1>
        <p class="page-subtitle">Daftarkan akun login petugas baru dan hubungkan dengan wilayah tugas (Kecamatan, Desa, RW).</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 920px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Petugas</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.petugas.store') }}" method="POST">
            @csrf

            <div class="form-section-title" style="margin-block-start: 0;">1. Informasi Akun Petugas</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap Petugas <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required placeholder="Contoh: Budi Santoso" class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username Login <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required placeholder="Contoh: petugas_bae" class="form-control">
                    @error('username')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Petugas <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="Contoh: petugas.bae@retribusikudus.test" class="form-control">
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP / WhatsApp <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" required placeholder="Contoh: 081234567890" class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="password">Password Login <span class="req">*</span></label>
                    <input type="password" id="password" name="password" required placeholder="Minimal 6 karakter" class="form-control">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-section-title">2. Wilayah Penugasan Penagihan &amp; Pengambilan</div>
            <div class="ui-alert ui-alert-info">
                <strong>Petunjuk:</strong> Petugas akan otomatis melihat dan memproses tagihan serta rute pengambilan warga yang terdaftar di Kecamatan dan Desa yang dipilih di bawah ini pada aplikasi mobile.
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan Penugasan <span class="req">*</span></label>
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
                    <label class="form-label" for="desa_id">Desa / Kelurahan Penugasan (Opsional)</label>
                    <select name="desa_id" id="desa_id" class="form-select">
                        <option value="">-- Seluruh Desa di Kecamatan (Default) --</option>
                    </select>
                    <span class="form-hint">Kosongkan jika petugas bertanggung jawab untuk seluruh desa di kecamatan ini.</span>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW Spesifik (Opsional)</label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw') }}" maxlength="3" placeholder="Contoh: 001 (Kosongkan untuk semua RW)" class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tipe_penugasan">Tipe Penugasan <span class="req">*</span></label>
                    <select id="tipe_penugasan" name="tipe_penugasan" class="form-select">
                        <option value="keduanya" {{ old('tipe_penugasan', 'keduanya') === 'keduanya' ? 'selected' : '' }}>Penagihan &amp; Pengambilan Sampah</option>
                        <option value="penagihan" {{ old('tipe_penugasan') === 'penagihan' ? 'selected' : '' }}>Khusus Penagihan Retribusi</option>
                        <option value="pengambilan" {{ old('tipe_penugasan') === 'pengambilan' ? 'selected' : '' }}>Khusus Pengambilan Sampah / TPS</option>
                    </select>
                    @error('tipe_penugasan')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.petugas.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan &amp; Tugaskan Petugas</button>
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
