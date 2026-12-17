@extends('layouts.admin')

@section('title', 'Wajib Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Wajib Retribusi')

@section('content')
@php
    $canView = auth()->user()->hasPermission('wajib_retribusi.view');
    $canUpdate = auth()->user()->hasPermission('wajib_retribusi.update');
    $canDelete = auth()->user()->hasPermission('wajib_retribusi.delete');
    $showActions = $canView || $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Wajib Retribusi</h1>
        <p class="page-subtitle">Data warga dan badan usaha terdaftar sebagai objek retribusi pelayanan persampahan.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('wajib_retribusi.create'))
            <a href="{{ route('admin.wajib-retribusi.create') }}" class="btn btn-primary">+ Tambah Wajib Retribusi</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Kode</th>
                    <th>Nama Lengkap &amp; NIK</th>
                    <th>Nama Usaha</th>
                    <th>Jenis Retribusi</th>
                    <th>Status</th>
                    @if($showActions)
                        <th style="inline-size: 200px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($wajibRetribusis as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $wajibRetribusis->firstItem() + $index }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->kode }}</span></td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_lengkap }}</div>
                            <div class="cell-sub tabular">NIK: {{ $item->nik }}</div>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $item->nama_usaha ?? '-' }}</td>
                        <td>{{ $item->jenisRetribusi->nama ?? '-' }}</td>
                        <td>
                            @if($item->status_aktif)
                                <span class="badge badge-emerald">Aktif</span>
                            @else
                                <span class="badge badge-red">Nonaktif</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canView)
                                        <a href="{{ route('admin.wajib-retribusi.show', $item) }}" class="btn btn-sm btn-soft-blue">Detail</a>
                                    @endif
                                    @if($canUpdate)
                                        <a href="{{ route('admin.wajib-retribusi.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.wajib-retribusi.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data wajib retribusi ini?');">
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
                        <td colspan="{{ $showActions ? 7 : 6 }}">
                            <div class="empty-state">Belum ada data wajib retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($wajibRetribusis->hasPages())
        <div class="pagination-wrap">
            {{ $wajibRetribusis->links() }}
        </div>
    @endif
</div>
@endsection
