@extends('layouts.admin')

@section('title', 'Edit Pembayaran - Retribusi Sampah Kudus')
@section('page-title', 'Edit Pembayaran Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Pembayaran</h1>
        <p class="page-subtitle">Perbarui detail transaksi <strong class="tabular">{{ $pembayaran->nomor_pembayaran }}</strong>.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Pembayaran</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pembayaran.update', $pembayaran) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nomor_pembayaran">Nomor Pembayaran <span class="req">*</span></label>
                    <input type="text" id="nomor_pembayaran" name="nomor_pembayaran" value="{{ old('nomor_pembayaran', $pembayaran->nomor_pembayaran) }}" required class="form-control tabular">
                    @error('nomor_pembayaran')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nominal_bayar">Nominal Bayar (Rp) <span class="req">*</span></label>
                    <input type="number" id="nominal_bayar" name="nominal_bayar" value="{{ old('nominal_bayar', $pembayaran->nominal_bayar) }}" required class="form-control tabular" style="font-weight: 800; color: var(--brand-strong);">
                    @error('nominal_bayar')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="tagihan_id">Tagihan <span class="req">*</span></label>
                    <select id="tagihan_id" name="tagihan_id" required class="form-select">
                        <option value="">-- Pilih Tagihan --</option>
                        @foreach($tagihans as $tagihan)
                            <option value="{{ $tagihan->id }}" {{ old('tagihan_id', $pembayaran->tagihan_id) == $tagihan->id ? 'selected' : '' }}>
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
                            <option value="{{ $metode }}" {{ old('metode_pembayaran', $pembayaran->metode_pembayaran) == $metode ? 'selected' : '' }}>
                                {{ ucfirst($metode) }}
                            </option>
                        @endforeach
                    </select>
                    @error('metode_pembayaran')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="waktu_bayar">Waktu Bayar <span class="req">*</span></label>
                    <input type="datetime-local" id="waktu_bayar" name="waktu_bayar" value="{{ old('waktu_bayar', $pembayaran->waktu_bayar ? \Carbon\Carbon::parse($pembayaran->waktu_bayar)->format('Y-m-d\TH:i') : '') }}" required class="form-control tabular">
                    @error('waktu_bayar')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update Pembayaran</button>
            </div>
        </form>
    </div>
</div>
@endsection
