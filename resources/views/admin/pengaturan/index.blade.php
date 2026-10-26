@extends('layouts.admin')

@section('title', 'Pengaturan Siklus Pengambilan - Retribusi Kudus')
@section('page-title', 'Pengaturan Siklus Pengambilan Sampah')

@section('content')
<div style="max-width: 1000px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- Info Box: Cara Kerja Siklus & Mode Testing -->
    <div style="background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%); border: 1.5px solid #a7f3d0; border-radius: 12px; padding: 20px;">
        <div style="display: flex; gap: 14px; align-items: flex-start;">
            <div style="background: #059669; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 18px;">
                💡
            </div>
            <div>
                <h4 style="margin: 0 0 6px 0; color: #065f46; font-size: 15px; font-weight: 700;">Konsep Siklus Pengambilan Sampah Warga</h4>
                <p style="margin: 0 0 8px 0; color: #047857; font-size: 13px; line-height: 1.5;">
                    Status pengambilan sampah <strong>tidak di-reset harian</strong>, melainkan dihitung secara dinamis dari tanggal & jam petugas terakhir men-scan/mencatat pengambilan di rumah warga.
                </p>
                <div style="background: rgba(255,255,255,0.7); border-radius: 8px; padding: 10px 14px; font-size: 12px; color: #065f46;">
                    <strong>⚙️ Tips Testing Instan:</strong> Anda dapat mengubah satuan dari <code>Hari</code> menjadi <code>Menit (Testing / Demo)</code> dan set interval misalnya <strong>2 Menit</strong>. Dalam 2 menit setelah dicatat petugas, status di aplikasi Warga akan otomatis berganti dari <em>"Sudah Diambil"</em> menjadi <em>"Menunggu Siklus Berikutnya"</em> tanpa perlu menunggu berhari-hari!
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 18px; border-radius: 8px; font-size: 14px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 18px; border-radius: 8px; font-size: 14px;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.pengaturan.update') }}" method="POST">
        @csrf

        <!-- 1. PENGATURAN GLOBAL -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px;">
            <h3 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px;">
                <span>🌐</span> Pengaturan Siklus Global (Default Kabupaten Kudus)
            </h3>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px;">
                <!-- Interval Nilai -->
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">
                        Interval Pengambilan Sampah
                    </label>
                    <input type="number" name="siklus_pengambilan_nilai" value="{{ old('siklus_pengambilan_nilai', $siklusNilai) }}" min="1" max="365" required
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 8px; font-size: 14px;">
                    <span style="font-size: 12px; color: #6b7280; display: block; margin-top: 4px;">Rekomendasi normal: <strong>14</strong> (2 minggu).</span>
                </div>

                <!-- Satuan Interval -->
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">
                        Satuan Siklus (Mode)
                    </label>
                    <select name="siklus_pengambilan_satuan" required
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 8px; font-size: 14px; background: white;">
                        <option value="hari" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'hari' ? 'selected' : '' }}>
                            🗓️ Hari (Mode Operasional Normal)
                        </option>
                        <option value="menit" {{ old('siklus_pengambilan_satuan', $siklusSatuan) === 'menit' ? 'selected' : '' }}>
                            ⚡ Menit (Mode Simulasi / Testing Cepat)
                        </option>
                    </select>
                    <span style="font-size: 12px; color: #6b7280; display: block; margin-top: 4px;">Pilih <code>Menit</code> saat Anda ingin mendemokan perubahan siklus langsung.</span>
                </div>

                <!-- Batas Toleransi Terlambat -->
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">
                        Toleransi Terlambat (Hari)
                    </label>
                    <input type="number" name="toleransi_terlambat_hari" value="{{ old('toleransi_terlambat_hari', $toleransiHari) }}" min="0" max="30" required
                        style="width: 100%; padding: 10px 14px; border: 1.5px solid #d1d5db; border-radius: 8px; font-size: 14px;">
                    <span style="font-size: 12px; color: #6b7280; display: block; margin-top: 4px;">Jika lewat dari hari toleransi, status di petugas jadi <span style="color: #dc2626; font-weight: 600;">Terlambat / Prioritas</span>.</span>
                </div>
            </div>
        </div>

        <!-- 2. PENGATURAN KHUSUS PER TPS (OVERRIDE) -->
        <div style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 24px;">
            <div style="margin-bottom: 16px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1f2937; margin: 0 0 4px 0; display: flex; align-items: center; gap: 8px;">
                    <span>🏢</span> Override Siklus Khusus TPS Tertentu (Opsional)
                </h3>
                <p style="margin: 0; font-size: 13px; color: #6b7280;">
                    Jika ada wilayah TPS padat penduduk yang pengangkutannya lebih sering (misal: TPS Purwosari di Kota Kudus setiap 7 hari), Anda bisa mengisinya di sini. Kosongkan untuk mengikuti aturan global.
                </p>
            </div>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left;">
                            <th style="padding: 10px 12px; width: 60px;">Kode</th>
                            <th style="padding: 10px 12px;">Nama TPS</th>
                            <th style="padding: 10px 12px;">Kecamatan / Desa</th>
                            <th style="padding: 10px 12px; width: 220px;">Siklus Khusus TPS Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tpsList as $tps)
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 10px 12px; font-weight: 600; color: #475569;">{{ $tps->kode_tps }}</td>
                            <td style="padding: 10px 12px; font-weight: 600; color: #1e293b;">{{ $tps->nama_tps }}</td>
                            <td style="padding: 10px 12px; color: #64748b;">
                                {{ $tps->desa?->desa ?? '-' }}, Kec. {{ $tps->kecamatan?->kecamatan ?? '-' }}
                            </td>
                            <td style="padding: 8px 12px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="number" name="tps_interval[{{ $tps->id }}]"
                                        value="{{ old('tps_interval.'.$tps->id, $tps->interval_pengambilan_hari) }}"
                                        placeholder="Ikuti global ({{ $siklusNilai }})" min="1" max="365"
                                        style="width: 110px; padding: 6px 10px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13px;">
                                    <span style="color: #64748b; font-size: 12px;">hari</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tombol Submit -->
        <div style="display: flex; justify-content: flex-end;">
            <button type="submit" style="background: #059669; color: white; border: none; padding: 12px 28px; border-radius: 8px; font-size: 15px; font-weight: 700; cursor: pointer; box-shadow: 0 2px 6px rgba(5, 150, 105, 0.35);">
                💾 Simpan Pengaturan Siklus
            </button>
        </div>

    </form>
</div>
@endsection
