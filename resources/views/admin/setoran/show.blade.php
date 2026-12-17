@extends('layouts.admin')

@section('title', 'Detail Setoran - Retribusi Sampah Kudus')
@section('page-title', 'Detail Setoran Petugas')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Setoran {{ $setoran->nomor_setoran }}</h1>
        <p class="page-subtitle">
            Penyetor: <strong>{{ $setoran->petugas->nama_lengkap ?? '-' }}</strong> ({{ $setoran->petugas->no_hp ?? '-' }}) &bull;
            Diserahkan pada {{ \Carbon\Carbon::parse($setoran->tanggal_setor)->format('d F Y') }}
        </p>
    </div>
    <div class="page-actions">
        @if($setoran->status_setoran === 'diterima')
            <span class="badge badge-emerald">Diterima Masuk Kas</span>
        @elseif($setoran->status_setoran === 'ditolak')
            <span class="badge badge-red">Ditolak</span>
        @else
            <span class="badge badge-amber">Menunggu Verifikasi Bendahara</span>
        @endif
        <a href="{{ route('admin.setoran.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<!-- Info Summary Tiles -->
<div class="stat-strip">
    <div class="stat-tile">
        <div class="kpi-icon tone-emerald" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" x2="12" y1="2" y2="22"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Total Uang Tunai Disetor</div>
            <div class="stat-tile-val tabular" style="color: var(--brand-strong);">Rp {{ number_format($setoran->total_setoran, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="stat-tile">
        <div class="kpi-icon tone-blue" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="14" x="2" y="5" rx="2"/>
                <line x1="2" x2="22" y1="10" y2="10"/>
            </svg>
        </div>
        <div class="stat-tile-body">
            <div class="stat-tile-label">Jumlah Transaksi Tunai</div>
            <div class="stat-tile-val tabular">{{ $setoran->details->count() }} Transaksi</div>
        </div>
    </div>

    @if($setoran->status_setoran !== 'menunggu')
        <div class="stat-tile">
            <div class="kpi-icon tone-violet" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <div class="stat-tile-body">
                <div class="stat-tile-label">Diverifikasi Oleh</div>
                <div class="stat-tile-val" style="font-size: 15px;">{{ $setoran->bendahara->nama_lengkap ?? '-' }}</div>
                <div class="cell-sub tabular">
                    {{ $setoran->waktu_verifikasi ? \Carbon\Carbon::parse($setoran->waktu_verifikasi)->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '' }}
                </div>
            </div>
        </div>
    @endif
</div>

@if($setoran->catatan)
    <div class="ui-alert ui-alert-warning">
        <strong>Catatan Bendahara:</strong> {{ $setoran->catatan }}
    </div>
@endif

<!-- Form Verifikasi Jika Menunggu -->
@if($setoran->status_setoran === 'menunggu' && auth()->user()->hasPermission('setoran.update'))
    <div class="ui-card" style="margin-block-end: 20px;">
        <div class="ui-card-head">
            <h2 class="ui-card-title">Formulir Verifikasi Penerimaan Uang Fisik</h2>
        </div>
        <div class="ui-card-body">
            <p style="font-size: 13.5px; color: var(--text-secondary); margin-block-end: 16px;">
                Pastikan jumlah uang tunai fisik yang diserahkan petugas sama persis dengan total nominal
                <strong class="tabular">Rp {{ number_format($setoran->total_setoran, 0, ',', '.') }}</strong>.
            </p>

            <form action="{{ route('admin.setoran.verify', $setoran) }}" method="POST">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="status_setoran">Keputusan <span class="req">*</span></label>
                        <select id="status_setoran" name="status_setoran" class="form-select">
                            <option value="diterima" {{ old('status_setoran') === 'diterima' ? 'selected' : '' }}>Terima Setoran (Uang Fisik Sesuai)</option>
                            <option value="ditolak" {{ old('status_setoran') === 'ditolak' ? 'selected' : '' }}>Tolak Setoran (Ada Masalah / Selisih)</option>
                        </select>
                        @error('status_setoran')<span class="form-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="catatan">Catatan (Wajib jika ditolak)</label>
                        <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: Uang fisik kurang Rp 20.000 atau nominal cocok..." class="form-control">
                        @error('catatan')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Verifikasi</button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- Rincian Transaksi Pembayaran -->
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Rincian Pembayaran Tunai yang Disetor</h2>
    </div>
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nomor Pembayaran</th>
                    <th>Wajib Retribusi</th>
                    <th>Wilayah</th>
                    <th>Periode Tagihan</th>
                    <th>Nominal</th>
                    <th>Waktu Bayar (WIB)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setoran->details as $idx => $detail)
                    @php
                        $pembayaran = $detail->pembayaran;
                        $tagihan = $pembayaran?->tagihan;
                        $wr = $tagihan?->wajibRetribusi;
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $idx + 1 }}</td>
                        <td><span class="badge badge-slate tabular">{{ $pembayaran->nomor_pembayaran ?? '-' }}</span></td>
                        <td>
                            <div class="cell-primary">{{ $wr->nama_lengkap ?? '-' }}</div>
                            <div class="cell-sub tabular">NIK: {{ $wr->nik ?? '-' }}</div>
                        </td>
                        <td style="color: var(--text-secondary);">
                            Desa {{ $wr->desa->desa ?? '-' }} (RW {{ $wr->rw ?? '-' }})
                        </td>
                        <td class="tabular">
                            Bulan {{ $tagihan->bulan ?? '-' }}/{{ $tagihan->tahun ?? '-' }}
                        </td>
                        <td class="tabular" style="font-weight: 800; color: var(--brand-hover);">
                            Rp {{ number_format($pembayaran->nominal_bayar ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="tabular" style="color: var(--text-muted); white-space: nowrap;">
                            {{ $pembayaran?->waktu_bayar ? \Carbon\Carbon::parse($pembayaran->waktu_bayar)->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB' : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Tidak ada rincian transaksi pembayaran.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
