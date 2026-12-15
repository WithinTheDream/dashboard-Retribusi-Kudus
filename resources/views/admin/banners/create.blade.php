@extends('layouts.admin')

@section('title', 'Tambah Banner - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Banner Slideshow')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Banner Mobile</h1>
        <p class="page-subtitle">Unggah gambar banner baru untuk ditampilkan pada carousel beranda aplikasi Warga.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 760px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Banner</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-grid">
                <div class="form-group col-span-full">
                    <label class="form-label" for="judul">Judul Banner <span class="req">*</span></label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul') }}" placeholder="Contoh: Jadwal Pengambilan Sampah Baru" required class="form-control">
                    @error('judul')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="deskripsi">Deskripsi / Pesan Singkat (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi informasi banner..." class="form-textarea">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="gambar">Gambar Banner <span class="req">*</span></label>
                    <input type="file" id="gambar" name="gambar" accept="image/*" required class="form-control">
                    <span class="form-hint">Disarankan rasio 16:9 atau 2:1, ukuran maksimal 2MB.</span>
                    @error('gambar')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="urutan">Urutan Tampilan</label>
                    <input type="number" id="urutan" name="urutan" value="{{ old('urutan', 0) }}" min="0" class="form-control tabular">
                    @error('urutan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group" style="justify-content: flex-end;">
                    <label class="check-row" style="padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); background: var(--bg-subtle);">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                        <span style="font-weight: 600; color: var(--text-primary);">Aktifkan Banner Ini</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Banner</button>
            </div>
        </form>
    </div>
</div>
@endsection
