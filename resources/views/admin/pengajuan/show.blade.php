@extends('layouts.admin')

@section('title', 'Detail Pengajuan - Retribusi Kudus')
@section('page-title', 'Detail Permohonan Pengajuan')

@section('content')
@php
    $badgeMap = [
        'menunggu'  => 'badge-amber',
        'survey'    => 'badge-blue',
        'perbaikan' => 'badge-violet',
        'disetujui' => 'badge-emerald',
        'ditolak'   => 'badge-red',
    ];
    $badgeClass = $badgeMap[$pengajuan->status_pengajuan] ?? 'badge-slate';
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Pengajuan #{{ $pengajuan->nomor_pengajuan }}</h1>
        <p class="page-subtitle">Diajukan pada {{ $pengajuan->created_at ? $pengajuan->created_at->format('d M Y, H:i') : '-' }} WIB</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-secondary">&larr; Kembali</a>
        @if(auth()->user()->hasPermission('pengajuan.update') || auth()->user()->hasPermission('pengajuan.verify'))
            <a href="{{ route('admin.pengajuan.edit', $pengajuan) }}" class="btn btn-primary">Verifikasi / Ubah Status</a>
        @endif
    </div>
</div>

<!-- 1. Detail Permohonan -->
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Informasi Pemohon &amp; Lokasi Objek</h2>
        <span class="badge {{ $badgeClass }}" style="text-transform: capitalize;">{{ $pengajuan->status_pengajuan }}</span>
    </div>
    <div class="ui-card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Nama Pemohon</div>
                <div class="detail-value">{{ $pengajuan->nama_lengkap }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">NIK</div>
                <div class="detail-value tabular">{{ $pengajuan->nik }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">No. Telepon / WhatsApp</div>
                <div class="detail-value tabular">{{ $pengajuan->no_hp }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Jenis Retribusi</div>
                <div class="detail-value">{{ $pengajuan->jenisRetribusi->nama ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Wilayah</div>
                <div class="detail-value">{{ $pengajuan->desa->desa ?? '-' }}, Kec. {{ $pengajuan->kecamatan->kecamatan ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">RT / RW</div>
                <div class="detail-value tabular">RT {{ $pengajuan->rt }} / RW {{ $pengajuan->rw }}</div>
            </div>
            <div class="detail-item" style="grid-column: 1 / -1;">
                <div class="detail-label">Alamat Lengkap</div>
                <div class="detail-value">{{ $pengajuan->alamat }}</div>
            </div>

            @if($pengajuan->nama_usaha || $pengajuan->npwp || $pengajuan->nib)
                <div class="detail-item" style="grid-column: 1 / -1; background: var(--brand-soft); border-color: var(--brand-border);">
                    <div class="detail-label" style="color: var(--brand-strong); margin-block-end: 10px;">Informasi Objek Usaha</div>
                    <div class="detail-grid">
                        <div>
                            <div class="detail-label" style="color: var(--emerald-700);">Nama Toko / Usaha</div>
                            <div class="detail-value" style="color: var(--emerald-950);">{{ $pengajuan->nama_usaha ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="detail-label" style="color: var(--emerald-700);">NPWP</div>
                            <div class="detail-value tabular" style="color: var(--emerald-950);">{{ $pengajuan->npwp ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="detail-label" style="color: var(--emerald-700);">NIB</div>
                            <div class="detail-value tabular" style="color: var(--emerald-950);">{{ $pengajuan->nib ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="detail-item" style="grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                <div>
                    <div class="detail-label">Titik Koordinat Lokasi</div>
                    <div class="detail-value tabular">{{ $pengajuan->lat ?? '-' }}, {{ $pengajuan->lokasi_long ?? '-' }}</div>
                </div>
                @if($pengajuan->lat && $pengajuan->lokasi_long)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $pengajuan->lat }},{{ $pengajuan->lokasi_long }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft-blue">
                        Buka di Google Maps &rarr;
                    </a>
                @endif
            </div>

            @if($pengajuan->catatan_admin)
                <div class="ui-alert ui-alert-warning" style="grid-column: 1 / -1; margin-block-end: 0;">
                    <strong>Catatan Verifikator:</strong>
                    <div style="margin-block-start: 4px;">{{ $pengajuan->catatan_admin }}</div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- 2. Dokumen Lampiran -->
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Dokumen Lampiran Persyaratan</h2>
    </div>
    <div class="ui-card-body">
        @if($pengajuan->dokumen && $pengajuan->dokumen->count() > 0)
            <div class="detail-grid">
                @foreach($pengajuan->dokumen as $dok)
                    <div class="detail-item" style="text-align: center;">
                        <div class="detail-label" style="margin-block-end: 10px;">{{ $dok->jenis_dokumen }}</div>
                        @if(Str::endsWith(strtolower($dok->file_path), ['.jpg', '.jpeg', '.png', '.webp']))
                            <a href="{{ $dok->file_url }}" target="_blank" rel="noopener">
                                <img src="{{ $dok->file_url }}" alt="{{ $dok->jenis_dokumen }}" style="max-inline-size: 100%; max-block-size: 160px; object-fit: contain; margin-inline: auto; border-radius: var(--radius-sm); border: 1px solid var(--border-subtle);">
                            </a>
                        @else
                            <a href="{{ $dok->file_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft-blue">
                                Lihat Dokumen (PDF)
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state">Tidak ada dokumen lampiran yang diunggah.</div>
        @endif
    </div>
</div>

<!-- 3. Riwayat Status -->
@if($pengajuan->histori && $pengajuan->histori->count() > 0)
<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Riwayat Status Pengajuan</h2>
    </div>
    <div class="ui-card-body">
        <div class="activity-list">
            @foreach($pengajuan->histori as $h)
                <div class="activity-row" style="align-items: flex-start;">
                    <div class="activity-main" style="align-items: flex-start;">
                        <div class="activity-avatar" aria-hidden="true">{{ strtoupper(substr($h->status ?? 'S', 0, 1)) }}</div>
                        <div class="activity-text">
                            <div class="activity-name" style="text-transform: capitalize;">Status: {{ $h->status }}</div>
                            <div class="activity-meta" style="white-space: normal;">{{ $h->catatan ?? '-' }}</div>
                            @if($h->user)
                                <div class="cell-sub">Diproses oleh: {{ $h->user->nama_lengkap }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="activity-end">
                        <span class="cell-sub tabular">{{ $h->created_at ? $h->created_at->format('d M Y H:i') : '-' }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif
@endsection
