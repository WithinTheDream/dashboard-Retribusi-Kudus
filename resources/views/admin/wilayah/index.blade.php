@extends('layouts.admin')

@section('title', 'Data Wilayah - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Wilayah (Kecamatan & Desa)')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('wilayah.update');
    $canDelete = auth()->user()->hasPermission('wilayah.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Wilayah Kabupaten Kudus</h1>
        <p class="page-subtitle">Daftar master kecamatan beserta kelurahan dan desa yang tercakup dalam layanan retribusi.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('wilayah.create'))
            <a href="{{ route('admin.wilayah.create') }}" class="btn btn-primary">+ Tambah Kecamatan</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th style="inline-size: 220px;">Nama Kecamatan</th>
                    <th>Daftar Desa / Kelurahan</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($kecamatan as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $index + 1 }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->kecamatan }}</div>
                            <div class="cell-sub tabular">{{ $item->desas ? $item->desas->count() : 0 }} desa/kelurahan</div>
                        </td>
                        <td style="color: var(--text-secondary); line-height: 1.55;">
                            @if($item->desas && $item->desas->count() > 0)
                                {{ $item->desas->pluck('desa')->implode(', ') }}
                            @else
                                <span style="color: var(--text-muted); font-style: italic;">Belum ada data desa</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.wilayah.edit', $item->id) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.wilayah.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus kecamatan ini?');">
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
                            <div class="empty-state">Belum ada data wilayah.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
