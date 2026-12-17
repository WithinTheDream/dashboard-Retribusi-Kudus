@extends('layouts.admin')

@section('title', 'Tambah Pembayaran - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Pembayaran Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Pembayaran Retribusi</h1>
        <p class="page-subtitle">Catat pembayaran tagihan retribusi secara manual melalui portal admin.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 780px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Pembayaran</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pembayaran.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nomor_pembayaran">Nomor Pembayaran <span class="req">*</span></label>
                    <input type="text" id="nomor_pembayaran" name="nomor_pembayaran" value="{{ old('nomor_pembayaran') }}" required placeholder="Contoh: BYR-2026-08-001" class="form-control">
                    @error('nomor_pembayaran')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nominal_bayar">Nominal Bayar (Rp) <span class="req">*</span></label>
                    <input type="number" id="nominal_bayar" name="nominal_bayar" value="{{ old('nominal_bayar') }}" required placeholder="Contoh: 50000" class="form-control tabular">
                    @error('nominal_bayar')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="tagihan_id">Tagihan <span class="req">*</span></label>
                    <select id="tagihan_id" name="tagihan_id" required class="form-select">
                        <option value="">-- Pilih Tagihan --</option>
                        @foreach($tagihans as $tagihan)
                            <option value="{{ $tagihan->id }}" {{ old('tagihan_id') == $tagihan->id ? 'selected' : '' }}>
                                {{ $tagihan->nomor_tagihan }} - {{ $tagihan->wajibRetribusi->nama_lengkap ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                    @error('tagihan_id')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="metode_pembayaran">Metode Pembayaran <span class="req">*</span></label>
                    <select id="metode_pembayaran" name="metode_pembayaran" required class="form-select">
                        @foreach(['tunai', 'qris', 'transfer'] as $metode)
                            <option value="{{ $metode }}" {{ old('metode_pembayaran', 'tunai') == $metode ? 'selected' : '' }}>
                                {{ ucfirst($metode) }}
                            </option>
                        @endforeach
                    </select>
                    @error('metode_pembayaran')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="waktu_bayar">Waktu Bayar <span class="req">*</span></label>
                    <input type="datetime-local" id="waktu_bayar" name="waktu_bayar" value="{{ old('waktu_bayar') }}" required class="form-control tabular">
                    @error('waktu_bayar')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>
@endsection
