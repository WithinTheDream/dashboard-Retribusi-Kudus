@extends('layouts.admin')

@section('title', 'Master TPS - Retribusi Sampah Kudus')
@section('page-title', 'Master Data TPS')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('tps.update');
    $canDelete = auth()->user()->hasPermission('tps.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Master Tempat Penampungan Sementara (TPS)</h1>
        <p class="page-subtitle">Daftar titik TPS, kode QR, jadwal pengangkutan, dan jumlah wajib retribusi yang dilayani.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('tps.create'))
            <a href="{{ route('admin.tps.create') }}" class="btn btn-primary">+ Tambah TPS</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Kode / QR</th>
                    <th>Nama TPS</th>
                    <th>Wilayah</th>
                    <th>Jadwal &amp; Interval</th>
                    <th>WR Dilayani</th>
                    <th>Status</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($tpsList as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $tpsList->firstItem() + $index }}</td>
                        <td>
                            <div class="cell-primary tabular">{{ $item->kode_tps }}</div>
                            <div class="cell-sub" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace;">{{ $item->qr_code }}</div>
                        </td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_tps }}</div>
                            <div class="cell-sub">{{ $item->alamat }}</div>
                        </td>
                        <td style="color: var(--text-secondary);">
                            {{ $item->desa?->desa ?? '-' }}, {{ $item->kecamatan?->kecamatan ?? '-' }}
                        </td>
                        <td>
                            <div style="font-weight: 600; color: var(--text-primary);">{{ $item->jadwal_hari }}</div>
                            <div class="cell-sub">Setiap {{ $item->interval_hari }} hari</div>
                        </td>
                        <td>
                            <span class="badge badge-blue tabular">{{ $item->wajib_retribusis_count }} WR</span>
                        </td>
                        <td>
                            @if($item->status_aktif)
                                <span class="badge badge-emerald">Aktif</span>
                            @else
                                <span class="badge badge-slate">Nonaktif</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.tps.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.tps.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus TPS ini?');">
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
                        <td colspan="{{ $showActions ? 8 : 7 }}">
                            <div class="empty-state">Belum ada master data TPS.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tpsList->hasPages())
        <div class="pagination-wrap">
            {{ $tpsList->links() }}
        </div>
    @endif
</div>
@endsection
