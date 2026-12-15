@extends('layouts.admin')

@section('title', 'Pengguna - Retribusi Sampah Kudus')
@section('page-title', 'Kelola Pengguna')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Daftar Pengguna Sistem</h1>
        <p class="page-subtitle">Kelola akun administrator, dinas, bendahara, pimpinan, petugas, dan warga terdaftar.</p>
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
                    <th>Nama Lengkap &amp; Username</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Role</th>
                    <th style="inline-size: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penggunas as $index => $item)
                    <tr>
                        <td class="tabular" style="color: var(--text-muted);">{{ ($penggunas->currentPage() - 1) * $penggunas->perPage() + $index + 1 }}</td>
                        <td>
                            <div class="cell-primary">{{ $item->nama_lengkap }}</div>
                            <div class="cell-sub"><code>{{ $item->username }}</code></div>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $item->email }}</td>
                        <td class="tabular" style="color: var(--text-muted);">{{ $item->no_hp }}</td>
                        <td>
                            <span class="badge badge-violet" style="text-transform: capitalize;">
                                {{ $item->roleRelation?->display_name ?? ucfirst($item->role) }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                @if(auth()->user()->hasPermission('users.update'))
                                    <a href="{{ route('admin.pengguna.edit', $item) }}" class="btn btn-sm btn-soft-amber">Edit</a>
                                @endif
                                @if(auth()->user()->hasPermission('users.delete'))
                                    <form action="{{ route('admin.pengguna.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endif
                                @if(!auth()->user()->hasPermission('users.update') && !auth()->user()->hasPermission('users.delete'))
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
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
