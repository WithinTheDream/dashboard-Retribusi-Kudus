@extends('layouts.admin')

@section('title', 'Manajemen Role & Hak Akses - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Role & Hak Akses')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('roles.update');
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Role Sistem</h1>
        <p class="page-subtitle">Atur peran pengguna dan matriks hak akses (RBAC) setiap modul pada portal administrasi.</p>
    </div>
    <div class="page-actions">
        @if($canUpdate)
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
                    @if($canUpdate)
                        <th style="inline-size: 180px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $index + 1 }}</td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <span class="cell-primary">{{ $item->display_name }}</span>
                                @if($item->is_system)
                                    <span class="badge badge-slate">Sistem</span>
                                @endif
                            </div>
                        </td>
                        <td><span class="badge badge-blue">{{ $item->name }}</span></td>
                        <td class="tabular">{{ $item->users_count }} User</td>
                        <td><span class="badge badge-emerald tabular">{{ $item->permissions_count }} Akses</span></td>
                        @if($canUpdate)
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('admin.roles.edit', $item->id) }}" class="btn btn-sm btn-soft-amber">Edit Akses</a>

                                    @if(!$item->is_system)
                                        <form action="{{ route('admin.roles.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus role ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canUpdate ? 6 : 5 }}">
                            <div class="empty-state">Belum ada data role.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
