@extends('layouts.admin')

@section('title', 'Tambah Role Baru - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Role Baru')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Role Baru</h1>
        <p class="page-subtitle">Buat peran pengguna khusus dan pilih permission modul yang diizinkan.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Detail Role &amp; Matriks Hak Akses</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.roles.store') }}" method="POST">
            @csrf

            <div class="form-grid" style="margin-block-end: 24px;">
                <div class="form-group">
                    <label class="form-label" for="display_name">Nama Tampilan (Display Name) <span class="req">*</span></label>
                    <input type="text" id="display_name" name="display_name" value="{{ old('display_name') }}" required placeholder="Contoh: Petugas Penagih Lapangan" class="form-control">
                    @error('display_name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Kode Internal (Unique) <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="Contoh: petugas_lapangan" class="form-control">
                    @error('name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="2" class="form-textarea" style="min-block-size: 74px;">{{ old('description') }}</textarea>
                    @error('description')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-section-title" style="margin-block-end: 16px;">Pengaturan Hak Akses (Permissions)</div>

            <div class="perm-grid">
                @foreach($permissions as $module => $modulePermissions)
                    <div class="perm-card">
                        <div class="perm-card-title">Modul: {{ $module }}</div>
                        @foreach($modulePermissions as $permission)
                            <label class="check-row">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                    {{ in_array($permission->id, old('permissions', [])) ? 'checked' : '' }}>
                                <span>{{ $permission->display_name }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Role Baru</button>
            </div>
        </form>
    </div>
</div>
@endsection
