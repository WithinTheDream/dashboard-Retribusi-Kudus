@extends('layouts.admin')

@section('title', 'Audit Log - Retribusi Sampah Kudus')
@section('page-title', 'Audit Log Sistem')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Riwayat Audit Aktivitas Sensitif</h1>
        <p class="page-subtitle">Pencatatan otomatis aktivitas sistem ditampilkan dalam zona waktu <strong>WIB (Asia/Jakarta)</strong>.</p>
    </div>
</div>

<!-- Filter Modul -->
<form action="{{ route('admin.audit-logs.index') }}" method="GET" class="filter-bar">
    <div class="filter-field compact">
        <label class="form-label" for="module">Filter Modul</label>
        <select id="module" name="module" class="form-select">
            <option value="">Semua Modul</option>
            @foreach($modules as $m)
                <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
        @if(!empty($module))
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="ui-card">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Daftar Log Audit</h2>
        <span class="badge badge-slate">Zona Waktu: WIB (UTC+7)</span>
    </div>

    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Pengguna</th>
                    <th>Modul</th>
                    <th>Aksi</th>
                    <th>IP Address</th>
                    <th>Detail Perubahan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $waktuWib = $log->created_at
                            ? $log->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB'
                            : '-';
                        $actionTone = match (true) {
                            str_contains((string) $log->action, 'delete') || str_contains((string) $log->action, 'cancel') => 'badge-red',
                            str_contains((string) $log->action, 'verify') || str_contains((string) $log->action, 'create') => 'badge-emerald',
                            str_contains((string) $log->action, 'update') => 'badge-amber',
                            default => 'badge-blue',
                        };
                    @endphp
                    <tr>
                        <td class="tabular" style="white-space: nowrap; color: var(--text-secondary); font-weight: 600;">
                            {{ $waktuWib }}
                        </td>
                        <td class="cell-primary">{{ $log->user?->nama_lengkap ?? 'Sistem' }}</td>
                        <td><span class="badge badge-slate">{{ ucfirst($log->module ?? '-') }}</span></td>
                        <td><span class="badge {{ $actionTone }}">{{ $log->action }}</span></td>
                        <td class="tabular" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; color: var(--text-muted);">
                            {{ $log->ip_address ?? '-' }}
                        </td>
                        <td style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px; max-inline-size: 380px; overflow-wrap: anywhere; color: var(--text-secondary);">
                            {{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">Belum ada log audit yang tercatat.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="pagination-wrap">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
