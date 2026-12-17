@extends('layouts.admin')

@section('title', 'Edit Kecamatan & Kelola Desa - Retribusi Sampah Kudus')
@section('page-title', 'Edit Kecamatan & Kelola Desa')

@section('content')
@php
    $canCreate = auth()->user()->hasPermission('wilayah.create');
    $canUpdate = auth()->user()->hasPermission('wilayah.update');
    $canDelete = auth()->user()->hasPermission('wilayah.delete');
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Kecamatan {{ $kecamatan->kecamatan }}</h1>
        <p class="page-subtitle">Perbarui nama kecamatan serta kelola seluruh desa/kelurahan di bawah wilayah ini.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

@if($errors->any())
    <div class="ui-alert ui-alert-error">
        <strong>Terdapat kesalahan input:</strong>
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="ui-card" style="max-inline-size: 720px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Data Kecamatan</h2>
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
                <button type="submit" class="btn btn-primary">Simpan Perubahan Kecamatan</button>
            </div>
        </form>
    </div>
</div>

<!-- CRUD DESA DI KECAMATAN INI -->
<div class="ui-card">
    <div class="ui-card-head">
        <div>
            <h2 class="ui-card-title">Daftar Desa / Kelurahan ({{ $kecamatan->desas->count() }})</h2>
            <p class="panel-subtitle">Tambah, ubah, atau hapus desa/kelurahan di Kecamatan {{ $kecamatan->kecamatan }}. Desa yang masih digunakan data lain tidak dapat dihapus.</p>
        </div>
    </div>

    @if($canCreate)
        <div class="ui-card-body" style="border-block-end: 1px solid var(--border-subtle); background: var(--bg-subtle);">
            <form action="{{ route('admin.wilayah.desa.store', $kecamatan->id) }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end;">
                @csrf
                <div class="form-group" style="flex: 1 1 280px;">
                    <label class="form-label" for="desa_baru">Tambah Desa / Kelurahan Baru <span class="req">*</span></label>
                    <input type="text" id="desa_baru" name="desa" value="{{ old('desa') }}" placeholder="Contoh: Desa Rendeng" required class="form-control">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">+ Tambah Desa</button>
                </div>
            </form>
        </div>
    @endif

    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nama Desa / Kelurahan</th>
                    @if($canUpdate || $canDelete)
                        <th style="inline-size: 240px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($kecamatan->desas as $idx => $desa)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $idx + 1 }}</td>
                        <td>
                            @if($canUpdate)
                                <form action="{{ route('admin.wilayah.desa.update', $desa->id) }}" method="POST" id="edit-desa-{{ $desa->id }}" style="display: flex; gap: 8px; align-items: center;">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="desa" value="{{ $desa->desa }}" required class="form-control" style="max-inline-size: 360px;">
                                </form>
                            @else
                                <span class="cell-primary">{{ $desa->desa }}</span>
                            @endif
                        </td>
                        @if($canUpdate || $canDelete)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <button type="submit" form="edit-desa-{{ $desa->id }}" class="btn btn-sm btn-soft-emerald">Simpan</button>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.wilayah.desa.destroy', $desa->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus desa {{ addslashes($desa->desa) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($canUpdate || $canDelete) ? 3 : 2 }}">
                            <div class="empty-state">Belum ada desa/kelurahan terdaftar pada kecamatan ini.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
