@extends('layouts.admin')

@section('title', 'Pengaturan Siklus Pengambilan - Retribusi Kudus')
@section('page-title', 'Pengaturan Siklus Pengambilan Sampah')

@section('content')
<div class="page-head">
    <div class="page-head-copy">
        <h1 class="page-title">Siklus Pengambilan Sampah</h1>
        <p class="page-subtitle">Atur interval pengambilan global dan override eksplisit khusus untuk TPS tertentu.</p>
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

    @if($canUpdate)
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px;">
            <button type="submit" class="btn btn-primary">Simpan Pengaturan Siklus</button>
        </div>
    @endif
</form>
@endsection
