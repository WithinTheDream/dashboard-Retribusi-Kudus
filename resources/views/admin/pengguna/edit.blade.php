@extends('layouts.admin')

@section('title', 'Edit Pengguna - Retribusi Sampah Kudus')
@section('page-title', 'Edit Pengguna')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Pengguna: {{ $pengguna->nama_lengkap }}</h1>
        <p class="page-subtitle">Perbarui informasi profil, password, atau penugasan role akun pengguna.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengguna.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 820px;">
    <div class="ui-card-head">
        <h2 class="ui-card-title">Form Edit Pengguna</h2>
    </div>
    <div class="ui-card-body">
        <form action="{{ route('admin.pengguna.update', $pengguna) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $pengguna->nama_lengkap) }}" required class="form-control">
                    @error('nama_lengkap')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Username <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username', $pengguna->username) }}" required class="form-control">
                    @error('username')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $pengguna->email) }}" required class="form-control">
                    @error('email')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="no_hp">No. HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $pengguna->no_hp) }}" required class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password Baru (Opsional)</label>
                    <input type="password" id="password" name="password" placeholder="Kosongkan jika tidak diubah" class="form-control">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Role <span class="req">*</span></label>
                    <select id="role" name="role" required class="form-select">
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" {{ old('role', $pengguna->role) == $r->name ? 'selected' : '' }}>
                                {{ $r->display_name }} ({{ $r->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('role')<span class="form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('admin.pengguna.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Update Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
