@extends('layouts.admin')

@section('title', 'Edit Tarif - Retribusi Sampah Kudus')
@section('page-title', 'Edit Tarif Retribusi')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <h3 style="font-size: 18px; font-weight: bold; color: #1f2937; margin-bottom: 20px;">Form Edit Data Tarif</h3>

    <form action="{{ route('admin.tarif.update', $tarif) }}" method="POST">
        @csrf
        @method('PUT')

        <div style="margin-bottom:15px;">
            <label style="font-weight: bold; margin-bottom: 5px; display: block;">Jenis Retribusi</label>
            <select name="jenis_retribusi_id" required style="display:block; width:100%; padding:10px; border: 1px solid #d1d5db; border-radius: 6px; background: white;">
                <option value="">-- Pilih Jenis Retribusi --</option>
                @foreach($jenisRetribusis as $jenis)
                    <option value="{{ $jenis->id }}" {{ old('jenis_retribusi_id', $tarif->jenis_retribusi_id) == $jenis->id ? 'selected' : '' }}>
                        {{ $jenis->kode }} - {{ $jenis->nama }}
                    </option>
                @endforeach
            </select>
            @error('jenis_retribusi_id')<small style="color:red;">{{ $message }}</small>@enderror
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nominal Tarif (Rp)</label>
                <input type="number" name="nominal" value="{{ old('nominal', $tarif->nominal) }}" min="0" required style="display:block; width:100%; padding:10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nominal')<small style="color:red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Satuan</label>
                <input type="text" name="satuan" value="{{ old('satuan', $tarif->satuan) }}" required style="display:block; width:100%; padding:10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('satuan')<small style="color:red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Periode (Tahun)</label>
                <input type="number" name="periode" value="{{ old('periode', $tarif->periode) }}" min="2020" max="2100" required style="display:block; width:100%; padding:10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('periode')<small style="color:red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="hidden" name="is_aktif" value="0">
                <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $tarif->is_aktif) ? 'checked' : '' }}>
                <span style="font-weight: bold;">Tarif Aktif (digunakan saat generate tagihan)</span>
            </label>
        </div>

        <button type="submit" style="background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer;">
            Update
        </button>

        <a href="{{ route('admin.tarif.index') }}" style="margin-left: 10px; color: #4b5563; text-decoration: none;">
            Batal
        </a>
    </form>
</div>
@endsection
