@extends('layouts.admin')

@section('title', 'Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Daftar Pengajuan Wajib Retribusi')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="font-size: 18px; font-weight: bold; color: #1f2937;">Daftar Pengajuan</h3>

        @if(auth()->user()->hasPermission('pengajuan.create'))
            <a href="{{ route('admin.pengajuan.create') }}" style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px;">
                + Tambah Pengajuan
            </a>
        @endif
    </div>

    @if(session('success'))
        <div style="background: #d1fae5; color: #065f46; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fee2e2; color: #991b1b; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
            {{ session('error') }}
        </div>
    @endif

    <table style="width: 100%; border-collapse: collapse; text-align: left;">
        <thead>
            <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                <th style="padding: 12px; width: 60px;">No</th>
                <th style="padding: 12px;">No Pengajuan</th>
                <th style="padding: 12px;">Nama Pemohon</th>
                <th style="padding: 12px;">Wilayah</th>
                <th style="padding: 12px;">Jenis Retribusi</th>
                <th style="padding: 12px;">Dokumen</th>
                <th style="padding: 12px;">Status</th>
                <th style="padding: 12px; width: 160px; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pengajuans as $index => $item)
                @php
                    $badgeStyles = [
                        'menunggu' => 'background: #fef3c7; color: #92400e;',
                        'survey' => 'background: #dbeafe; color: #1e40af;',
                        'perbaikan' => 'background: #ffedd5; color: #9a3412;',
                        'disetujui' => 'background: #d1fae5; color: #065f46;',
                        'ditolak' => 'background: #fee2e2; color: #991b1b;',
                    ];
                    $badgeStyle = $badgeStyles[$item->status_pengajuan] ?? 'background: #f3f4f6; color: #374151;';
                @endphp
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 12px;">{{ $pengajuans->firstItem() + $index }}</td>
                    <td style="padding: 12px; font-weight: bold;">{{ $item->nomor_pengajuan }}</td>
                    <td style="padding: 12px;">{{ $item->nama_lengkap }}</td>
                    <td style="padding: 12px; font-size: 13px;">
                        {{ $item->desa?->desa ?? '-' }}, {{ $item->kecamatan?->kecamatan ?? '-' }}
                        <br><small style="color:#6b7280;">RT {{ $item->rt }} / RW {{ $item->rw }}</small>
                    </td>
                    <td style="padding: 12px;">{{ $item->jenisRetribusi?->nama ?? '-' }}</td>
                    <td style="padding: 12px; font-size: 13px;">
                        @if($item->dokumen->isNotEmpty())
                            {{ $item->dokumen->count() }} berkas
                        @else
                            <span style="color:#9ca3af;">Tidak ada</span>
                        @endif
                    </td>
                    <td style="padding: 12px;">
                        <span style="{{ $badgeStyle }} padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;">
                            {{ ucfirst($item->status_pengajuan) }}
                        </span>
                    </td>
                    <td style="padding: 12px; text-align: center;">
                        @if(auth()->user()->hasPermission('pengajuan.update') || auth()->user()->hasPermission('pengajuan.verify'))
                            <a href="{{ route('admin.pengajuan.edit', $item) }}" style="color: #d97706; text-decoration: none; margin-right: 12px; font-weight: 500;">
                                Review / Edit
                            </a>
                        @endif

                        @if(auth()->user()->hasPermission('pengajuan.delete'))
                            <form action="{{ route('admin.pengajuan.destroy', $item) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus pengajuan ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: none; border: none; color: #dc2626; cursor: pointer; font-weight: 500; font-size: 14px;">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="padding: 16px; text-align: center; color: #6b7280;">Belum ada data pengajuan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 20px;">
        {{ $pengajuans->links() }}
    </div>
</div>
@endsection
