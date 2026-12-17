@extends('layouts.admin')

@section('title', 'Tagihan - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Tagihan Retribusi')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('tagihan.update');
    $canDelete = auth()->user()->hasPermission('tagihan.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Tagihan Retribusi</h1>
        <p class="page-subtitle">Pantau tagihan bulanan wajib retribusi beserta status pelunasannya.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('tagihan.create'))
            <form action="{{ route('admin.tagihan.generate') }}" method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin meng-generate tagihan bulan ini untuk semua pelanggan aktif?');">
                @csrf
                <button type="submit" class="btn btn-soft-emerald">Generate Tagihan Bulanan</button>
            </form>

            <a href="{{ route('admin.tagihan.create') }}" class="btn btn-primary">+ Tambah Tagihan</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nomor Tagihan</th>
                    <th>Wajib Retribusi</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    @if($showActions)
                        <th style="inline-size: 160px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($tagihans as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $tagihans->firstItem() + $index }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->nomor_tagihan }}</span></td>
                        <td class="cell-primary">{{ $item->wajibRetribusi->nama_lengkap ?? '-' }}</td>
                        <td class="tabular">{{ str_pad($item->bulan, 2, '0', STR_PAD_LEFT) }}/{{ $item->tahun }}</td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($item->status === 'lunas')
                                <span class="badge badge-emerald">Lunas</span>
                            @elseif($item->status === 'dibatalkan')
                                <span class="badge badge-slate">Dibatalkan</span>
                            @else
                                <span class="badge badge-red">Belum Bayar</span>
                            @endif
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($canUpdate)
                                        <a href="{{ route('admin.tagihan.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                    @endif
                                    @if($canDelete)
                                        <form action="{{ route('admin.tagihan.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tagihan ini?');">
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
                            <div class="empty-state">Belum ada data tagihan.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tagihans->hasPages())
        <div class="pagination-wrap">
            {{ $tagihans->links() }}
        </div>
    @endif
</div>
@endsection
