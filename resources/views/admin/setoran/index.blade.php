@extends('layouts.admin')

@section('title', 'Setoran Petugas - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Setoran Petugas')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Setoran Tunai Petugas</h1>
        <p class="page-subtitle">Penerimaan dan verifikasi uang fisik retribusi dari petugas lapangan ke bendahara.</p>
    </div>
</div>

<!-- Filter Status Tabs -->
<div class="filter-bar" style="padding-block: 12px;">
    <a href="{{ route('admin.setoran.index') }}" class="btn btn-sm {{ empty($status) ? 'btn-primary' : 'btn-secondary' }}">
        <span>Semua</span>
        <span class="tabular" style="opacity: 0.85;">({{ $counts['all'] ?? 0 }})</span>
    </a>

    <a href="{{ route('admin.setoran.index', ['status' => 'menunggu']) }}" class="btn btn-sm {{ $status === 'menunggu' ? 'btn-amber' : 'btn-soft-amber' }}">
        <span>Menunggu Verifikasi</span>
        <span class="tabular">({{ $counts['menunggu'] ?? 0 }})</span>
    </a>

    <a href="{{ route('admin.setoran.index', ['status' => 'diterima']) }}" class="btn btn-sm {{ $status === 'diterima' ? 'btn-primary' : 'btn-soft-emerald' }}">
        <span>Diterima (Masuk Kas)</span>
        <span class="tabular">({{ $counts['diterima'] ?? 0 }})</span>
    </a>

    <a href="{{ route('admin.setoran.index', ['status' => 'ditolak']) }}" class="btn btn-sm {{ $status === 'ditolak' ? 'btn-danger' : 'btn-soft-danger' }}">
        <span>Ditolak</span>
        <span class="tabular">({{ $counts['ditolak'] ?? 0 }})</span>
    </a>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nomor Setoran</th>
                    <th>Petugas Penyetor</th>
                    <th>Tanggal Setor</th>
                    <th>Total Setoran</th>
                    <th>Status &amp; Verifikator</th>
                    <th style="inline-size: 220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setorans as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $setorans->firstItem() + $index }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->nomor_setoran }}</span></td>
                        <td>
                            <div class="cell-primary">{{ $item->petugas->nama_lengkap ?? '-' }}</div>
                            <div class="cell-sub tabular">{{ $item->petugas->no_hp ?? '' }}</div>
                        </td>
                        <td class="tabular" style="color: var(--text-secondary);">
                            {{ \Carbon\Carbon::parse($item->tanggal_setor)->format('d M Y') }}
                        </td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover); font-size: 14.5px;">
                            Rp {{ number_format($item->total_setoran, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($item->status_setoran === 'diterima')
                                <span class="badge badge-emerald">Diterima</span>
                                @if($item->bendahara)
                                    <div class="cell-sub">Oleh: <strong>{{ $item->bendahara->nama_lengkap }}</strong></div>
                                @endif
                            @elseif($item->status_setoran === 'ditolak')
                                <span class="badge badge-red">Ditolak</span>
                                @if($item->catatan)
                                    <div class="cell-sub" style="color: var(--danger);">"{{ \Illuminate\Support\Str::limit($item->catatan, 35) }}"</div>
                                @endif
                            @else
                                <span class="badge badge-amber">Menunggu</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('admin.setoran.show', $item) }}" class="btn btn-sm btn-soft-blue">Rincian</a>

                                @if($item->status_setoran === 'menunggu' && auth()->user()->hasPermission('setoran.update'))
                                    <form action="{{ route('admin.setoran.verify', $item) }}" method="POST" onsubmit="return confirm('Terima setoran uang fisik sebesar Rp {{ number_format($item->total_setoran, 0, ',', '.') }} dari {{ $item->petugas->nama_lengkap ?? 'Petugas' }}?');">
                                        @csrf
                                        <input type="hidden" name="status_setoran" value="diterima">
                                        <button type="submit" class="btn btn-sm btn-primary">Terima Uang</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Tidak ada data setoran petugas pada kategori ini.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($setorans->hasPages())
        <div class="pagination-wrap">
            {{ $setorans->links() }}
        </div>
    @endif
</div>
@endsection
