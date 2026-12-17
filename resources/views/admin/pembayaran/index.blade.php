@extends('layouts.admin')

@section('title', 'Pembayaran - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Pembayaran Retribusi')

@section('content')
@php
    $canVerify = auth()->user()->hasPermission('pembayaran.verify');
    $canCancel = auth()->user()->hasPermission('pembayaran.cancel');
    $showActions = $canVerify || $canCancel;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Pembayaran Retribusi</h1>
        <p class="page-subtitle">Riwayat penerimaan pembayaran tunai dan non-tunai (QRIS/Midtrans/Transfer) beserta status validitas.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('pembayaran.create'))
            <a href="{{ route('admin.pembayaran.create') }}" class="btn btn-primary">+ Tambah Pembayaran</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nomor Pembayaran</th>
                    <th>Nomor Tagihan</th>
                    <th>Wajib Retribusi</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Waktu Bayar (WIB)</th>
                    @if($showActions)
                        <th style="inline-size: 180px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($pembayarans as $index => $item)
                    @php
                        $metode = strtolower($item->metode_pembayaran ?? 'tunai');
                        $isDigital = str_contains($metode, 'qris') || str_contains($metode, 'midtrans') || str_contains($metode, 'transfer');
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $pembayarans->firstItem() + $index }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->nomor_pembayaran }}</span></td>
                        <td class="tabular" style="color: var(--text-secondary);">{{ $item->tagihan?->nomor_tagihan ?? '-' }}</td>
                        <td class="cell-primary">{{ $item->tagihan?->wajibRetribusi?->nama_lengkap ?? '-' }}</td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal_bayar, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge {{ $isDigital ? 'badge-blue' : 'badge-emerald' }}" style="text-transform: uppercase;">
                                {{ str_replace('_', ' ', $item->metode_pembayaran) }}
                            </span>
                        </td>
                        <td>
                            @if($item->status_pembayaran === 'dibatalkan')
                                <span class="badge badge-red">Dibatalkan</span>
                            @else
                                <span class="badge badge-emerald">Valid</span>
                            @endif
                        </td>
                        <td class="tabular" style="color: var(--text-muted); white-space: nowrap;">
                            {{ $item->waktu_bayar ? $item->waktu_bayar->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if($item->status_pembayaran !== 'dibatalkan')
                                        @if($canVerify)
                                            <a href="{{ route('admin.pembayaran.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                        @endif
                                        @if($canCancel)
                                            <form action="{{ route('admin.pembayaran.destroy', $item) }}" method="POST" onsubmit="return confirm('Batalkan pembayaran ini (reversal tercatat)? Status tagihan akan dikembalikan ke belum bayar.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-soft-danger">Batalkan</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="badge badge-slate">Reversal</span>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showActions ? 9 : 8 }}">
                            <div class="empty-state">Belum ada data pembayaran.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pembayarans->hasPages())
        <div class="pagination-wrap">
            {{ $pembayarans->links() }}
        </div>
    @endif
</div>
@endsection
