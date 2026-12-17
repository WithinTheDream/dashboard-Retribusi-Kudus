@extends('layouts.admin')

@section('title', 'Edit TPS - Retribusi Sampah Kudus')
@section('page-title', 'Edit Master TPS')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit TPS: {{ $tps->nama_tps }}</h1>
        <p class="page-subtitle">Perbarui data lokasi, koordinat, jadwal pengangkutan, atau status aktif TPS.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.tps.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 880px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit TPS</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.tps.update', $tps) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="kode_tps">Kode TPS <span class="req">*</span></label>
                    <input type="text" id="kode_tps" name="kode_tps" value="{{ old('kode_tps', $tps->kode_tps) }}" required class="form-control">
                    @error('kode_tps')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama_tps">Nama TPS <span class="req">*</span></label>
                    <input type="text" id="nama_tps" name="nama_tps" value="{{ old('nama_tps', $tps->nama_tps) }}" required class="form-control">
                    @error('nama_tps')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="kecamatan_id">Kecamatan <span class="req">*</span></label>
                    <select name="kecamatan_id" id="kecamatan_id" required class="form-select">
                        @foreach($kecamatans as $k)
                            <option value="{{ $k->id }}" {{ old('kecamatan_id', $tps->kecamatan_id) == $k->id ? 'selected' : '' }}>{{ $k->kecamatan }}</option>
                        @endforeach
                    </select>
                    @error('kecamatan_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="desa_id">Desa <span class="req">*</span></label>
                    <select name="desa_id" id="desa_id" required class="form-select">
                        @foreach($desas as $d)
                            <option value="{{ $d->id }}" {{ old('desa_id', $tps->desa_id) == $d->id ? 'selected' : '' }}>{{ $d->desa }}</option>
                        @endforeach
                    </select>
                    @error('desa_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="alamat">Alamat Lengkap <span class="req">*</span></label>
                    <textarea id="alamat" name="alamat" rows="2" required class="form-textarea">{{ old('alamat', $tps->alamat) }}</textarea>
                    @error('alamat')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="latitude">Latitude <span class="req">*</span></label>
                    <input type="number" step="0.0000001" id="latitude" name="latitude" value="{{ old('latitude', $tps->latitude) }}" required class="form-control tabular">
                    @error('latitude')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="longitude">Longitude <span class="req">*</span></label>
                    <input type="number" step="0.0000001" id="longitude" name="longitude" value="{{ old('longitude', $tps->longitude) }}" required class="form-control tabular">
                    @error('longitude')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-grid cols-3" style="margin-block-start: 16px;">
                <div class="form-group">
                    <label class="form-label" for="kapasitas">Kapasitas</label>
                    <input type="text" id="kapasitas" name="kapasitas" value="{{ old('kapasitas', $tps->kapasitas) }}" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="jadwal_hari">Jadwal Hari <span class="req">*</span></label>
                    <input type="text" id="jadwal_hari" name="jadwal_hari" value="{{ old('jadwal_hari', $tps->jadwal_hari) }}" required class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="interval_hari">Interval (Hari) <span class="req">*</span></label>
                    <input type="number" id="interval_hari" name="interval_hari" min="1" max="30" value="{{ old('interval_hari', $tps->interval_hari) }}" required class="form-control tabular">
                </div>

                <div class="form-group col-span-full">
                    <input type="hidden" name="status_aktif" value="0">
                    <label class="check-row" style="padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); background: var(--bg-subtle);">
                        <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', $tps->status_aktif) ? 'checked' : '' }}>
                        <span style="font-weight: 600; color: var(--text-primary);">TPS Aktif</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.tps.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update TPS</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const initialTpsDesaId = @json(old('desa_id', $tps->desa_id));
    document.getElementById('kecamatan_id').addEventListener('change', function() {
        const kecId = this.value;
        const desaSelect = document.getElementById('desa_id');
        if (!kecId) {
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
            return;
        }
        desaSelect.innerHTML = '<option value="">Memuat desa...</option>';
        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecId))
            .then(r => r.json())
            .then(data => {
                let html = '<option value="">-- Pilih Desa --</option>';
                data.forEach(d => {
                    const sel = String(d.id) === String(initialTpsDesaId ?? '') ? 'selected' : '';
                    html += `<option value="${d.id}" ${sel}>${d.desa}</option>`;
                });
                desaSelect.innerHTML = html;
            });
    });
</script>
@endpush
