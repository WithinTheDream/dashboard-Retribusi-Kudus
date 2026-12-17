@extends('layouts.admin')

@section('title', 'Tambah Wilayah - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Wilayah (Kecamatan)')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Data Kecamatan</h1>
        <p class="page-subtitle">Tambahkan wilayah kecamatan baru untuk pengelompokan desa, TPS, dan penugasan petugas.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 620px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Kecamatan Baru</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.wilayah.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label" for="kecamatan">Nama Kecamatan <span class="req">*</span></label>
                <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan') }}" required placeholder="Contoh: Kudus, Bae, Jati..." class="form-control">
                @error('kecamatan')<span class="form-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Kecamatan</button>
            </div>
        </form>
    </div>
</div>
@endsection
