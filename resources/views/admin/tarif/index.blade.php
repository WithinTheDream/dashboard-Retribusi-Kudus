@extends('layouts.admin')

@section('title', 'Data Tarif - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Tarif Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tarif Retribusi</h1>
        <p class="page-subtitle">Pengaturan besaran nominal tarif berdasarkan jenis retribusi dan periode tahun aktif.</p>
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
                    <th style="inline-size: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tarifs as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $index + 1 }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->jenisRetribusi ? $item->jenisRetribusi->nama : 'Tidak diketahui' }}</div>
                            @if($item->jenisRetribusi)
                                <div class="cell-sub">{{ $item->jenisRetribusi->kode }}</div>
                            @endif
                        </td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                        </td>
                        <td style="color: var(--text-secondary);">{{ $item->satuan ?? 'Bulan' }}</td>
                        <td class="tabular" style="color: var(--text-secondary);">{{ $item->periode ?? '-' }}</td>
                        <td>
                            @if($item->is_aktif)
                                <span class="badge badge-emerald">Aktif</span>
                            @else
                                <span class="badge badge-slate">Non-Aktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('tarif.update'))
                                    <a href="{{ route('admin.tarif.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('tarif.delete'))
                                    <form action="{{ route('admin.tarif.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus tarif ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                                @if(!auth()->user()->hasPermission('tarif.update') && !auth()->user()->hasPermission('tarif.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Belum ada data tarif retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
