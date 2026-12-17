@extends('layouts.admin')

@section('title', 'Edit Kecamatan - Retribusi Sampah Kudus')
@section('page-title', 'Edit Kecamatan')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Data Kecamatan</h1>
        <p class="page-subtitle">Perbarui nama kecamatan yang terdaftar pada master wilayah.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 620px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Kecamatan</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.wilayah.update', $kecamatan->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label" for="kecamatan">Nama Kecamatan <span class="req">*</span></label>
                <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan', $kecamatan->kecamatan) }}" required class="form-control">
                @error('kecamatan')<span class="form-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
