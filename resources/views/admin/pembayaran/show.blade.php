@extends('layouts.admin')

@section('title', 'Detail Pembayaran - Retribusi Kudus')
@section('page-title', 'Detail Transaksi Pembayaran')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Transaksi {{ $pembayaran->nomor_pembayaran }}</h1>
        <p class="page-subtitle">Waktu Bayar: {{ \Carbon\Carbon::parse($pembayaran->waktu_bayar)->format('d M Y, H:i') }} WIB</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-secondary">&larr; Kembali</a>
        @if(auth()->user()->hasPermission('pembayaran.update'))
            <a href="{{ route('admin.pembayaran.edit', $pembayaran) }}" class="btn btn-amber">Edit Pembayaran</a>
        @endif
    </div>
</div>

<div class="ui-card" style="max-inline-size: 860px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Ringkasan Bukti Pembayaran</h2>
        <span class="badge badge-emerald" style="text-transform: uppercase;">{{ $pembayaran->metode_pembayaran }}</span>
    </div>
    <div class="ui-card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Wajib Retribusi</div>
                <div class="detail-value">{{ $pembayaran->tagihan->wajibRetribusi->nama_lengkap ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Nomor Tagihan</div>
                <div class="detail-value tabular">{{ $pembayaran->tagihan->nomor_tagihan ?? '-' }}</div>
            </div>
            <div class="detail-item" style="background: var(--brand-soft); border-color: var(--brand-border);">
                <div class="detail-label" style="color: var(--brand-strong);">Jumlah Pembayaran</div>
                <div class="detail-value tabular" style="color: var(--brand-strong); font-size: 18px;">
                    Rp {{ number_format($pembayaran->nominal_bayar, 0, ',', '.') }}
                </div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Petugas Penerima</div>
                <div class="detail-value">{{ $pembayaran->petugas->nama_lengkap ?? $pembayaran->petugas->name ?? 'Admin / Sistem' }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
