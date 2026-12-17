@extends('layouts.admin')

@section('title', 'Master TPS - Retribusi Sampah Kudus')
@section('page-title', 'Master Data TPS')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="font-size: 18px; font-weight: bold; color: #1f2937;">Daftar Tempat Penampungan Sementara (TPS)</h3>
        @if(auth()->user()->hasPermission('tps.create'))
            <a href="{{ route('admin.tps.create') }}" style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px;">
                + Tambah TPS
            </a>
        @endif
    </div>

    @if(session('success'))
        <div style="background: #d1fae5; color: #065f46; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="background: #fee2e2; color: #991b1b; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">{{ session('error') }}</div>
    @endif

    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                <th style="padding: 12px; width: 50px;">No</th>
                <th style="padding: 12px;">Kode / QR</th>
                <th style="padding: 12px;">Nama TPS</th>
                <th style="padding: 12px;">Wilayah</th>
                <th style="padding: 12px;">Jadwal & Interval</th>
                <th style="padding: 12px;">WR Dilayani</th>
                <th style="padding: 12px;">Status</th>
                <th style="padding: 12px; width: 150px; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tpsList as $index => $item)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 12px;">{{ $tpsList->firstItem() + $index }}</td>
                    <td style="padding: 12px;">
                        <strong>{{ $item->kode_tps }}</strong>
                        <br><small style="color:#6b7280; font-family: monospace;">{{ $item->qr_code }}</small>
                    </td>
                    <td style="padding: 12px;">
                        <strong>{{ $item->nama_tps }}</strong>
                        <br><small style="color:#6b7280;">{{ $item->alamat }}</small>
                    </td>
                    <td style="padding: 12px; font-size: 13px;">
                        {{ $item->desa?->desa ?? '-' }}, {{ $item->kecamatan?->kecamatan ?? '-' }}
                    </td>
                    <td style="padding: 12px; font-size: 13px;">
                        {{ $item->jadwal_hari }}<br><small style="color:#6b7280;">Setiap {{ $item->interval_hari }} hari</small>
                    </td>
                    <td style="padding: 12px;">{{ $item->wajib_retribusis_count }} WR</td>
                    <td style="padding: 12px;">
                        @if($item->status_aktif)
                            <span style="background: #d1fae5; color: #065f46; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Aktif</span>
                        @else
                            <span style="background: #f3f4f6; color: #4b5563; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Nonaktif</span>
                        @endif
                    </td>
                    <td style="padding: 12px; text-align: center;">
                        @if(auth()->user()->hasPermission('tps.update'))
                            <a href="{{ route('admin.tps.edit', $item) }}" style="color: #d97706; text-decoration: none; margin-right: 12px; font-weight: 500;">Edit</a>
                        @endif
                        @if(auth()->user()->hasPermission('tps.delete'))
                            <form action="{{ route('admin.tps.destroy', $item) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus TPS ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 500; font-size: 14px;">Hapus</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="padding: 16px; text-align: center; color: #6b7280;">Belum ada master data TPS.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 20px;">{{ $tpsList->links() }}</div>
</div>
@endsection
