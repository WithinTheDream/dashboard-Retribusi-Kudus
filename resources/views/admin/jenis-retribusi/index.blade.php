@extends('layouts.admin')

@section('title', 'Jenis Retribusi - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Jenis Retribusi')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Jenis Objek Retribusi</h1>
        <p class="page-subtitle">Master kategori objek retribusi rumah tangga, pertokoan, dan badan usaha.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('jenis_retribusi.create'))
            <a href="{{ route('admin.jenis-retribusi.create') }}" class="btn btn-primary">+ Tambah Jenis</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th style="inline-size: 150px;">Kode</th>
                    <th>Nama Jenis Retribusi</th>
                    <th style="inline-size: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($jenisRetribusi as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $index + 1 }}</td>
                        <td><span class="badge badge-slate tabular">{{ $item->kode }}</span></td>
                        <td class="cell-primary">{{ $item->nama }}</td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('jenis_retribusi.update'))
                                    <a href="{{ route('admin.jenis-retribusi.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('jenis_retribusi.delete'))
                                    <form action="{{ route('admin.jenis-retribusi.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis retribusi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                                @if(!auth()->user()->hasPermission('jenis_retribusi.update') && !auth()->user()->hasPermission('jenis_retribusi.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <div class="empty-state">Belum ada data jenis retribusi.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
