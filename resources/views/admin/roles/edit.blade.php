@extends('layouts.admin')

@section('title', isset($role) ? 'Edit Role - Retribusi Sampah Kudus' : 'Tambah Role Baru - Retribusi Sampah Kudus')
@section('page-title', isset($role) ? 'Edit Role & Hak Akses' : 'Tambah Role Baru')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">{{ isset($role) ? 'Edit Role: ' . $role->display_name : 'Tambah Role Baru' }}</h1>
        <p class="page-subtitle">Sesuaikan rincian peran dan daftar permission yang melekat pada role ini.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Detail Role &amp; Matriks Hak Akses</h2>
        @if(isset($role) && $role->is_system)
            <span class="badge badge-slate">Role Sistem (Kode Terkunci)</span>
        @endif
    </div>
    <div class="ui-card-body">
        <form action="{{ isset($role) ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" method="POST">
            @csrf
            @if(isset($role))
                @method('PUT')
            @endif

            <div class="form-grid" style="margin-block-end: 24px;">
                <div class="form-group">
                    <label class="form-label" for="display_name">Nama Tampilan (Display Name) <span class="req">*</span></label>
                    <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $role->display_name ?? '') }}" required placeholder="Contoh: Petugas Penagih Lapangan" class="form-control">
                    @error('display_name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="name">Kode Internal (Unique) <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $role->name ?? '') }}" {{ isset($role) && $role->is_system ? 'readonly' : 'required' }} placeholder="Contoh: petugas_lapangan" class="form-control" style="{{ isset($role) && $role->is_system ? 'background: var(--slate-100); color: var(--text-muted);' : '' }}">
                    @error('name')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-span-full">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="2" class="form-textarea" style="min-block-size: 74px;">{{ old('description', $role->description ?? '') }}</textarea>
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
                                    {{ in_array($permission->id, old('permissions', $rolePermissions ?? [])) ? 'checked' : '' }}>
                                <span>{{ $permission->display_name }}</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Role</button>
            </div>
        </form>
    </div>
</div>
@endsection
