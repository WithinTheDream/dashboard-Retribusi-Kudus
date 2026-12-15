@extends('layouts.admin')

@section('title', 'Manajemen Role & Hak Akses - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Role & Hak Akses')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Role &amp; Hak Akses Sistem</h1>
        <p class="page-subtitle">Atur matriks permission per peran pengguna untuk mengontrol akses modul dashboard.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('roles.update'))
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">+ Tambah Role Baru</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nama Tampilan</th>
                    <th>Kode Internal</th>
                    <th>Jumlah Pengguna</th>
                    <th>Jumlah Hak Akses</th>
                    <th style="inline-size: 180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $index + 1 }}</td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span class="cell-primary">{{ $item->display_name }}</span>
                                @if($item->is_system)
                                    <span class="badge badge-slate">Sistem</span>
                                @endif
                            </div>
                        </td>
                        <td><code style="background: var(--slate-100); padding: 3px 8px; border-radius: 6px; font-size: 12.5px;">{{ $item->name }}</code></td>
                        <td class="tabular" style="color: var(--text-secondary);">{{ $item->users_count }} User</td>
                        <td class="tabular"><span class="badge badge-emerald">{{ $item->permissions_count }} Akses</span></td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('roles.update'))
                                    <a href="{{ route('admin.roles.edit', $item->id) }}" class="btn btn-sm btn-soft-amber">Edit Akses</a>
                                    @if(!$item->is_system)
                                        <form action="{{ route('admin.roles.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus role ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                        </form>
                                    @endif
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
