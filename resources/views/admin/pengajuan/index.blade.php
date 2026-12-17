@extends('layouts.admin')

@section('title', 'Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Daftar Pengajuan Wajib Retribusi')

@section('content')
@php
    $canReview = auth()->user()->hasPermission('pengajuan.update') || auth()->user()->hasPermission('pengajuan.verify');
    $canDelete = auth()->user()->hasPermission('pengajuan.delete');
    $showActions = $canReview || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Pengajuan Wajib Retribusi</h1>
        <p class="page-subtitle">Tinjau berkas pendaftaran wajib retribusi baru, lakukan verifikasi, atau pantau status pengajuan.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('pengajuan.create'))
            <a href="{{ route('admin.pengajuan.create') }}" class="btn btn-primary">+ Tambah Pengajuan</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>No Pengajuan</th>
                    <th>Nama Pemohon</th>
                    <th>Wilayah</th>
                    <th>Jenis Retribusi</th>
                    <th>Dokumen</th>
                    <th>Status</th>
                    @if($showActions)
                        <th style="inline-size: 190px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($pengajuans as $index => $item)
                    @php
                        $badgeClass = match ($item->status_pengajuan) {
                            'menunggu' => 'badge-amber',
                            'survey' => 'badge-blue',
                            'perbaikan' => 'badge-violet',
                            'disetujui' => 'badge-emerald',
                            'ditolak' => 'badge-red',
                            default => 'badge-slate',
                        };
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $pengajuans->firstItem() + $index }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->nomor_pengajuan }}</span></td>
                        <td class="cell-primary">{{ $item->nama_lengkap }}</td>
                        <td>
                            <div style="color: var(--text-secondary);">{{ $item->desa?->desa ?? '-' }}, {{ $item->kecamatan?->kecamatan ?? '-' }}</div>
                            <div class="cell-sub tabular">RT {{ $item->rt }} / RW {{ $item->rw }}</div>
                        </td>
                        <td>{{ $item->jenisRetribusi?->nama ?? '-' }}</td>
                        <td>
                            @if($item->dokumen->isNotEmpty())
                                <span class="badge badge-blue tabular">{{ $item->dokumen->count() }} berkas</span>
                            @else
                                <span style="color: var(--text-muted);">Tidak ada</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ ucfirst($item->status_pengajuan) }}</span>
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canReview)
                                        <a href="{{ route('admin.pengajuan.edit', $item) }}" class="btn btn-sm btn-soft-amber">Review / Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.pengajuan.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus pengajuan ini?');">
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
                            <div class="empty-state">Belum ada data pengajuan wajib retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pengajuans->hasPages())
        <div class="pagination-wrap">
            {{ $pengajuans->links() }}
        </div>
    @endif
</div>
@endsection
