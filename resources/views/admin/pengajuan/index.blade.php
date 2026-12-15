@extends('layouts.admin')

@section('title', 'Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Pengajuan Wajib Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Pengajuan Wajib Retribusi</h1>
        <p class="page-subtitle">Tinjau, verifikasi, dan setujui pendaftaran objek retribusi baru dari warga atau badan usaha.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('pengajuan.create'))
            <a href="{{ route('admin.pengajuan.create') }}" class="btn btn-primary">+ Tambah Pengajuan</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nomor Pengajuan</th>
                    <th>Pemohon &amp; NIK</th>
                    <th>Nama Usaha</th>
                    <th>Jenis Retribusi</th>
                    <th>Status</th>
                    <th style="inline-size: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengajuans as $index => $item)
                    @php
                        $badgeMap = [
                            'menunggu'  => 'badge-amber',
                            'survey'    => 'badge-blue',
                            'perbaikan' => 'badge-violet',
                            'disetujui' => 'badge-emerald',
                            'ditolak'   => 'badge-red',
                        ];
                        $badgeClass = $badgeMap[$item->status_pengajuan] ?? 'badge-slate';
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $pengajuans->firstItem() + $index }}</td>
                        <td><span class="badge badge-blue tabular">{{ $item->nomor_pengajuan }}</span></td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_lengkap }}</div>
                            <div class="cell-sub tabular">NIK: {{ $item->nik }}</div>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $item->nama_usaha ?? '-' }}</td>
                        <td style="color: var(--text-secondary);">{{ $item->jenisRetribusi->nama ?? '-' }}</td>
                        <td>
                            <span class="badge {{ $badgeClass }}" style="text-transform: capitalize;">{{ $item->status_pengajuan }}</span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="{{ route('admin.pengajuan.show', $item) }}" class="btn btn-sm btn-soft-blue">Lihat</a>
                                @if(auth()->user()->hasPermission('pengajuan.update') || auth()->user()->hasPermission('pengajuan.verify'))
                                    <a href="{{ route('admin.pengajuan.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('pengajuan.delete'))
                                    <form action="{{ route('admin.pengajuan.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengajuan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">Belum ada data pengajuan.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pengajuans->hasPages())
        <div class="pagination-wrap">
            {{ $pengajuans->links() }}
        </div>
    @endif
</div>
@endsection
