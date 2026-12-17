@extends('layouts.admin')

@section('title', 'Pengguna - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Pengguna')

@section('content')
@php
    $canUpdate = auth()->user()->hasPermission('users.update');
    $canDelete = auth()->user()->hasPermission('users.delete');
    $showActions = $canUpdate || $canDelete;
@endphp

<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Pengguna Sistem</h1>
        <p class="page-subtitle">Kelola akun operator portal admin, bendahara, pimpinan, petugas, dan warga terdaftar.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->hasPermission('users.create'))
            <a href="{{ route('admin.pengguna.create') }}" class="btn btn-primary">+ Tambah Pengguna</a>
        @endif
    </div>
</div>

<div class="ui-card">
    <div class="table-wrap">
        <table class="ui-table">
            <thead>
                <tr>
                    <th style="inline-size: 56px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>No HP</th>
                    <th>Role</th>
                    @if($showActions)
                        <th style="inline-size: 170px;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($penggunas as $index => $item)
                    @php
                        $isProtectedSuperAdmin = $item->isSuperAdmin() && !auth()->user()->isSuperAdmin();
                    @endphp
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ $penggunas->firstItem() + $index }}</td>
                        <td class="cell-primary">{{ $item->nama_lengkap }}</td>
                        <td><span class="badge badge-slate">{{ $item->username }}</span></td>
                        <td style="color: var(--text-secondary);">{{ $item->email }}</td>
                        <td class="tabular" style="color: var(--text-secondary);">{{ $item->no_hp }}</td>
                        <td>
                            <span class="badge badge-violet">
                                {{ $item->roleRelation?->display_name ?? ucfirst($item->role) }}
                            </span>
                        </td>
                        @if($showActions)
                            <td>
                                <div class="table-actions">
                                    @if(!$isProtectedSuperAdmin)
                                        @if($canUpdate)
                                            <a href="{{ route('admin.pengguna.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                        @endif
                                        @if($canDelete && $item->id !== auth()->id())
                                            <form action="{{ route('admin.pengguna.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="badge badge-slate">Dilindungi</span>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $showActions ? 7 : 6 }}">
                            <div class="empty-state">Belum ada data pengguna.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($penggunas->hasPages())
        <div class="pagination-wrap">
            {{ $penggunas->links() }}
        </div>
    @endif
</div>
@endsection
