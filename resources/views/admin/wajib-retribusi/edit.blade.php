@extends('layouts.admin')

@section('title', 'Edit Wajib Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Edit Wajib Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Wajib Retribusi: {{ $wajibRetribusi->nama_lengkap }}</h1>
        <p class="page-subtitle">Perbarui informasi identitas, klasifikasi retribusi, alamat, atau titik koordinat.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.wajib-retribusi.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 960px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Wajib Retribusi</h2>
        <span class="badge badge-slate tabular">{{ $wajibRetribusi->kode }}</span>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.wajib-retribusi.update', $wajibRetribusi) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-section-title col-span-full">Identitas &amp; Klasifikasi</div>

                <div class="form-group">
                    <label class="form-label" for="kode">Kode Wajib Retribusi <span class="req">*</span></label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $wajibRetribusi->kode) }}" required class="form-control">
                    @error('kode')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="jenis_retribusi_id">Jenis Retribusi <span class="req">*</span></label>
                    <select id="jenis_retribusi_id" name="jenis_retribusi_id" required class="form-select">
                        <option value="">-- Pilih Jenis Retribusi --</option>
                        @foreach($jenisRetribusis as $jenis)
                            <option value="{{ $jenis->id }}" {{ old('jenis_retribusi_id', $wajibRetribusi->jenis_retribusi_id) == $jenis->id ? 'selected' : '' }}>
                                {{ $jenis->kode }} - {{ $jenis->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_retribusi_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $wajibRetribusi->nama_lengkap) }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nik">NIK <span class="req">*</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $wajibRetribusi->nik) }}" maxlength="16" required class="form-control tabular">
                    @error('nik')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_usaha">Nama Usaha (Opsional)</label>
                    <input type="text" id="nama_usaha" name="nama_usaha" value="{{ old('nama_usaha', $wajibRetribusi->nama_usaha) }}" placeholder="Isi jika objek berupa toko/tempat usaha" class="form-control">
                    @error('nama_usaha')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $wajibRetribusi->no_hp) }}" required class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="npwp">NPWP (Opsional)</label>
                    <input type="text" id="npwp" name="npwp" value="{{ old('npwp', $wajibRetribusi->npwp) }}" placeholder="Nomor Pokok Wajib Pajak" class="form-control tabular">
                    @error('npwp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nib">NIB (Opsional)</label>
                    <input type="text" id="nib" name="nib" value="{{ old('nib', $wajibRetribusi->nib) }}" placeholder="Nomor Induk Berusaha" class="form-control tabular">
                    @error('nib')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-section-title col-span-full">Alamat &amp; Koordinat Lokasi</div>

                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan <span class="req">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id" required class="form-select">
                        <option value="">-- Pilih Kecamatan --</option>
                        @foreach($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" {{ old('kecamatan_id', $wajibRetribusi->kecamatan_id) == $kecamatan->id ? 'selected' : '' }}>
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
                            <option value="{{ $desa->id }}" {{ old('desa_id', $wajibRetribusi->desa_id) == $desa->id ? 'selected' : '' }}>
                                {{ $desa->desa }}
                            </option>
                        @endforeach
                    </select>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="alamat">Alamat Lengkap <span class="req">*</span></label>
                    <textarea id="alamat" name="alamat" required rows="3" class="form-textarea">{{ old('alamat', $wajibRetribusi->alamat) }}</textarea>
                    @error('alamat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rt">RT <span class="req">*</span></label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $wajibRetribusi->rt) }}" maxlength="3" required class="form-control tabular">
                    @error('rt')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="rw">RW <span class="req">*</span></label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $wajibRetribusi->rw) }}" maxlength="3" required class="form-control tabular">
                    @error('rw')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="koordinat">Titik Koordinat Google Maps (Latitude, Longitude) <span class="req">*</span></label>
                    @php
                        $currentCoord = ($wajibRetribusi->latitude && $wajibRetribusi->longitude) ? $wajibRetribusi->latitude . ', ' . $wajibRetribusi->longitude : '';
                    @endphp
                    <input type="text" id="koordinat" name="koordinat" value="{{ old('koordinat', $currentCoord) }}" required placeholder="Contoh: -6.804825, 110.840660" class="form-control tabular">
                    <span class="form-hint">Salin &amp; tempel titik koordinat dari Google Maps (format: lat, long).</span>
                    @error('latitude')<span class="form-error">{{ $message }}</span>@enderror
                    @error('longitude')<span class="form-error">{{ $message }}</span>@enderror
                    @error('koordinat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="check-row" style="padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); background: var(--bg-subtle);">
                        <input type="hidden" name="status_aktif" value="0">
                        <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', $wajibRetribusi->status_aktif) ? 'checked' : '' }}>
                        <span style="font-weight: 600; color: var(--text-primary);">Status Wajib Retribusi Aktif</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.wajib-retribusi.index') }}" class="btn btn-secondary">Batal</a>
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
                    const selected = desa.id == {{ old('desa_id', $wajibRetribusi->desa_id) }} ? 'selected' : '';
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
