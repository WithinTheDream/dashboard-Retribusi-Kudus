@extends('layouts.admin')

@section('title', 'Tambah Pengguna - Retribusi Sampah Kudus')
@section('page-title', 'Tambah Pengguna')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Tambah Pengguna Baru</h1>
        <p class="page-subtitle">Buat akun baru dan tetapkan hak akses berdasarkan role sistem.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengguna.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Tambah Pengguna</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pengguna.store') }}" method="POST">
            @csrf

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required class="form-control">
                    @error('username')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required class="form-control">
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">No. HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" required placeholder="Contoh: 08123456789" class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" required class="form-control">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Role <span class="req">*</span></label>
                    <select id="role" name="role" required class="form-select">
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" {{ old('role', 'user') == $r->name ? 'selected' : '' }}>
                                {{ $r->display_name }} ({{ $r->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('role')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pengguna.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
