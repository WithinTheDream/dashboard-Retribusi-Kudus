@extends('layouts.admin')

@section('title', 'Monitoring Pengambilan Sampah - Retribusi Sampah Kudus')
@section('page-title', 'Monitoring Pengambilan Sampah')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Monitoring Pengambilan Sampah</h1>
        <p class="page-subtitle">Riwayat verifikasi pengangkutan sampah rumah warga dan TPS oleh petugas lapangan.</p>
    </div>
</div>

<!-- Filter Bar -->
<form action="{{ route('admin.pengambilan.index') }}" method="GET" class="filter-bar">
    <div class="filter-field compact">
        <label class="form-label" for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="{{ $validated['tanggal'] ?? '' }}" class="form-control tabular">
    </div>

    <div class="filter-field compact">
        <label class="form-label" for="tipe_target">Tipe Target</label>
        <select id="tipe_target" name="tipe_target" class="form-select">
            <option value="">Semua</option>
            <option value="warga" {{ ($validated['tipe_target'] ?? '') === 'warga' ? 'selected' : '' }}>Rumah Warga</option>
            <option value="tps" {{ ($validated['tipe_target'] ?? '') === 'tps' ? 'selected' : '' }}>TPS</option>
        </select>
    </div>

    <div class="filter-field compact">
        <label class="form-label" for="tps_id">TPS</label>
        <select id="tps_id" name="tps_id" class="form-select">
            <option value="">Semua TPS</option>
            @foreach($tpsList as $tps)
                <option value="{{ $tps->id }}" {{ ($validated['tps_id'] ?? '') == $tps->id ? 'selected' : '' }}>{{ $tps->nama_tps }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="{{ route('admin.pengambilan.index') }}" class="btn btn-secondary">Reset</a>
    </div>
</form>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Waktu (WIB)</th>
                    <th>Target</th>
                    <th>Lokasi</th>
                    <th>Volume</th>
                    <th>Verifikasi</th>
                    <th>Petugas</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengambilans as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $pengambilans->firstItem() + $index }}</td>
                        <td class="tabular" style="white-space: nowrap; color: var(--text-secondary);">
                            {{ $item->waktu_pengambilan ? $item->waktu_pengambilan->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </td>
                        <td>
                            <span class="badge {{ $item->tipe_target === 'tps' ? 'badge-blue' : 'badge-emerald' }}">
                                {{ strtoupper($item->tipe_target) }}
                            </span>
                        </td>
                        <td>
                            @if($item->tipe_target === 'warga')
                                <div class="cell-primary">{{ $item->wajibRetribusi?->nama_lengkap ?? '-' }}</div>
                                <div class="cell-sub">Desa {{ $item->wajibRetribusi?->desa?->desa ?? '-' }}</div>
                            @else
                                <div class="cell-primary">{{ $item->tps?->nama_tps ?? '-' }}</div>
                                <div class="cell-sub">Desa {{ $item->tps?->desa?->desa ?? '-' }}</div>
                            @endif
                        </td>
                        <td style="text-transform: capitalize;">{{ str_replace('_', ' ', $item->volume_sampah) }}</td>
                        <td><span class="badge badge-slate">{{ strtoupper($item->metode_verifikasi) }}</span></td>
                        <td class="cell-primary">{{ $item->petugas?->nama_lengkap ?? '-' }}</td>
                        <td>
                            <span class="badge badge-emerald">{{ ucfirst($item->status_pengambilan) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">Belum ada catatan pengambilan sampah.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pengambilans->hasPages())
        <div class="pagination-wrap">
            {{ $pengambilans->links() }}
        </div>
    @endif
</div>
@endsection
