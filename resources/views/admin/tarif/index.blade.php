@extends('layouts.admin')

@section('title', 'Data Tarif - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Tarif Retribusi')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3 style="font-size: 18px; font-weight: bold; color: #1f2937;">Daftar Tarif Berdasarkan Jenis Objek</h3>
        @if(auth()->user()->hasPermission('tarif.create'))
        <a href="{{ route('admin.tarif.create') }}" style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 14px;">
            + Tambah Tarif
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
                <th style="padding: 12px;">Jenis Retribusi</th>
                <th style="padding: 12px;">Nominal (Rp)</th>
                <th style="padding: 12px;">Satuan</th>
                <th style="padding: 12px;">Periode</th>
                <th style="padding: 12px;">Status</th>
                <th style="padding: 12px; width: 160px; text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tarifs as $index => $item)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 12px;">{{ $tarifs->firstItem() + $index }}</td>
                    <td style="padding: 12px; font-weight: bold;">
                        {{ $item->jenisRetribusi ? ($item->jenisRetribusi->kode . ' - ' . $item->jenisRetribusi->nama) : 'Tidak diketahui' }}
                    </td>
                    <td style="padding: 12px; color: #059669; font-weight: bold;">
                        Rp {{ number_format($item->nominal, 0, ',', '.') }}
                    </td>
                    <td style="padding: 12px;">{{ $item->satuan }}</td>
                    <td style="padding: 12px;">{{ $item->periode }}</td>
                    <td style="padding: 12px;">
                        @if($item->is_aktif)
                            <span style="background: #d1fae5; color: #065f46; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">Aktif</span>
                        @else
                            <span style="background: #f3f4f6; color: #4b5563; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">Nonaktif</span>
                        @endif
                    </td>
                    <td style="padding: 12px; text-align: center;">
                        @if(auth()->user()->hasPermission('tarif.update'))
                        <a href="{{ route('admin.tarif.edit', $item) }}" style="color: #d97706; text-decoration: none; margin-right: 12px; font-weight: 500;">
                            Edit
                        </a>
                        @endif

                        @if(auth()->user()->hasPermission('tarif.delete'))
                        <form action="{{ route('admin.tarif.destroy', $item) }}" method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus tarif ini?');">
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
                    <td colspan="7" style="padding: 16px; text-align: center; color: #6b7280;">Belum ada data tarif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 20px;">
        {{ $tarifs->links() }}
    </div>
</div>
@endsection
