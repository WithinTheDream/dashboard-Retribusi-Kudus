@extends('layouts.admin')

@section('title', 'Kelola Petugas Lapangan - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Petugas Lapangan')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Petugas &amp; Penugasan Wilayah</h1>
        <p class="page-subtitle">Kelola akun petugas lapangan serta wilayah penagihan dan pengangkutan sampah (Kecamatan, Desa, RW).</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('petugas.create'))
            <a href="{{ route('admin.petugas.create') }}" class="btn btn-primary">+ Tambah Petugas &amp; Wilayah</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Petugas</th>
                    <th>Kontak &amp; Akun</th>
                    <th>Wilayah Penugasan</th>
                    <th style="inline-size: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($petugasList as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $petugasList->firstItem() + $index }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_lengkap }}</div>
                            <div style="margin-block-start: 4px;"><span class="badge badge-emerald">Petugas Lapangan</span></div>
                        </td>
                        <td>
                            <div class="cell-primary" style="font-size: 13px;"><code>{{ $item->username }}</code></div>
                            <div class="cell-sub">{{ $item->email }}</div>
                            <div class="cell-sub tabular">{{ $item->no_hp ?? '-' }}</div>
                        </td>
                        <td>
                            @if($item->penugasanWilayahs && $item->penugasanWilayahs->count() > 0)
                                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                    @foreach($item->penugasanWilayahs as $penugasan)
                                        <span class="badge badge-blue">
                                            Kec. {{ $penugasan->kecamatan?->kecamatan ?? '-' }}
                                            @if($penugasan->desa)
                                                &bull; Desa {{ $penugasan->desa->desa }}
                                            @else
                                                &bull; Seluruh Desa
                                            @endif
                                            @if($penugasan->rw)
                                                (RW {{ $penugasan->rw }})
                                            @elseif($penugasan->desa)
                                                (Semua RW)
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="badge badge-red">Belum Diberi Penugasan</span>
                            @endif
                        </td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('petugas.update'))
                                    <a href="{{ route('admin.petugas.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('petugas.delete'))
                                    <form action="{{ route('admin.petugas.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus petugas ini beserta seluruh penugasan wilayahnya?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                                @if(!auth()->user()->hasPermission('petugas.update') && !auth()->user()->hasPermission('petugas.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">Belum ada data petugas lapangan.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($petugasList->hasPages())
        <div class="pagination-wrap">
            {{ $petugasList->links() }}
        </div>
    @endif
</div>
@endsection
