@extends('layouts.admin')

@section('title', 'Kelola Banner - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Banner Slideshow')

@section('content')
@php
    $u = auth()->user();
    $canCreate = $u->isSuperAdmin() || $u->hasPermission('banner.create');
    $canUpdate = $u->isSuperAdmin() || $u->hasPermission('banner.update');
    $canDelete = $u->isSuperAdmin() || $u->hasPermission('banner.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Banner Slideshow Beranda Mobile</h1>
        <p class="page-subtitle">Kelola gambar pengumuman dan informasi layanan yang tampil pada aplikasi warga.</p>
    </div>
    <div class="page-actions">
        @if($canCreate)
            <a href="{{ route('admin.banners.create') }}" class="btn btn-primary">+ Tambah Banner</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th style="inline-size: 150px;">Preview</th>
                    <th>Judul &amp; Deskripsi</th>
                    <th style="inline-size: 90px;">Urutan</th>
                    <th style="inline-size: 110px;">Status</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($banners as $index => $banner)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $banners->firstItem() + $index }}</td>
                        <td>
                            <img src="{{ $banner->gambar_url }}" alt="{{ $banner->judul }}" style="inline-size: 124px; block-size: 62px; object-fit: cover; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
                        </td>
                        <td>
                            <div class="cell-primary">{{ $banner->judul }}</div>
                            @if($banner->deskripsi)
                                <div class="cell-sub">{{ \Illuminate\Support\Str::limit($banner->deskripsi, 70) }}</div>
                            @endif
                        </td>
                        <td class="tabular" style="font-weight: 700;">{{ $banner->urutan }}</td>
                        <td>
                            @if($banner->is_active)
                                <span class="badge badge-emerald">Aktif</span>
                            @else
                                <span class="badge badge-red">Nonaktif</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus banner ini?');">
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
                        <td colspan="{{ $showActions ? 6 : 5 }}">
                            <div class="empty-state">Belum ada banner slideshow yang diunggah.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($banners->hasPages())
        <div class="pagination-wrap">
            {{ $banners->links() }}
        </div>
    @endif
</div>
@endsection
