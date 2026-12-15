@extends('layouts.admin')

@section('title', 'Edit Kecamatan & Kelola Desa - Retribusi Sampah Kudus')
@section('page-title', 'Edit Kecamatan & Kelola Desa')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Kecamatan {{ $kecamatan->kecamatan }}</h1>
        <p class="page-subtitle">Perbarui nama kecamatan dan kelola daftar desa/kelurahan di bawahnya.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">&larr; Kembali ke Wilayah</a>
    </div>
</div>

<div class="dash-grid-equal" style="align-items: start;">
    <!-- Form Edit Kecamatan -->
    <div class="ui-card" style="margin-block-end: 0;">
        <div class="ui-card-head">
            <h2 class="ui-card-title">Edit Nama Kecamatan</h2>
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
                    <a href="{{ route('admin.wilayah.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Update Kecamatan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Kelola Daftar Desa -->
    <div class="ui-card" style="margin-block-end: 0;">
        <div class="ui-card-head">
            <h2 class="ui-card-title">Daftar Desa / Kelurahan</h2>
            <span class="badge badge-emerald tabular">{{ $kecamatan->desas->count() }} Desa</span>
        </div>
        <div class="ui-card-body">
            @if(auth()->user()->hasPermission('wilayah.create'))
                <form action="{{ route('admin.wilayah.desa.store', $kecamatan->id) }}" method="POST" style="display: flex; gap: 8px; margin-block-end: 18px;">
                    @csrf
                    <input type="text" name="desa" placeholder="Nama Desa / Kelurahan baru..." required class="form-control">
                    <button type="submit" class="btn btn-primary">+ Tambah</button>
                </form>
            @endif

            <div class="table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th style="inline-size: 50px;">No</th>
                            <th>Nama Desa / Kelurahan</th>
                            <th style="inline-size: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kecamatan->desas as $idx => $d)
                            <tr>
                                <td class="tabular" style="color: var(--text-muted);">{{ $idx + 1 }}</td>
                                <td class="cell-primary">{{ $d->desa }}</td>
                                <td>
                                    @if(auth()->user()->hasPermission('wilayah.delete'))
                                        <form action="{{ route('admin.wilayah.desa.destroy', $d->id) }}" method="POST" onsubmit="return confirm('Hapus desa {{ $d->desa }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">Belum ada desa terdaftar pada kecamatan ini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
