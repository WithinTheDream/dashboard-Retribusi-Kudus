@extends('layouts.admin')

@section('title', 'Edit Pengguna - Retribusi Sampah Kudus')
@section('page-title', 'Edit Pengguna')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Edit Pengguna: {{ $pengguna->nama_lengkap }}</h1>
        <p class="page-subtitle">Perbarui informasi akun, kata sandi, atau role pengguna.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('admin.pengguna.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    </div>
</div>

<div class="ui-card" style="max-inline-size: 780px;">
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
                    <label class="form-label" for="no_hp">No HP <span class="req">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $pengguna->no_hp) }}" required class="form-control tabular">
                    @error('no_hp')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password Baru (Opsional)</label>
                    <input type="password" id="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah" class="form-control">
                    @error('password')<span class="form-error">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="role_id">Role <span class="req">*</span></label>
                    <select id="role_id" name="role_id" required class="form-select">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ old('role_id', $pengguna->role_id) == $role->id ? 'selected' : '' }}>
                                {{ $role->display_name }} ({{ $role->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')<span class="form-error">{{ $message }}</span>@enderror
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
