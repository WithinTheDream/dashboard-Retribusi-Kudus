@extends('layouts.admin')

@section('title', 'Audit Log - Retribusi Sampah Kudus')
@section('page-title', 'Audit Log Sistem')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h3 style="font-size: 18px; font-weight: bold; color: #1f2937;">Riwayat Audit Aktivitas Sensitif</h3>
        <form action="{{ route('admin.audit-logs.index') }}" method="GET" style="display: flex; gap: 8px;">
            <select name="module" style="padding: 8px; border: 1px solid #d1d5db; border-radius: 6px;">
                <option value="">Semua Modul</option>
                @foreach($modules as $m)
                    <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
                @endforeach
            </select>
            <button type="submit" style="background: #2563eb; color: white; padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer;">Filter</button>
        </form>
    </div>

    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
        <thead>
            <tr style="background: #f9fafb; border-bottom: 2px solid #e5e7eb;">
                <th style="padding: 10px;">Waktu</th>
                <th style="padding: 10px;">Pengguna</th>
                <th style="padding: 10px;">Modul</th>
                <th style="padding: 10px;">Aksi</th>
                <th style="padding: 10px;">IP</th>
                <th style="padding: 10px;">Detail Perubahan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px; white-space: nowrap;">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td style="padding: 10px;">{{ $log->user?->nama_lengkap ?? 'Sistem' }}</td>
                    <td style="padding: 10px;">{{ $log->module }}</td>
                    <td style="padding: 10px; font-weight: 600;">{{ $log->action }}</td>
                    <td style="padding: 10px; font-family: monospace;">{{ $log->ip_address ?? '-' }}</td>
                    <td style="padding: 10px; font-family: monospace; font-size: 11px; max-width: 360px; overflow-wrap: anywhere;">
                        {{ $log->new_values ? json_encode($log->new_values) : '-' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="padding: 16px; text-align: center; color: #6b7280;">Belum ada log audit.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 20px;">{{ $logs->links() }}</div>
</div>
@endsection
