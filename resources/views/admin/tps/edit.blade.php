@extends('layouts.admin')

@section('title', 'Edit TPS - Retribusi Sampah Kudus')
@section('page-title', 'Edit Master TPS')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 900px;">
    <h3 style="font-size: 18px; font-weight: bold; color: #1f2937; margin-bottom: 20px;">Edit TPS: {{ $tps->nama_tps }}</h3>

    <form action="{{ route('admin.tps.update', $tps) }}" method="POST">
        @csrf
        @method('PUT')
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Kode TPS *</label>
                <input type="text" name="kode_tps" value="{{ old('kode_tps', $tps->kode_tps) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('kode_tps')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nama TPS *</label>
                <input type="text" name="nama_tps" value="{{ old('nama_tps', $tps->nama_tps) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nama_tps')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Kecamatan *</label>
                <select name="kecamatan_id" id="kecamatan_id" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    @foreach($kecamatans as $k)
                        <option value="{{ $k->id }}" {{ old('kecamatan_id', $tps->kecamatan_id) == $k->id ? 'selected' : '' }}>{{ $k->kecamatan }}</option>
                    @endforeach
                </select>
                @error('kecamatan_id')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Desa *</label>
                <select name="desa_id" id="desa_id" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    @foreach($desas as $d)
                        <option value="{{ $d->id }}" {{ old('desa_id', $tps->desa_id) == $d->id ? 'selected' : '' }}>{{ $d->desa }}</option>
                    @endforeach
                </select>
                @error('desa_id')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="font-weight: bold; margin-bottom: 5px; display: block;">Alamat Lengkap *</label>
            <textarea name="alamat" rows="2" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">{{ old('alamat', $tps->alamat) }}</textarea>
            @error('alamat')<small style="color: red;">{{ $message }}</small>@enderror
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Latitude *</label>
                <input type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $tps->latitude) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            </div>
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Longitude *</label>
                <input type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $tps->longitude) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Kapasitas</label>
                <input type="text" name="kapasitas" value="{{ old('kapasitas', $tps->kapasitas) }}" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            </div>
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Jadwal Hari *</label>
                <input type="text" name="jadwal_hari" value="{{ old('jadwal_hari', $tps->jadwal_hari) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            </div>
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Interval (Hari) *</label>
                <input type="number" name="interval_hari" min="1" max="30" value="{{ old('interval_hari', $tps->interval_hari) }}" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="hidden" name="status_aktif" value="0">
                <input type="checkbox" name="status_aktif" value="1" {{ old('status_aktif', $tps->status_aktif) ? 'checked' : '' }}>
                <span style="font-weight: bold;">TPS Aktif</span>
            </label>
        </div>

        <button type="submit" style="background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer;">Update</button>
        <a href="{{ route('admin.tps.index') }}" style="margin-left: 10px; color: #4b5563; text-decoration: none;">Batal</a>
    </form>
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
