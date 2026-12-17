@extends('layouts.admin')

@section('title', 'Jenis Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Jenis Retribusi')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('jenis_retribusi.update');
    $canDelete = auth()->user()->hasPermission('jenis_retribusi.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Jenis Objek Retribusi</h1>
        <p class="page-subtitle">Kategori objek pelayanan persampahan yang menjadi dasar penetapan tarif retribusi.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('jenis_retribusi.create'))
            <a href="{{ route('admin.jenis-retribusi.create') }}" class="btn btn-primary">+ Tambah Jenis</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th style="inline-size: 160px;">Kode</th>
                    <th>Nama Jenis Retribusi</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($jenisRetribusi as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $jenisRetribusi->firstItem() + $index }}</td>
                        <td><span class="badge badge-emerald tabular">{{ $item->kode }}</span></td>
                        <td class="cell-primary">{{ $item->nama }}</td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.jenis-retribusi.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.jenis-retribusi.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis retribusi ini?');">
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
                        <td colspan="{{ $showActions ? 4 : 3 }}">
                            <div class="empty-state">Belum ada data jenis retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($jenisRetribusi->hasPages())
        <div class="pagination-wrap">
            {{ $jenisRetribusi->links() }}
        </div>
    @endif
</div>
@endsection
