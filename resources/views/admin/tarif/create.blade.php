@extends('layouts.admin')

@section('title', 'Tambah Tarif - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Tarif Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Tarif Retribusi</h1>
        <p class="page-subtitle">Tetapkan nominal tarif baru beserta satuan hitung dan tahun periode berlaku.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.tarif.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 720px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Tarif</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.tarif.store') }}" method="POST">
            @csrf

            <div class="form-grid cols-3">
                <div class="form-group col-span-full">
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
                    <label class="form-label" for="nominal">Nominal Tarif (Rp) <span class="req">*</span></label>
                    <input type="number" id="nominal" name="nominal" value="{{ old('nominal') }}" min="0" required placeholder="Contoh: 15000" class="form-control tabular">
                    @error('nominal')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="satuan">Satuan <span class="req">*</span></label>
                    <input type="text" id="satuan" name="satuan" value="{{ old('satuan', 'bulan') }}" required placeholder="Contoh: bulan, m3, gerobak" class="form-control">
                    @error('satuan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="periode">Periode (Tahun) <span class="req">*</span></label>
                    <input type="number" id="periode" name="periode" value="{{ old('periode', date('Y')) }}" min="2020" max="2100" required class="form-control tabular">
                    @error('periode')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <input type="hidden" name="is_aktif" value="0">
                    <label class="check-row" style="padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); background: var(--bg-subtle);">
                        <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', 1) ? 'checked' : '' }}>
                        <span style="font-weight: 600; color: var(--text-primary);">Tarif Aktif (digunakan saat generate tagihan)</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.tarif.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Tarif</button>
            </div>
        </form>
    </div>
</div>
@endsection
