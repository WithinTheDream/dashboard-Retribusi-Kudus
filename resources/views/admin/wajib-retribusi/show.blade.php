@extends('layouts.admin')

@section('title', 'Detail Wajib Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Detail Wajib Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">{{ $wajibRetribusi->nama_lengkap }}</h1>
        <p class="page-subtitle">Kode WR: <strong class="tabular">{{ $wajibRetribusi->kode }}</strong> &bull; {{ $wajibRetribusi->jenisRetribusi->nama ?? '-' }}</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('wajib_retribusi.update'))
            <a href="{{ route('admin.wajib-retribusi.edit', $wajibRetribusi) }}" class="btn btn-amber">Edit Data</a>
        @endif
        <a href="{{ route('admin.wajib-retribusi.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Informasi Lengkap Wajib Retribusi</h2>
        @if($wajibRetribusi->status_aktif)
            <span class="badge badge-emerald">Aktif</span>
        @else
            <span class="badge badge-red">Nonaktif</span>
        @endif
    </div>
    <div class="ui-card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Kode WR</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->kode }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Nama Lengkap</div>
                <div class="detail-value">{{ $wajibRetribusi->nama_lengkap }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">NIK</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->nik }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Nomor HP</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->no_hp }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Nama Usaha</div>
                <div class="detail-value">{{ $wajibRetribusi->nama_usaha ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">NPWP</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->npwp ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">NIB</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->nib ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Jenis Retribusi</div>
                <div class="detail-value">{{ $wajibRetribusi->jenisRetribusi->kode ?? '-' }} - {{ $wajibRetribusi->jenisRetribusi->nama ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Kecamatan</div>
                <div class="detail-value">{{ $wajibRetribusi->kecamatan->kecamatan ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Desa / Kelurahan</div>
                <div class="detail-value">{{ $wajibRetribusi->desa->desa ?? '-' }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">RT / RW</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->rt }} / {{ $wajibRetribusi->rw }}</div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Kode QR Stiker</div>
                <div class="detail-value tabular">{{ $wajibRetribusi->qr_code ?? '-' }}</div>
            </div>
            <div class="detail-item" style="grid-column: 1 / -1;">
                <div class="detail-label">Alamat Lengkap</div>
                <div class="detail-value">{{ $wajibRetribusi->alamat }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
