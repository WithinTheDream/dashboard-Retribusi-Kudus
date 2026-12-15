@extends('layouts.admin')

@section('title', 'Broadcast Pengumuman - Retribusi Kudus')
@section('page-title', 'Broadcast Pengumuman Massal')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Riwayat Broadcast Push Notification</h1>
        <p class="page-subtitle">Pengumuman massal yang dikirim langsung ke ponsel warga dan petugas lapangan melalui Firebase FCM.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.broadcast.create') }}" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M11 5.882V19.24a1.76 1.76 0 0 1-3.417.592l-2.147-6.15M18 13a3 3 0 1 0 0-6M5.436 13.683A4.001 4.001 0 0 1 7 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 0 1-1.564-.317z"/>
            </svg>
            <span>Siarkan Pengumuman Baru</span>
        </a>
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th style="inline-size: 150px;">Waktu Kirim</th>
                    <th>Judul &amp; Pesan Pengumuman</th>
                    <th style="inline-size: 180px;">Target Audiens</th>
                    <th style="inline-size: 160px;">Terkirim</th>
                    <th style="inline-size: 160px;">Operator</th>
                </tr>
            </thead>
            <tbody>
                @forelse($broadcasts as $index => $b)
                    @php
                        $badgeClass = 'badge-emerald';
                        $label = 'Semua Warga';
                        if ($b->target_tipe === 'kecamatan') {
                            $badgeClass = 'badge-blue';
                            $label = 'Kec. ' . ($b->target_nilai ?? '-');
                        } elseif ($b->target_tipe === 'desa') {
                            $badgeClass = 'badge-violet';
                            $label = 'Desa ' . ($b->target_nilai ?? '-');
                        } elseif ($b->target_tipe === 'petugas') {
                            $badgeClass = 'badge-amber';
                            $label = 'Semua Petugas';
                        }
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $broadcasts->firstItem() + $index }}</td>
                        <td>
                            <div class="cell-primary tabular">{{ $b->created_at->format('d/m/Y') }}</div>
                            <div class="cell-sub tabular">{{ $b->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td>
                            <div class="cell-primary">{{ $b->judul }}</div>
                            <div class="cell-sub" style="line-height: 1.45;">{{ $b->pesan }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }}">{{ $label }}</span>
                        </td>
                        <td class="tabular">
                            <span style="font-weight: 800; color: var(--brand);">{{ $b->total_terkirim }}</span>
                            <span style="color: var(--text-muted); font-size: 12px;">/ {{ $b->total_target }} device</span>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $b->creator?->nama_lengkap ?? 'Admin' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <strong>Belum ada riwayat broadcast.</strong><br>
                                Klik tombol "Siarkan Pengumuman Baru" untuk mengirim notifikasi pertama ke warga atau petugas.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($broadcasts->hasPages())
        <div class="pagination-wrap">
            {{ $broadcasts->links() }}
        </div>
    @endif
</div>
@endsection
