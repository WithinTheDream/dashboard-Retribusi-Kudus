@extends('layouts.admin')

@section('title', 'Laporan - Retribusi Sampah Kudus')
@section('page-title', 'Laporan Rekap Retribusi')

@section('content')
@php
    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Laporan Rekap Tagihan &amp; Pembayaran</h1>
        <p class="page-subtitle">Periode aktif: <strong>{{ $namaBulan[$bulan] ?? $bulan }} {{ $tahun }}</strong></p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('laporan.export'))
            <a href="{{ route('admin.laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-danger">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" x2="8" y1="13" y2="13"/>
                    <line x1="16" x2="8" y1="17" y2="17"/>
                </svg>
                <span>Export PDF</span>
            </a>
            <a href="{{ route('admin.laporan.index', ['bulan' => $bulan, 'tahun' => $tahun, 'export' => 'csv']) }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" x2="12" y1="15" y2="3"/>
                </svg>
                <span>Export CSV</span>
            </a>
        @endif
    </div>
</div>

<!-- Filter Periode -->
<form action="{{ route('admin.laporan.index') }}" method="GET" class="filter-bar">
    <div class="filter-field compact">
        <label class="form-label" for="bulan">Bulan</label>
        <select id="bulan" name="bulan" class="form-select">
            @for($i = 1; $i <= 12; $i++)
                <option value="{{ $i }}" {{ $bulan == $i ? 'selected' : '' }}>
                    {{ $i }} - {{ $namaBulan[$i] ?? $i }}
                </option>
            @endfor
        </select>
    </div>

    <div class="filter-field compact">
        <label class="form-label" for="tahun">Tahun</label>
        <input type="number" id="tahun" name="tahun" min="2020" max="2099" value="{{ $tahun }}" class="form-control tabular">
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Tampilkan Periode</button>
    </div>
</form>

<!-- Summary Tiles -->
<div class="stat-strip">
    <div class="stat-tile">
        <div class="kpi-icon tone-blue" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Tagihan Aktif</div>
            <div class="stat-tile-val tabular">{{ number_format($rekap['total_tagihan'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="stat-tile">
        <div class="kpi-icon tone-violet" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Tagihan Lunas</div>
            <div class="stat-tile-val tabular">{{ number_format($rekap['total_tagihan_lunas'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="stat-tile">
        <div class="kpi-icon tone-cyan" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="14" x="2" y="5" rx="2"/>
                <line x1="2" x2="22" y1="10" y2="10"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Nominal Tagihan</div>
            <div class="stat-tile-val tabular">Rp {{ number_format($rekap['total_nominal_tagihan'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="stat-tile">
        <div class="kpi-icon tone-emerald" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 12l2 2 4-4"/>
                <circle cx="12" cy="12" r="10"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Pembayaran Masuk</div>
            <div class="stat-tile-val tabular">{{ number_format($rekap['total_pembayaran'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="stat-tile">
        <div class="kpi-icon tone-emerald" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" x2="12" y1="2" y2="22"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Nominal Dibayar</div>
            <div class="stat-tile-val tabular" style="color: var(--brand-strong);">Rp {{ number_format($rekap['total_nominal_bayar'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<!-- Rincian Pembayaran -->
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Rincian Pembayaran Periode {{ $namaBulan[$bulan] ?? $bulan }} {{ $tahun }}</h2>
    </div>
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
                    <th>Waktu Bayar (WIB)</th>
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
                        <td class="tabular" style="color: var(--text-secondary);">{{ $item->tagihan->nomor_tagihan ?? '-' }}</td>
                        <td class="cell-primary">{{ $item->tagihan->wajibRetribusi->nama_lengkap ?? '-' }}</td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($item->nominal_bayar, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge {{ $isDigital ? 'badge-blue' : 'badge-emerald' }}" style="text-transform: uppercase;">
                                {{ $item->metode_pembayaran }}
                            </span>
                        </td>
                        <td class="tabular" style="color: var(--text-muted); white-space: nowrap;">
                            {{ $item->waktu_bayar ? \Carbon\Carbon::parse($item->waktu_bayar)->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Belum ada pembayaran pada periode ini.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pembayarans->hasPages())
        <div class="pagination-wrap">
            {{ $pembayarans->appends(['bulan' => $bulan, 'tahun' => $tahun])->links() }}
        </div>
    @endif
</div>
@endsection
