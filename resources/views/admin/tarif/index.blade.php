@extends('layouts.admin')

@section('title', 'Data Tarif - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Tarif Retribusi')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('tarif.update');
    $canDelete = auth()->user()->hasPermission('tarif.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Tarif Retribusi</h1>
        <p class="page-subtitle">Penetapan nominal, satuan hitung, periode, dan status aktif berdasarkan jenis objek retribusi.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('tarif.create'))
            <a href="{{ route('admin.tarif.create') }}" class="btn btn-primary">+ Tambah Tarif</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Jenis Retribusi</th>
                    <th>Nominal</th>
                    <th>Satuan</th>
                    <th>Periode</th>
                    <th>Status</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($tarifs as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $tarifs->firstItem() + $index }}</td>
                        <td>
                            @if($item->jenisRetribusi)
                                <div class="cell-primary">{{ $item->jenisRetribusi->nama }}</div>
                                <div class="cell-sub tabular">{{ $item->jenisRetribusi->kode }}</div>
                            @else
                                <span style="color: var(--text-muted);">Tidak diketahui</span>
                            @endif
                        </td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                        </td>
                        <td>{{ $item->satuan }}</td>
                        <td class="tabular">{{ $item->periode }}</td>
                        <td>
                            @if($item->is_aktif)
                                <span class="badge badge-emerald">Aktif</span>
                            @else
                                <span class="badge badge-slate">Nonaktif</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.tarif.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.tarif.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus tarif ini?');">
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
                            <div class="empty-state">Belum ada data tarif retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tarifs->hasPages())
        <div class="pagination-wrap">
            {{ $tarifs->links() }}
        </div>
    @endif
</div>
@endsection
