@extends('layouts.admin')

@section('title', 'Edit Banner - Retribusi Sampah Kudus')
@section('page-title', 'Edit Banner Slideshow')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Banner Mobile</h1>
        <p class="page-subtitle">Perbarui judul, deskripsi, gambar, urutan, atau status aktif banner.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 720px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Banner</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.banners.update', $banner) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group col-span-full">
                    <label class="form-label" for="judul">Judul Banner <span class="req">*</span></label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul', $banner->judul) }}" required class="form-control">
                    @error('judul')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="deskripsi">Deskripsi / Pesan Singkat (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="form-textarea">{{ old('deskripsi', $banner->deskripsi) }}</textarea>
                    @error('deskripsi')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label">Gambar Saat Ini</label>
                    <div style="margin-block-end: 10px;">
                        <img src="{{ $banner->gambar_url }}" alt="{{ $banner->judul }}" style="inline-size: 220px; block-size: 110px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
                    </div>
                    <label class="form-label" for="gambar">Ganti Gambar (Opsional)</label>
                    <input type="file" id="gambar" name="gambar" accept="image/*" class="form-control">
                    <span class="form-hint">Kosongkan jika tidak ingin mengganti gambar saat ini.</span>
                    @error('gambar')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="urutan">Urutan Tampilan</label>
                    <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $banner->urutan) }}" min="0" class="form-control tabular">
                    @error('urutan')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group" style="justify-content: flex-end;">
                    <label class="check-row" style="padding: 10px 12px; border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); background: var(--bg-subtle);">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active) ? 'checked' : '' }}>
                        <span style="font-weight: 600; color: var(--text-primary);">Aktifkan Banner Ini</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update Banner</button>
            </div>
        </form>
    </div>
</div>
@endsection
