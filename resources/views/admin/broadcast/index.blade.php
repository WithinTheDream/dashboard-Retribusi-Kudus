@extends('layouts.admin')

@section('title', 'Broadcast Pengumuman - Retribusi Kudus')
@section('page-title', 'Broadcast Pengumuman Massal')

@section('content')
<div style="background: white; padding: 25px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
        <div>
            <h3 style="font-size: 18px; font-weight: bold; color: #0f172a; margin: 0 0 4px 0;">Riwayat Pengumuman Push Notification (FCM)</h3>
            <p style="color: #64748b; font-size: 13px; margin: 0;">Pengumuman yang dikirimkan langsung ke ponsel warga dan petugas lapangan secara real-time.</p>
        </div>

        <a href="{{ route('admin.broadcast.create') }}" style="background: #059669; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(5,150,105,0.2);">
            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
            + Siarkan Pengumuman Baru
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border-left: 4px solid #059669; color: #065f46; padding: 14px 18px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; display: flex; align-items: center; gap: 10px;">
            <svg style="width: 20px; height: 20px; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <th style="padding: 12px 14px; width: 60px; color: #475569;">No</th>
                    <th style="padding: 12px 14px; width: 150px; color: #475569;">Waktu Kirim</th>
                    <th style="padding: 12px 14px; color: #475569;">Judul & Pesan Pengumuman</th>
                    <th style="padding: 12px 14px; width: 170px; color: #475569;">Target Audiens</th>
                    <th style="padding: 12px 14px; width: 140px; text-align: center; color: #475569;">Status Pengiriman</th>
                    <th style="padding: 12px 14px; width: 150px; color: #475569;">Operator</th>
                </tr>
            </thead>
            <tbody>
                @forelse($broadcasts as $index => $b)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 14px; color: #64748b;">{{ $broadcasts->firstItem() + $index }}</td>
                        <td style="padding: 14px;">
                            <div style="font-weight: 600; color: #1e293b;">{{ $b->created_at->format('d/m/Y') }}</div>
                            <div style="font-size: 12px; color: #64748b;">{{ $b->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td style="padding: 14px;">
                            <div style="font-weight: 700; color: #0f172a; font-size: 14px;">{{ $b->judul }}</div>
                            <div style="color: #475569; font-size: 13px; margin-top: 4px; line-height: 1.4;">{{ $b->pesan }}</div>
                        </td>
                        <td style="padding: 14px;">
                            @php
                                $badgeColor = '#059669';
                                $badgeBg = '#ecfdf5';
                                $label = 'Semua Warga';
                                if ($b->target_tipe === 'kecamatan') {
                                    $badgeColor = '#2563eb';
                                    $badgeBg = '#eff6ff';
                                    $label = 'Kec. ' . ($b->target_nilai ?? '-');
                                } elseif ($b->target_tipe === 'desa') {
                                    $badgeColor = '#7c3aed';
                                    $badgeBg = '#f5f3ff';
                                    $label = 'Desa ' . ($b->target_nilai ?? '-');
                                } elseif ($b->target_tipe === 'petugas') {
                                    $badgeColor = '#d97706';
                                    $badgeBg = '#fffbeb';
                                    $label = 'Semua Petugas';
                                }
                            @endphp
                            <span style="background: {{ $badgeBg }}; color: {{ $badgeColor }}; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; display: inline-block;">
                                {{ $label }}
                            </span>
                        </td>
                        <td style="padding: 14px; text-align: center;">
                            <span style="font-weight: 700; color: #059669; font-size: 14px;">{{ $b->total_terkirim }}</span>
                            <span style="color: #94a3b8; font-size: 12px;"> / {{ $b->total_target }} device</span>
                        </td>
                        <td style="padding: 14px; color: #475569; font-size: 13px;">
                            {{ $b->creator?->nama_lengkap ?? 'Admin' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 40px; text-align: center; color: #94a3b8;">
                            <div style="font-size: 36px; margin-bottom: 8px;">📢</div>
                            <div style="font-size: 15px; font-weight: 600; color: #64748b;">Belum Ada Riwayat Broadcast</div>
                            <div style="font-size: 13px; margin-top: 4px;">Klik tombol "+ Siarkan Pengumuman Baru" untuk mengirim pesan pertama ke warga.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 20px;">
        {{ $broadcasts->links() }}
    </div>
</div>
@endsection
