@extends('layouts.admin')

@section('title', 'Pengaturan Siklus Pengambilan - Retribusi Kudus')
@section('page-title', 'Pengaturan Siklus Pengambilan Sampah')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Siklus Pengambilan Sampah</h1>
        <p class="page-subtitle">Atur interval pengambilan global dan override khusus untuk wilayah TPS tertentu.</p>
    </div>
</div>

<div class="ui-alert ui-alert-success">
    <strong>Konsep Siklus Dinamis:</strong> Status pengambilan sampah dihitung dari waktu terakhir petugas melakukan scan/pencatatan di rumah warga.
    <div style="margin-block-start: 6px; font-size: 12.5px;">
        <strong>Tips Testing Instan:</strong> Ubah satuan ke <code>Menit (Mode Simulasi / Testing)</code> dengan interval misal <strong>2</strong> menit untuk langsung menguji auto-reset status di aplikasi Warga.
    </div>
</div>

@if($errors->any())
    <div class="ui-alert ui-alert-error">
        <strong>Terdapat kesalahan input:</strong>
        <ul>
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('admin.pengaturan.update') }}" method="POST">
    @csrf

    <div class="ui-card">
        <div class="ui-card-head">
            <h2 class="ui-card-title">Pengaturan Siklus Global (Default Kabupaten Kudus)</h2>
            <span class="badge badge-emerald">Global Config</span>
        </div>
        <div class="ui-card-body">
            <div class="form-grid cols-3">
                <div class="form-group">
                    <label class="form-label" for="siklus_nilai">Interval Pengambilan Sampah <span class="req">*</span></label>
                    <input type="number" id="siklus_nilai" name="siklus_pengambilan_nilai" value="{{ old('siklus_pengambilan_nilai', $siklusNilai) }}" min="1" max="365" required class="form-control tabular">
                    <span class="form-hint">Rekomendasi operasional normal: <strong>14</strong> (2 minggu).</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="siklus_satuan">Satuan Siklus (Mode) <span class="req">*</span></label>
                    <select id="siklus_satuan" name="siklus_pengambilan_satuan" required class="form-select">
                        <option value="hari" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'hari' ? 'selected' : '' }}>Hari (Mode Operasional Normal)</option>
                        <option value="menit" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'menit' ? 'selected' : '' }}>Menit (Mode Simulasi / Testing Cepat)</option>
                    </select>
                    <span class="form-hint">Pilih <code>Menit</code> saat mendemokan perubahan siklus secara instan.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="toleransi_hari">Toleransi Terlambat (Hari) <span class="req">*</span></label>
                    <input type="number" id="toleransi_hari" name="toleransi_terlambat_hari" value="{{ old('toleransi_terlambat_hari', $toleransiHari) }}" min="0" max="30" required class="form-control tabular">
                    <span class="form-hint">Melewati batas ini akan ditandai <strong style="color: var(--danger);">Terlambat / Prioritas</strong> di aplikasi petugas.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="ui-card">
        <div class="ui-card-head">
            <div>
                <h2 class="ui-card-title">Kontak & Informasi Layanan Publik (Aplikasi Mobile)</h2>
                <p class="panel-subtitle">Ditampilkan secara otomatis di halaman Pusat Bantuan & FAQ pada aplikasi warga/petugas.</p>
            </div>
            <span class="badge badge-sky">Mobile Sync</span>
        </div>
        <div class="ui-card-body">
            <div class="form-grid cols-2">
                <div class="form-group">
                    <label class="form-label" for="nama_instansi">Nama Instansi / Dinas</label>
                    <input type="text" id="nama_instansi" name="nama_instansi" value="{{ old('nama_instansi', $namaInstansi) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="kontak_wa">Nomor WhatsApp Resmi (Format 628...)</label>
                    <input type="text" id="kontak_wa" name="kontak_wa" value="{{ old('kontak_wa', $kontakWa) }}" placeholder="6281234567890" class="form-control tabular">
                </div>
                <div class="form-group">
                    <label class="form-label" for="kontak_email">Email Pengaduan Resmi</label>
                    <input type="email" id="kontak_email" name="kontak_email" value="{{ old('kontak_email', $kontakEmail) }}" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label" for="jam_operasional">Jam Operasional</label>
                    <input type="text" id="jam_operasional" name="jam_operasional" value="{{ old('jam_operasional', $jamOperasional) }}" class="form-control">
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label" for="alamat_kantor">Alamat Kantor Dinas</label>
                    <input type="text" id="alamat_kantor" name="alamat_kantor" value="{{ old('alamat_kantor', $alamatKantor) }}" class="form-control">
                </div>
            </div>
        </div>
    </div>

    <div class="ui-card">
        <div class="ui-card-head">
            <div>
                <h2 class="ui-card-title">Override Siklus Khusus Per TPS (Opsional)</h2>
                <p class="panel-subtitle">Kosongkan kolom interval jika TPS mengikuti aturan global ({{ $siklusNilai }} {{ $siklusSatuan }}).</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th style="inline-size: 110px;">Kode</th>
                        <th>Nama TPS</th>
                        <th>Kecamatan / Desa</th>
                        <th style="inline-size: 240px;">Siklus Khusus TPS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tpsList as $tps)
                        <tr>
                            <td class="tabular" style="font-weight: 700; color: var(--text-secondary);">{{ $tps->kode_tps }}</td>
                            <td class="cell-primary">{{ $tps->nama_tps }}</td>
                            <td style="color: var(--text-muted);">{{ $tps->desa?->desa ?? '-' }}, Kec. {{ $tps->kecamatan?->kecamatan ?? '-' }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="number" name="tps_interval[{{ $tps->id }}]"
                                           value="{{ old('tps_interval.' . $tps->id, $tps->interval_pengambilan_hari) }}"
                                           placeholder="Global ({{ $siklusNilai }})" min="1" max="365"
                                           class="form-control tabular" style="max-inline-size: 130px; padding-block: 7px;">
                                    <span class="form-hint">hari</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="ui-card-footer" style="justify-content: flex-end;">
            <button type="submit" class="btn btn-primary btn-lg">Simpan Semua Pengaturan</button>
        </div>
    </div>
</form>
@endsection
