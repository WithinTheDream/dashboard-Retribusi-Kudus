@extends('layouts.admin')

@section('title', 'Tambah Jenis Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Jenis Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Jenis Retribusi</h1>
        <p class="page-subtitle">Definisikan kode dan nama klasifikasi objek retribusi baru.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.jenis-retribusi.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 620px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Jenis Retribusi</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.jenis-retribusi.store') }}" method="POST">
            @csrf

            <div class="form-grid cols-1">
                <div class="form-group">
                    <label class="form-label" for="kode">Kode <span class="req">*</span></label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode') }}" required placeholder="Contoh: RT-01" class="form-control">
                    @error('kode')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nama">Nama Jenis Retribusi <span class="req">*</span></label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Rumah Tangga Kelas I" class="form-control">
                    @error('nama')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.jenis-retribusi.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Jenis</button>
            </div>
        </form>
    </div>
</div>
@endsection
