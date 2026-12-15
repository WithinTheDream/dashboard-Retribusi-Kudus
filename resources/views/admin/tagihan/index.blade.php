@extends('layouts.admin')

@section('title', 'Tagihan - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Tagihan Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tagihan Retribusi</h1>
        <p class="page-subtitle">Generate tagihan bulanan otomatis atau kelola status pelunasan tagihan wajib retribusi.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('tagihan.create'))
            <form action="{{ route('admin.tagihan.generate') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin meng-generate tagihan bulan ini untuk semua pelanggan aktif?');">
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
                    <th style="inline-size: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihans as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ ($tagihans->currentPage() - 1) * $tagihans->perPage() + $index + 1 }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->nomor_tagihan }}</span></td>
                        <td class="cell-primary">{{ $item->wajibRetribusi->nama_lengkap ?? '-' }}</td>
                        <td class="tabular" style="color: var(--text-secondary);">{{ str_pad($item->bulan, 2, '0', STR_PAD_LEFT) }}/{{ $item->tahun }}</td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($item->status == 'lunas')
                                <span class="badge badge-emerald">Lunas</span>
                            @elseif($item->status == 'dibatalkan')
                                <span class="badge badge-slate">Dibatalkan</span>
                            @else
                                <span class="badge badge-red">{{ ucwords(str_replace('_', ' ', $item->status)) }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('tagihan.update'))
                                    <a href="{{ route('admin.tagihan.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('tagihan.delete'))
                                    <form action="{{ route('admin.tagihan.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tagihan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                                @if(!auth()->user()->hasPermission('tagihan.update') && !auth()->user()->hasPermission('tagihan.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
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
