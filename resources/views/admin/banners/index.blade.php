@extends('layouts.admin')

@section('title', 'Kelola Banner - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Banner Slideshow')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Banner Slideshow Mobile</h1>
        <p class="page-subtitle">Atur banner informasi dan pengumuman visual yang tampil pada beranda aplikasi Warga.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('banner.create'))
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
                    <th style="inline-size: 160px;">Preview</th>
                    <th>Judul &amp; Deskripsi</th>
                    <th style="inline-size: 90px;">Urutan</th>
                    <th style="inline-size: 110px;">Status</th>
                    <th style="inline-size: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($banners as $index => $banner)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $banners->firstItem() + $index }}</td>
                        <td>
                            <img src="{{ $banner->gambar_url }}" alt="{{ $banner->judul }}" class="thumb-banner">
                        </td>
                        <td>
                            <div class="cell-primary">{{ $banner->judul }}</div>
                            @if($banner->deskripsi)
                                <div class="cell-sub">{{ Str::limit($banner->deskripsi, 70) }}</div>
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
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('banner.update'))
                                    <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif

                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('banner.delete'))
                                    <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus banner ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif

                                @if(!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('banner.update') && !auth()->user()->hasPermission('banner.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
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
