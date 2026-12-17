@extends('layouts.admin')

@section('title', 'Broadcast Notifikasi FCM - Retribusi Kudus')
@section('page-title', 'Broadcast Notifikasi FCM')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Riwayat Broadcast Notifikasi</h1>
        <p class="page-subtitle">Pengumuman massal yang dikirim melalui Firebase Cloud Messaging (berbasis <code>device_tokens</code> &amp; preferensi notifikasi pengguna).</p>
    </div>
    <div class="page-actions">
        @if($canCreate)
            <a href="{{ route('admin.broadcast.create') }}" class="btn btn-primary">+ Buat Broadcast Baru</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 52px;">No</th>
                    <th>Judul &amp; Pesan</th>
                    <th>Segmen Target</th>
                    <th>Target / Perangkat / Terkirim</th>
                    <th>Pengirim</th>
                    <th>Waktu (WIB)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($broadcasts as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $broadcasts->firstItem() + $index }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->judul }}</div>
                            <div class="cell-sub">{{ \Illuminate\Support\Str::limit($item->pesan, 110) }}</div>
                        </td>
                        <td>
                            <span class="badge badge-blue">{{ strtoupper(str_replace('_', ' ', $item->target_tipe)) }}</span>
                            @if($item->target_nilai)
                                <div class="cell-sub">{{ $item->target_nilai }}</div>
                            @endif
                        </td>
                        <td class="tabular">
                            <span class="badge badge-slate">{{ $item->total_target }} user</span>
                            <span class="badge badge-amber">{{ $item->total_perangkat_aktif }} aktif</span>
                            <span class="badge badge-emerald">{{ $item->total_terkirim }} terkirim</span>
                        </td>
                        <td>{{ $item->creator?->nama_lengkap ?? '-' }}</td>
                        <td class="tabular" style="white-space: nowrap; color: var(--text-muted);">
                            {{ $item->created_at ? $item->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">Belum ada riwayat broadcast notifikasi.</div>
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
