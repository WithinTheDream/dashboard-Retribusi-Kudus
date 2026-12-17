@extends('layouts.admin')

@section('title', 'Monitoring Pengambilan Sampah - Retribusi Sampah Kudus')
@section('page-title', 'Monitoring Pengambilan Sampah')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <h3 style="font-size: 18px; font-weight: bold; color: #1f2937; margin-bottom: 16px;">Riwayat & Status Pengambilan Sampah</h3>

    <form action="{{ route('admin.pengambilan.index') }}" method="GET" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb;">
        <div>
            <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Tanggal</label>
            <input type="date" name="tanggal" value="{{ $validated['tanggal'] ?? '' }}" style="padding: 8px; border: 1px solid #d1d5db; border-radius: 6px;">
        </div>
        <div>
            <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Tipe Target</label>
            <select name="tipe_target" style="padding: 8px; border: 1px solid #d1d5db; border-radius: 6px;">
                <option value="">Semua</option>
                <option value="warga" {{ ($validated['tipe_target'] ?? '') === 'warga' ? 'selected' : '' }}>Rumah Warga</option>
                <option value="tps" {{ ($validated['tipe_target'] ?? '') === 'tps' ? 'selected' : '' }}>TPS</option>
            </select>
        </div>
        <div>
            <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">TPS</label>
            <select name="tps_id" style="padding: 8px; border: 1px solid #d1d5db; border-radius: 6px;">
                <option value="">Semua TPS</option>
                @foreach($tpsList as $tps)
                    <option value="{{ $tps->id }}" {{ ($validated['tps_id'] ?? '') == $tps->id ? 'selected' : '' }}>{{ $tps->nama_tps }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" style="background: #2563eb; color: white; padding: 9px 18px; border: none; border-radius: 6px; cursor: pointer;">Filter</button>
        <a href="{{ route('admin.pengambilan.index') }}" style="padding: 9px 12px; color: #4b5563; text-decoration: none;">Reset</a>
    </form>

    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
        <thead>
            <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                <th style="padding: 10px; width: 50px;">No</th>
                <th style="padding: 10px;">Waktu</th>
                <th style="padding: 10px;">Target</th>
                <th style="padding: 10px;">Lokasi</th>
                <th style="padding: 10px;">Volume</th>
                <th style="padding: 10px;">Verifikasi</th>
                <th style="padding: 10px;">Petugas</th>
                <th style="padding: 10px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pengambilans as $index => $item)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px;">{{ $pengambilans->firstItem() + $index }}</td>
                    <td style="padding: 10px;">{{ $item->waktu_pengambilan?->format('d/m/Y H:i') }}</td>
                    <td style="padding: 10px;">
                        <span style="background: {{ $item->tipe_target === 'tps' ? '#dbeafe' : '#d1fae5' }}; color: {{ $item->tipe_target === 'tps' ? '#1e40af' : '#065f46' }}; padding: 3px 8px; border-radius: 4px; font-weight: 600;">
                            {{ strtoupper($item->tipe_target) }}
                        </span>
                    </td>
                    <td style="padding: 10px;">
                        @if($item->tipe_target === 'warga')
                            <strong>{{ $item->wajibRetribusi?->nama_lengkap ?? '-' }}</strong>
                            <br><small style="color:#6b7280;">Desa {{ $item->wajibRetribusi?->desa?->desa ?? '-' }}</small>
                        @else
                            <strong>{{ $item->tps?->nama_tps ?? '-' }}</strong>
                            <br><small style="color:#6b7280;">Desa {{ $item->tps?->desa?->desa ?? '-' }}</small>
                        @endif
                    </td>
                    <td style="padding: 10px; text-transform: capitalize;">{{ str_replace('_', ' ', $item->volume_sampah) }}</td>
                    <td style="padding: 10px;">{{ strtoupper($item->metode_verifikasi) }}</td>
                    <td style="padding: 10px;">{{ $item->petugas?->nama_lengkap ?? '-' }}</td>
                    <td style="padding: 10px;">
                        <span style="background: #d1fae5; color: #065f46; padding: 3px 8px; border-radius: 4px;">{{ ucfirst($item->status_pengambilan) }}</span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="padding: 16px; text-align: center; color: #6b7280;">Belum ada catatan pengambilan sampah.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 20px;">{{ $pengambilans->links() }}</div>
</div>
@endsection
