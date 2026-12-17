@extends('layouts.admin')

@section('title', 'Kelola Petugas Lapangan - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Petugas Lapangan')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('petugas.update');
    $canDelete = auth()->user()->hasPermission('petugas.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Petugas &amp; Penugasan Wilayah</h1>
        <p class="page-subtitle">Kelola akun petugas lapangan beserta wilayah penagihan dan pengambilan sampah (Kecamatan, Desa, RW).</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('petugas.create'))
            <a href="{{ route('admin.petugas.create') }}" class="btn btn-primary">+ Tambah Petugas &amp; Wilayah</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Petugas</th>
                    <th>Kontak &amp; Login</th>
                    <th>Wilayah Penugasan</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($petugasList as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $petugasList->firstItem() + $index }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_lengkap }}</div>
                            <span class="badge badge-emerald" style="margin-block-start: 4px;">Petugas Lapangan</span>
                        </td>
                        <td style="font-size: 13px;">
                            <div><strong>Username:</strong> <span class="badge badge-slate">{{ $item->username }}</span></div>
                            <div class="cell-sub" style="margin-block-start: 4px;">Email: {{ $item->email }}</div>
                            <div class="cell-sub tabular">No HP: {{ $item->no_hp ?? '-' }}</div>
                        </td>
                        <td>
                            @if($item->penugasanWilayahs && $item->penugasanWilayahs->count() > 0)
                                <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">
                                    @foreach($item->penugasanWilayahs as $penugasan)
                                        <span class="badge badge-blue" style="white-space: normal;">
                                            Kec. {{ $penugasan->kecamatan?->kecamatan ?? '-' }}
                                            @if($penugasan->desa)
                                                &bull; Desa {{ $penugasan->desa->desa }}
                                            @else
                                                &bull; Seluruh Desa
                                            @endif
                                            @if($penugasan->rw)
                                                (RW {{ $penugasan->rw }})
                                            @elseif($penugasan->desa)
                                                (Semua RW)
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="badge badge-red">Belum Diberi Penugasan</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.petugas.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.petugas.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus petugas ini beserta seluruh penugasan wilayahnya?');">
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
                        <td colspan="{{ $showActions ? 5 : 4 }}">
                            <div class="empty-state">Belum ada data petugas lapangan.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($petugasList->hasPages())
        <div class="pagination-wrap">
            {{ $petugasList->links() }}
        </div>
    @endif
</div>
@endsection
