@extends('layouts.admin')

@section('title', 'Pengaturan Sistem & Kontak Layanan - Retribusi Kudus')
@section('page-title', 'Pengaturan Siklus & Kontak Layanan')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Pengaturan Siklus &amp; Kontak Help Center</h1>
        <p class="page-subtitle">Atur interval pengambilan sampah serta informasi kontak resmi yang tampil pada Pusat Bantuan aplikasi mobile.</p>
    </div>
</div>

<div class="ui-alert ui-alert-success">
    <strong>Aturan Prioritas Siklus:</strong>
    <ol style="margin: 6px 0 0 18px; padding: 0; font-size: 13px;">
        <li><strong>Mode Menit (Simulasi/QA):</strong> Selalu memakai <code>siklus_pengambilan_nilai</code> menit global (override hari TPS diabaikan).</li>
        <li><strong>Mode Hari — Prioritas 1:</strong> Nilai <em>Override Khusus TPS</em> (<code>interval_override_hari</code>) apabila diisi.</li>
        <li><strong>Mode Hari — Prioritas 2:</strong> Nilai <em>Siklus Global</em> pada halaman ini.</li>
        <li><strong>Mode Hari — Prioritas 3 (Fallback):</strong> Nilai bawaan <code>interval_hari</code> pada master TPS atau default 2 hari.</li>
    </ol>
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
            <h2 class="ui-card-title">Pengaturan Siklus Global</h2>
            <span class="badge badge-emerald">Global Config</span>
        </div>
        <div class="ui-card-body">
            <div class="form-grid cols-3">
                <div class="form-group">
                    <label class="form-label" for="siklus_nilai">Interval Pengambilan <span class="req">*</span></label>
                    <input type="number" id="siklus_nilai" name="siklus_pengambilan_nilai" value="{{ old('siklus_pengambilan_nilai', $siklusNilai) }}" min="1" max="365" required class="form-control tabular" {{ $canUpdate ? '' : 'disabled' }}>
                    <span class="form-hint">Contoh operasional: <strong>2</strong> hari atau <strong>14</strong> hari.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="siklus_satuan">Satuan Siklus <span class="req">*</span></label>
                    <select id="siklus_satuan" name="siklus_pengambilan_satuan" required class="form-select" {{ $canUpdate ? '' : 'disabled' }}>
                        <option value="hari" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'hari' ? 'selected' : '' }}>Hari (Operasional Normal)</option>
                        <option value="menit" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'menit' ? 'selected' : '' }}>Menit (Simulasi / Testing Cepat)</option>
                    </select>
                    <span class="form-hint">Gunakan <code>Menit</code> hanya untuk simulasi perubahan siklus cepat.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="toleransi_hari">Toleransi Terlambat (Hari) <span class="req">*</span></label>
                    <input type="number" id="toleransi_hari" name="toleransi_terlambat_hari" value="{{ old('toleransi_terlambat_hari', $toleransiHari) }}" min="0" max="60" required class="form-control tabular" {{ $canUpdate ? '' : 'disabled' }}>
                    <span class="form-hint">Melewati batas ini akan ditandai <strong>Terlambat (Prioritas #1)</strong> pada rute petugas.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="ui-card">
        <div class="ui-card-head">
            <div>
                <h2 class="ui-card-title">Override Siklus Khusus Per TPS (Opsional)</h2>
                <p class="panel-subtitle">Kosongkan kolom override jika TPS mengikuti siklus global ({{ $siklusNilai }} {{ $siklusSatuan }}).</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th style="inline-size: 130px;">Kode TPS</th>
                        <th>Nama TPS</th>
                        <th>Wilayah</th>
                        <th style="inline-size: 140px;">Default TPS</th>
                        <th style="inline-size: 220px;">Override Khusus (Hari)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tpsList as $tps)
                        <tr>
                            <td class="tabular" style="font-weight: 700;">{{ $tps->kode_tps }}</td>
                            <td>{{ $tps->nama_tps }}</td>
                            <td>Desa {{ $tps->desa?->desa ?? '-' }}, Kec. {{ $tps->kecamatan?->kecamatan ?? '-' }}</td>
                            <td class="tabular">{{ $tps->interval_hari }} hari</td>
                            <td>
                                <input
                                    type="number"
                                    name="tps_override[{{ $tps->id }}]"
                                    value="{{ old('tps_override.'.$tps->id, $tps->interval_override_hari) }}"
                                    min="1"
                                    max="365"
                                    placeholder="Ikuti global"
                                    class="form-control tabular"
                                    {{ $canUpdate ? '' : 'disabled' }}
                                >
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 24px;">Belum ada TPS aktif terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="ui-card">
        <div class="ui-card-head">
            <div>
                <h2 class="ui-card-title">Kontak Resmi &amp; Help Center (Aplikasi Mobile)</h2>
                <p class="panel-subtitle">Tersinkronisasi otomatis ke endpoint <code>GET /api/mobile/app-config</code>. Kosongkan WhatsApp/Email jika belum tersedia agar tidak menampilkan kontak fiktif.</p>
            </div>
            <span class="badge badge-blue">Public Config</span>
        </div>
        <div class="ui-card-body">
            <div class="form-grid">
                <div class="form-group col-span-full">
                    <label class="form-label" for="nama_instansi">Nama Instansi / Dinas</label>
                    <input type="text" id="nama_instansi" name="nama_instansi" value="{{ old('nama_instansi', $namaInstansi) }}" maxlength="200" class="form-control" {{ $canUpdate ? '' : 'disabled' }}>
                </div>

                <div class="form-group">
                    <label class="form-label" for="kontak_wa">Nomor WhatsApp Layanan Resmi (Opsional)</label>
                    <input type="text" id="kontak_wa" name="kontak_wa" value="{{ old('kontak_wa', $kontakWa) }}" maxlength="30" placeholder="Contoh: 081234567890 atau 6281234567890" class="form-control tabular" {{ $canUpdate ? '' : 'disabled' }}>
                    <span class="form-hint">Awalan <code>08</code> otomatis dinormalisasi ke <code>628</code>. Kosongkan untuk menyembunyikan tombol WhatsApp di aplikasi.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="kontak_email">Email Pengaduan Resmi (Opsional)</label>
                    <input type="email" id="kontak_email" name="kontak_email" value="{{ old('kontak_email', $kontakEmail) }}" maxlength="120" placeholder="Contoh: retribusi.pkplh@kuduskab.go.id" class="form-control" {{ $canUpdate ? '' : 'disabled' }}>
                    <span class="form-hint">Kosongkan untuk menyembunyikan kontak email di aplikasi mobile.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="alamat_kantor">Alamat Kantor Layanan</label>
                    <input type="text" id="alamat_kantor" name="alamat_kantor" value="{{ old('alamat_kantor', $alamatKantor) }}" maxlength="255" class="form-control" {{ $canUpdate ? '' : 'disabled' }}>
                </div>

                <div class="form-group">
                    <label class="form-label" for="jam_operasional">Jam Operasional Pelayanan</label>
                    <input type="text" id="jam_operasional" name="jam_operasional" value="{{ old('jam_operasional', $jamOperasional) }}" maxlength="120" class="form-control" {{ $canUpdate ? '' : 'disabled' }}>
                </div>
            </div>
        </div>
    </div>

    @if($canUpdate)
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
            <button type="submit" class="btn btn-primary">Simpan Pengaturan Sistem</button>
        </div>
    @endif
</form>
@endsection
