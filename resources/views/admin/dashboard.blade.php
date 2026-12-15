@extends('layouts.admin')

@section('title', 'Dashboard - Retribusi Kudus')
@section('page-title', 'Dashboard Ringkasan')

@section('content')
@php
    $user = auth()->user();
    $todayLabel = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y');
    $roleSubtitle = match (true) {
        $user->isSuperAdmin() => 'Akses penuh untuk mengelola master data, operasional lapangan, keuangan, dan hak akses sistem.',
        $user->hasRole('admin_dinas') => 'Kontrol data master tarif & wilayah, verifikasi pengajuan warga baru, dan monitoring tagihan.',
        $user->isBendahara() => 'Verifikasi setoran tunai petugas lapangan serta pembukuan realisasi kas retribusi.',
        $user->isPimpinan() => 'Monitoring eksekutif performa penerimaan retribusi pelayanan persampahan secara real-time.',
        default => 'Panel administrasi pengelolaan Retribusi Pelayanan Persampahan Kabupaten Kudus.',
    };
@endphp

<!-- 1. Executive Hero Banner -->
<section class="dash-hero" aria-label="Ringkasan Selamat Datang">
    <div class="dash-hero-copy">
        <div class="hero-pill-row">
            <span class="hero-pill">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>
                </svg>
                {{ $user->roleRelation?->display_name ?? ucfirst(str_replace('_', ' ', $user->role)) }}
            </span>
            <span class="hero-date">{{ $todayLabel }}</span>
        </div>
        <h1>Selamat Datang, {{ $user->nama_lengkap }}</h1>
        <p>{{ $roleSubtitle }}</p>
    </div>

    <div class="dash-hero-actions">
        @if($user->hasPermission('pengajuan.view'))
            <a href="{{ route('admin.pengajuan.index') }}" class="btn-hero-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                    <rect x="8" y="2" width="8" height="4" rx="1"/>
                    <path d="m9 14 2 2 4-4"/>
                </svg>
                <span>Verifikasi Pengajuan</span>
            </a>
        @endif

        @if($user->isAdmin())
            <a href="{{ route('admin.broadcast.create') }}" class="btn-hero-ghost">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 5.882V19.24a1.76 1.76 0 0 1-3.417.592l-2.147-6.15M18 13a3 3 0 1 0 0-6M5.436 13.683A4.001 4.001 0 0 1 7 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 0 1-1.564-.317z"/>
                </svg>
                <span>Broadcast FCM</span>
            </a>
        @elseif($user->hasPermission('laporan.view'))
            <a href="{{ route('admin.laporan.index') }}" class="btn-hero-ghost">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"/>
                    <path d="m19 9-5 5-4-4-3 3"/>
                </svg>
                <span>Lihat Laporan</span>
            </a>
        @endif
    </div>
</section>

<!-- 2. Role-Aware KPI Cards -->
<section class="kpi-section" aria-label="Metrik Utama">
    <div class="kpi-grid">

        <!-- Total Realisasi Pendapatan -->
        <a href="{{ $user->hasPermission('pembayaran.view') ? route('admin.pembayaran.index') : '#' }}" class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Total Realisasi Pendapatan</span>
                <div class="kpi-icon tone-emerald" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" x2="12" y1="2" y2="22"/>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                    </svg>
                </div>
            </div>
            <div class="kpi-value accent-emerald tabular">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-emerald">Pembayaran terlunasi</span>
                <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </div>
        </a>

        <!-- Wajib Retribusi Aktif -->
        @if($user->hasPermission('wajib_retribusi.view') || $user->isPimpinan())
        <a href="{{ $user->hasPermission('wajib_retribusi.view') ? route('admin.wajib-retribusi.index') : '#' }}" class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Wajib Retribusi Aktif</span>
                <div class="kpi-icon tone-blue" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
            </div>
            <div class="kpi-value tabular">{{ number_format($totalWargaAktif, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-blue">Warga &amp; Badan Usaha</span>
                <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </div>
        </a>
        @endif

        <!-- Pengajuan Menunggu Approval -->
        @if($user->hasPermission('pengajuan.verify'))
        <a href="{{ route('admin.pengajuan.index') }}" class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Pengajuan Menunggu Approval</span>
                <div class="kpi-icon tone-amber" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
            </div>
            <div class="kpi-value tabular">{{ number_format($totalPengajuan, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-amber">{{ $totalPengajuan > 0 ? 'Perlu segera ditinjau' : 'Semua terproses' }}</span>
                <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </div>
        </a>
        @endif

        <!-- Tagihan Belum Lunas -->
        @if($user->hasPermission('tagihan.view'))
        <a href="{{ route('admin.tagihan.index') }}" class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Tagihan Belum Lunas</span>
                <div class="kpi-icon tone-red" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" x2="12" y1="8" y2="12"/>
                        <line x1="12" x2="12.01" y1="16" y2="16"/>
                    </svg>
                </div>
            </div>
            <div class="kpi-value tabular">{{ number_format($totalTagihanBelumBayar, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-red">Tagihan aktif berjalan</span>
                <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </div>
        </a>
        @endif

        <!-- Setoran Petugas Menunggu Verifikasi -->
        @if($user->hasPermission('setoran.verify') || $user->isBendahara())
        <a href="{{ route('admin.setoran.index') }}" class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Setoran Menunggu Verifikasi</span>
                <div class="kpi-icon tone-violet" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="14" x="2" y="5" rx="2"/>
                        <line x1="2" x2="22" y1="10" y2="10"/>
                    </svg>
                </div>
            </div>
            <div class="kpi-value tabular">{{ number_format($totalSetoranMenunggu, 0, ',', '.') }}</div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-violet">Penerimaan tunai petugas</span>
                <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </div>
        </a>
        @endif

        <!-- Tingkat Kepatuhan Retribusi -->
        @if($user->isPimpinan() || $user->isBendahara() || $user->isSuperAdmin())
        <div class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">Tingkat Kepatuhan Retribusi</span>
                <div class="kpi-icon tone-cyan" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                        <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                </div>
            </div>
            <div>
                <div class="kpi-value tabular">{{ $persenKepatuhan }}%</div>
                <div class="progress-track" role="progressbar" aria-valuenow="{{ min(100, $persenKepatuhan) }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-fill" style="inline-size: {{ min(100, max(0, $persenKepatuhan)) }}%;"></div>
                </div>
            </div>
            <div class="kpi-foot">
                <span class="kpi-badge tone-cyan">Realisasi vs Total Tagihan</span>
            </div>
        </div>
        @endif

    </div>
</section>

<!-- 3. Analytics & Operational Overview -->
<section class="dash-grid-main" aria-label="Analitik dan Operasional">

    <!-- Left: 6-Month Revenue Trend + Billing Breakdown -->
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Tren Realisasi Pendapatan (6 Bulan Terakhir)</h2>
                <p class="panel-subtitle">Ringkasan penerimaan retribusi berdasarkan waktu pembayaran masuk</p>
            </div>
            @if($user->hasPermission('laporan.view'))
                <a href="{{ route('admin.laporan.index') }}" class="panel-link">Detail Laporan &rarr;</a>
            @endif
        </div>

        <div class="chart-stage" role="img" aria-label="Grafik batang pendapatan 6 bulan terakhir">
            @foreach($trenPendapatan as $bulan)
                @php
                    $shortNominal = $bulan['nominal'] >= 1000000
                        ? number_format($bulan['nominal'] / 1000000, 1, ',', '.') . ' jt'
                        : ($bulan['nominal'] >= 1000
                            ? number_format($bulan['nominal'] / 1000, 0, ',', '.') . ' rb'
                            : 'Rp 0');
                @endphp
                <div class="chart-col" title="{{ $bulan['full_label'] }}: Rp {{ number_format($bulan['nominal'], 0, ',', '.') }}">
                    <span class="chart-val tabular">{{ $shortNominal }}</span>
                    <div class="chart-bar-wrap">
                        <div class="chart-bar" style="block-size: {{ $bulan['persen'] }}%;"></div>
                    </div>
                    <span class="chart-label">{{ $bulan['label'] }}</span>
                </div>
            @endforeach
        </div>

        <div class="billing-summary-strip">
            <div class="mini-stat">
                <div class="mini-stat-label">Total Nilai Tagihan</div>
                <div class="mini-stat-val tabular">Rp {{ number_format($totalNominalTagihan, 0, ',', '.') }}</div>
            </div>
            <div class="mini-stat">
                <div class="mini-stat-label">Tagihan Lunas</div>
                <div class="mini-stat-val tabular">{{ number_format($totalTagihanLunas, 0, ',', '.') }} <span style="font-size: 12px; font-weight: 600; color: var(--emerald-600);">lembar</span></div>
            </div>
            <div class="mini-stat">
                <div class="mini-stat-label">Belum Lunas</div>
                <div class="mini-stat-val tabular">{{ number_format($totalTagihanBelumBayar, 0, ',', '.') }} <span style="font-size: 12px; font-weight: 600; color: var(--danger);">lembar</span></div>
            </div>
        </div>
    </article>

    <!-- Right: Field Collection Activity & Quick Actions -->
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Operasional &amp; Aksi Cepat</h2>
                <p class="panel-subtitle">Aktivitas pengangkutan sampah &amp; pintasan modul</p>
            </div>
        </div>

        <div class="pickup-highlight">
            <div class="pickup-box">
                <div class="pickup-box-label">Pengambilan Hari Ini</div>
                <div class="pickup-box-val tabular">{{ number_format($pengambilanHariIni, 0, ',', '.') }}</div>
            </div>
            <div class="pickup-box neutral">
                <div class="pickup-box-label">Pengambilan Bulan Ini</div>
                <div class="pickup-box-val tabular">{{ number_format($pengambilanBulanIni, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="quick-list">
            @if($user->hasPermission('pengajuan.view'))
                <a href="{{ route('admin.pengajuan.index') }}" class="quick-item">
                    <div class="quick-icon kpi-icon tone-blue" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <rect x="8" y="2" width="8" height="4" rx="1"/>
                        </svg>
                    </div>
                    <div class="quick-copy">
                        <div class="quick-title">Kelola Pengajuan WR</div>
                        <div class="quick-desc">{{ $totalPengajuan }} pengajuan menunggu persetujuan</div>
                    </div>
                    <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @endif

            @if($user->hasPermission('setoran.view'))
                <a href="{{ route('admin.setoran.index') }}" class="quick-item">
                    <div class="quick-icon kpi-icon tone-violet" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="14" x="2" y="5" rx="2"/>
                            <line x1="2" x2="22" y1="10" y2="10"/>
                        </svg>
                    </div>
                    <div class="quick-copy">
                        <div class="quick-title">Verifikasi Setoran Petugas</div>
                        <div class="quick-desc">{{ $totalSetoranMenunggu }} setoran tunai menunggu cek</div>
                    </div>
                    <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @endif

            @if($user->hasPermission('laporan.view'))
                <a href="{{ route('admin.laporan.index') }}" class="quick-item">
                    <div class="quick-icon kpi-icon tone-emerald" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" x2="8" y1="13" y2="13"/>
                            <line x1="16" x2="8" y1="17" y2="17"/>
                        </svg>
                    </div>
                    <div class="quick-copy">
                        <div class="quick-title">Lihat &amp; Cetak Laporan PDF</div>
                        <div class="quick-desc">Rekapitulasi realisasi bulanan &amp; wilayah</div>
                    </div>
                    <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @endif

            @if($user->hasPermission('tarif.view'))
                <a href="{{ route('admin.tarif.index') }}" class="quick-item">
                    <div class="quick-icon kpi-icon tone-amber" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
                            <path d="M7 7h.01"/>
                        </svg>
                    </div>
                    <div class="quick-copy">
                        <div class="quick-title">Kelola Tarif Retribusi</div>
                        <div class="quick-desc">Atur nominal &amp; periode tarif aktif</div>
                    </div>
                    <svg class="kpi-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @endif
        </div>
    </article>

</section>

<!-- 4. Recent Live Activity -->
<section class="dash-grid-equal" aria-label="Aktivitas Terbaru">

    <!-- Recent Payments -->
    @if($user->hasPermission('pembayaran.view') || $user->isPimpinan() || $user->isBendahara())
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Pembayaran Terbaru</h2>
                <p class="panel-subtitle">5 transaksi pembayaran retribusi terakhir</p>
            </div>
            @if($user->hasPermission('pembayaran.view'))
                <a href="{{ route('admin.pembayaran.index') }}" class="panel-link">Lihat Semua &rarr;</a>
            @endif
        </div>

        @if($pembayaranTerbaru->isEmpty())
            <div class="empty-state">Belum ada transaksi pembayaran tercatat.</div>
        @else
            <div class="activity-list">
                @foreach($pembayaranTerbaru as $pay)
                    @php
                        $wrNama = $pay->tagihan?->wajibRetribusi?->nama_lengkap ?? 'Wajib Retribusi';
                        $wrKode = $pay->tagihan?->wajibRetribusi?->kode ?? $pay->nomor_pembayaran;
                        $initial = strtoupper(substr($wrNama, 0, 1));
                        $metode = strtolower($pay->metode_pembayaran ?? 'tunai');
                    @endphp
                    <div class="activity-row">
                        <div class="activity-main">
                            <div class="activity-avatar" aria-hidden="true">{{ $initial }}</div>
                            <div class="activity-text">
                                <div class="activity-name">{{ $wrNama }}</div>
                                <div class="activity-meta">
                                    {{ $wrKode }} &bull; {{ $pay->waktu_bayar ? $pay->waktu_bayar->diffForHumans() : '-' }}
                                </div>
                            </div>
                        </div>
                        <div class="activity-end">
                            <div class="activity-amount tabular">+Rp {{ number_format($pay->nominal_bayar, 0, ',', '.') }}</div>
                            <span class="status-pill {{ str_contains($metode, 'midtrans') || str_contains($metode, 'qris') ? 'info' : 'success' }}">
                                {{ ucfirst($pay->metode_pembayaran ?? 'Tunai') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
    @endif

    <!-- Recent Submissions -->
    @if($user->hasPermission('pengajuan.view') || $user->isSuperAdmin())
    <article class="panel">
        <div class="panel-head">
            <div>
                <h2 class="panel-title">Pengajuan WR Terbaru</h2>
                <p class="panel-subtitle">5 pendaftaran wajib retribusi terbaru dari aplikasi</p>
            </div>
            @if($user->hasPermission('pengajuan.view'))
                <a href="{{ route('admin.pengajuan.index') }}" class="panel-link">Lihat Semua &rarr;</a>
            @endif
        </div>

        @if($pengajuanTerbaru->isEmpty())
            <div class="empty-state">Belum ada data pengajuan wajib retribusi.</div>
        @else
            <div class="activity-list">
                @foreach($pengajuanTerbaru as $item)
                    @php
                        $status = strtolower($item->status_pengajuan ?? 'menunggu');
                        $pillClass = match ($status) {
                            'disetujui', 'diterima' => 'success',
                            'ditolak' => 'danger',
                            default => 'warning',
                        };
                        $wilayah = collect([$item->desa?->desa, $item->kecamatan?->kecamatan])->filter()->implode(', ');
                    @endphp
                    <div class="activity-row">
                        <div class="activity-main">
                            <div class="activity-avatar" aria-hidden="true">{{ strtoupper(substr($item->nama_lengkap ?? 'W', 0, 1)) }}</div>
                            <div class="activity-text">
                                <div class="activity-name">{{ $item->nama_lengkap }}</div>
                                <div class="activity-meta">
                                    {{ $item->jenisRetribusi?->nama_jenis ?? 'Retribusi' }}{{ $wilayah ? ' • ' . $wilayah : '' }}
                                </div>
                            </div>
                        </div>
                        <div class="activity-end">
                            <span class="status-pill {{ $pillClass }}">{{ ucfirst($status) }}</span>
                            <div class="activity-meta" style="margin-block-start: 4px;">
                                {{ $item->created_at ? $item->created_at->diffForHumans() : '' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>
    @endif

</section>

@endsection
