@extends('layouts.admin')

@section('title', 'Review & Edit Pengajuan - Retribusi Sampah Kudus')
@section('page-title', 'Review & Edit Pengajuan Retribusi')

@section('content')
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px;">
    <h3 style="font-size: 18px; font-weight: bold; color: #1f2937; margin-bottom: 20px;">Form Review & Edit Pengajuan</h3>

    <form action="{{ route('admin.pengajuan.update', $pengajuan) }}" method="POST">
        @csrf
        @method('PUT')

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nomor Pengajuan</label>
                <input type="text" name="nomor_pengajuan" value="{{ old('nomor_pengajuan', $pengajuan->nomor_pengajuan) }}" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nomor_pengajuan')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Jenis Retribusi</label>
                <select name="jenis_retribusi_id" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    <option value="">-- Pilih Jenis Retribusi --</option>
                    @foreach($jenisRetribusis as $jenis)
                        <option value="{{ $jenis->id }}" {{ old('jenis_retribusi_id', $pengajuan->jenis_retribusi_id) == $jenis->id ? 'selected' : '' }}>
                            {{ $jenis->kode }} - {{ $jenis->nama }}
                        </option>
                    @endforeach
                </select>
                @error('jenis_retribusi_id')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nama Lengkap Pemohon</label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $pengajuan->nama_lengkap) }}" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nama_lengkap')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">NIK</label>
                <input type="text" name="nik" value="{{ old('nik', $pengajuan->nik) }}" maxlength="16" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nik')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nama Usaha (Opsional)</label>
                <input type="text" name="nama_usaha" value="{{ old('nama_usaha', $pengajuan->nama_usaha) }}" style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('nama_usaha')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Nomor HP</label>
                <input type="text" name="no_hp" value="{{ old('no_hp', $pengajuan->no_hp) }}" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('no_hp')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Kecamatan</label>
                <select name="kecamatan_id" id="kecamatan_id" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    <option value="">-- Pilih Kecamatan --</option>
                    @foreach($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" {{ old('kecamatan_id', $pengajuan->kecamatan_id) == $kecamatan->id ? 'selected' : '' }}>
                            {{ $kecamatan->kecamatan }}
                        </option>
                    @endforeach
                </select>
                @error('kecamatan_id')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Desa</label>
                <select name="desa_id" id="desa_id" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    <option value="">-- Pilih Desa --</option>
                    @foreach($desas as $desa)
                        <option value="{{ $desa->id }}" {{ old('desa_id', $pengajuan->desa_id) == $desa->id ? 'selected' : '' }}>
                            {{ $desa->desa }}
                        </option>
                    @endforeach
                </select>
                @error('desa_id')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="font-weight: bold; margin-bottom: 5px; display: block;">Alamat Lengkap</label>
            <textarea name="alamat" required rows="3" style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">{{ old('alamat', $pengajuan->alamat) }}</textarea>
            @error('alamat')<small style="color: red;">{{ $message }}</small>@enderror
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">RT (3 digit)</label>
                <input type="text" name="rt" value="{{ old('rt', $pengajuan->rt) }}" maxlength="3" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('rt')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">RW (3 digit)</label>
                <input type="text" name="rw" value="{{ old('rw', $pengajuan->rw) }}" maxlength="3" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                @error('rw')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-weight: bold; margin-bottom: 5px; display: block;">Titik Koordinat (Latitude, Longitude)</label>
            @php
                $currentCoord = ($pengajuan->latitude !== null && $pengajuan->longitude !== null)
                    ? $pengajuan->latitude . ', ' . $pengajuan->longitude
                    : '';
            @endphp
            <input type="text" name="koordinat" value="{{ old('koordinat', $currentCoord) }}" required placeholder="Contoh: -6.804825, 110.840660" style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
            @error('latitude')<small style="color: red; display: block;">{{ $message }}</small>@enderror
            @error('longitude')<small style="color: red; display: block;">{{ $message }}</small>@enderror
        </div>

        {{-- Preview Dokumen Identitas (Private Storage — Terlindungi Auth & Permission) --}}
        <div style="margin-bottom: 20px; padding: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
            <h4 style="font-size: 15px; font-weight: bold; margin-bottom: 10px; color: #1e293b;">Dokumen Persyaratan (Private Storage)</h4>
            @if($pengajuan->dokumen->isEmpty())
                <p style="font-size: 13px; color: #64748b;">Tidak ada dokumen yang diunggah.</p>
            @else
                <div style="display: flex; flex-wrap: wrap; gap: 16px;">
                    @foreach($pengajuan->dokumen as $doc)
                        <div style="border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; background: white; width: 240px;">
                            <div style="font-size: 12px; font-weight: bold; color: #334155; margin-bottom: 8px;">
                                {{ $doc->jenis_dokumen }}
                            </div>
                            <a href="{{ route('admin.pengajuan.dokumen', $doc) }}" target="_blank" rel="noopener">
                                <img src="{{ route('admin.pengajuan.dokumen', $doc) }}" alt="Dokumen {{ $doc->jenis_dokumen }}" style="width: 100%; max-height: 150px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0;" onerror="this.style.display='none'">
                                <div style="margin-top: 8px; font-size: 12px; color: #2563eb; font-weight: 600;">
                                    Buka Dokumen ({{ $doc->jenis_dokumen }}) →
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Status Pengajuan</label>
                <select name="status_pengajuan" required style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">
                    @foreach(['menunggu', 'perbaikan', 'survey', 'ditolak', 'disetujui'] as $status)
                        <option value="{{ $status }}" {{ old('status_pengajuan', $pengajuan->status_pengajuan) == $status ? 'selected' : '' }}>
                            {{ ucfirst($status) }}
                        </option>
                    @endforeach
                </select>
                @error('status_pengajuan')<small style="color: red;">{{ $message }}</small>@enderror
            </div>

            <div>
                <label style="font-weight: bold; margin-bottom: 5px; display: block;">Catatan Admin</label>
                <textarea name="catatan_admin" rows="3" style="display: block; width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px;">{{ old('catatan_admin', $pengajuan->catatan_admin) }}</textarea>
                @error('catatan_admin')<small style="color: red;">{{ $message }}</small>@enderror
            </div>
        </div>

        <button type="submit" style="background: #2563eb; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500;">
            Simpan Perubahan
        </button>
        <a href="{{ route('admin.pengajuan.index') }}" style="margin-left: 10px; color: #4b5563; text-decoration: none;">
            Batal
        </a>
    </form>
</div>

{{-- Histori Pengajuan --}}
<div style="background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <h4 style="font-size: 16px; font-weight: bold; color: #1f2937; margin-bottom: 15px;">Riwayat Status Pengajuan</h4>
    @if($pengajuan->histori->isEmpty())
        <p style="font-size: 13px; color: #6b7280;">Belum ada riwayat perubahan status.</p>
    @else
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
            <thead>
                <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
                    <th style="padding: 10px;">Waktu</th>
                    <th style="padding: 10px;">Status</th>
                    <th style="padding: 10px;">Catatan</th>
                    <th style="padding: 10px;">Diproses Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pengajuan->histori as $h)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 10px;">{{ $h->created_at?->format('d M Y H:i') }}</td>
                        <td style="padding: 10px; font-weight: bold;">{{ ucfirst($h->status) }}</td>
                        <td style="padding: 10px;">{{ $h->catatan ?? '-' }}</td>
                        <td style="padding: 10px;">{{ $h->user?->nama_lengkap ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const initialDesaId = @json(old('desa_id', $pengajuan->desa_id));
    document.getElementById('kecamatan_id').addEventListener('change', function() {
        const kecamatanId = this.value;
        const desaSelect = document.getElementById('desa_id');

        desaSelect.innerHTML = '<option value="">Memuat desa...</option>';

        if (!kecamatanId) {
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
            return;
        }

        fetch('{{ route("admin.api.desa-by-kecamatan", ":id") }}'.replace(':id', kecamatanId))
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">-- Pilih Desa --</option>';
                data.forEach(desa => {
                    const selected = String(desa.id) === String(initialDesaId ?? '') ? 'selected' : '';
                    options += `<option value="${desa.id}" ${selected}>${desa.desa}</option>`;
                });
                desaSelect.innerHTML = options;
            })
            .catch(() => {
                desaSelect.innerHTML = '<option value="">Gagal memuat desa</option>';
            });
    });
</script>
@endpush
