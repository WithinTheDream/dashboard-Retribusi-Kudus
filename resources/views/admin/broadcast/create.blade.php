@extends('layouts.admin')

@section('title', 'Buat Broadcast Pengumuman - Retribusi Kudus')
@section('page-title', 'Kirim Pengumuman Push Notification (FCM)')

@section('content')
<div style="display: flex; gap: 24px; flex-wrap: wrap;">
    <!-- Form Siaran Notifikasi (Kiri) -->
    <div style="flex: 2; min-width: 320px; background: white; padding: 28px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;">
        <div style="margin-bottom: 22px; border-bottom: 1px solid #f1f5f9; padding-bottom: 16px;">
            <h3 style="font-size: 18px; font-weight: bold; color: #0f172a; margin: 0 0 6px 0;">Form Pengumuman Baru</h3>
            <p style="color: #64748b; font-size: 13px; margin: 0;">Pesan akan diteruskan oleh Google Firebase Cloud Messaging langsung ke smartphone pengguna target.</p>
        </div>

        @if(isset($errors) && $errors->any())
            <div style="background: #fef2f2; border-left: 4px solid #dc2626; color: #991b1b; padding: 14px 18px; border-radius: 6px; margin-bottom: 20px; font-size: 13px;">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.broadcast.store') }}" method="POST" id="broadcastForm">
            @csrf

            <!-- 1. Target Audiens -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; font-size: 14px; color: #1e293b; margin-bottom: 8px;">
                    Target Audiens Penerima <span style="color: #dc2626;">*</span>
                </label>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px;">
                    <label style="border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;" id="label_semua">
                        <input type="radio" name="target_tipe" value="semua_warga" {{ old('target_tipe', 'semua_warga') == 'semua_warga' ? 'checked' : '' }} onchange="toggleTargetFields()" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Semua Warga</div>
                            <div style="font-size: 11px; color: #64748b;">Seluruh Wajib Retribusi aktif</div>
                        </div>
                    </label>

                    <label style="border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;" id="label_kecamatan">
                        <input type="radio" name="target_tipe" value="kecamatan" {{ old('target_tipe') == 'kecamatan' ? 'checked' : '' }} onchange="toggleTargetFields()" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Per Kecamatan</div>
                            <div style="font-size: 11px; color: #64748b;">Spesifik satu kecamatan</div>
                        </div>
                    </label>

                    <label style="border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;" id="label_desa">
                        <input type="radio" name="target_tipe" value="desa" {{ old('target_tipe') == 'desa' ? 'checked' : '' }} onchange="toggleTargetFields()" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Per Desa</div>
                            <div style="font-size: 11px; color: #64748b;">Spesifik satu kelurahan/desa</div>
                        </div>
                    </label>

                    <label style="border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;" id="label_petugas">
                        <input type="radio" name="target_tipe" value="petugas" {{ old('target_tipe') == 'petugas' ? 'checked' : '' }} onchange="toggleTargetFields()" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Semua Petugas</div>
                            <div style="font-size: 11px; color: #64748b;">Armada pengangkut sampah</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Dropdown Filter Kecamatan (Kondisional) -->
            <div id="field_kecamatan" style="display: none; margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; font-size: 14px; color: #1e293b; margin-bottom: 8px;">
                    Pilih Kecamatan Target <span style="color: #dc2626;">*</span>
                </label>
                <select name="target_kecamatan" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: white;">
                    <option value="">-- Pilih Kecamatan di Kudus --</option>
                    @foreach($kecamatans as $kec)
                        <option value="{{ $kec->nama_kecamatan }}" {{ old('target_kecamatan') == $kec->nama_kecamatan ? 'selected' : '' }}>
                            Kecamatan {{ $kec->nama_kecamatan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Dropdown Filter Desa (Kondisional) -->
            <div id="field_desa" style="display: none; margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; font-size: 14px; color: #1e293b; margin-bottom: 8px;">
                    Pilih Desa / Kelurahan Target <span style="color: #dc2626;">*</span>
                </label>
                <select name="target_desa" style="width: 100%; padding: 10px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: white;">
                    <option value="">-- Pilih Desa / Kelurahan --</option>
                    @foreach($desas as $desa)
                        <option value="{{ $desa->nama_desa }}" {{ old('target_desa') == $desa->nama_desa ? 'selected' : '' }}>
                            Desa {{ $desa->nama_desa }} (Kec. {{ $desa->kecamatan?->nama_kecamatan ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 2. Judul Notifikasi -->
            <div style="margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label style="font-weight: 600; font-size: 14px; color: #1e293b;">
                        Judul Pengumuman <span style="color: #dc2626;">*</span>
                    </label>
                    <span id="charCountTitle" style="font-size: 12px; color: #94a3b8;">0/100</span>
                </div>
                <input type="text" name="judul" id="judulInput" value="{{ old('judul') }}" maxlength="100" placeholder="Contoh: Info Jadwal Penjemputan Sampah Libur Nasional" required
                    style="width: 100%; padding: 11px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; color: #0f172a; box-sizing: border-box;"
                    oninput="updatePreview()">
            </div>

            <!-- 3. Isi Pesan -->
            <div style="margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <label style="font-weight: 600; font-size: 14px; color: #1e293b;">
                        Isi Pesan / Pengumuman <span style="color: #dc2626;">*</span>
                    </label>
                    <span id="charCountBody" style="font-size: 12px; color: #94a3b8;">0/500</span>
                </div>
                <textarea name="pesan" id="pesanInput" rows="4" maxlength="500" placeholder="Tuliskan detail pengumuman yang jelas untuk warga..." required
                    style="width: 100%; padding: 12px 14px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; color: #0f172a; line-height: 1.5; box-sizing: border-box;"
                    oninput="updatePreview()">{{ old('pesan') }}</textarea>
            </div>

            <!-- Aksi Tombol -->
            <div style="display: flex; justify-content: flex-end; gap: 12px; align-items: center;">
                <a href="{{ route('admin.broadcast.index') }}" style="color: #64748b; text-decoration: none; font-size: 14px; font-weight: 600; padding: 10px 18px;">
                    Batal
                </a>
                <button type="submit" onclick="return confirm('Kirimkan notifikasi push massal sekarang ke seluruh target yang dipilih?');"
                    style="background: #059669; color: white; border: none; padding: 11px 24px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(5,150,105,0.25);">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    Siarkan Sekarang
                </button>
            </div>
        </form>
    </div>

    <!-- Live Preview Smartphone Mockup (Kanan) -->
    <div style="flex: 1; min-width: 280px; max-width: 380px;">
        <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; margin-bottom: 20px;">
            <h4 style="font-size: 14px; font-weight: bold; color: #0f172a; margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                <span>📱</span> Live Smartphone Preview
            </h4>

            <!-- Mockup Notifikasi Android -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.05);">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <div style="width: 20px; height: 20px; background: #059669; border-radius: 5px; display: flex; align-items: center; justify-content: center; color: white; font-size: 10px; font-weight: bold;">
                            PK
                        </div>
                        <span style="font-size: 11px; font-weight: 600; color: #475569;">Retribusi Sampah Kudus</span>
                    </div>
                    <span style="font-size: 10px; color: #94a3b8;">Baru saja</span>
                </div>

                <div id="previewTitle" style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 3px;">
                    Judul Pengumuman
                </div>
                <div id="previewBody" style="font-size: 12px; color: #475569; line-height: 1.4;">
                    Isi pengumuman yang ditulis oleh admin akan tampil di sini saat ponsel warga menerima push notification.
                </div>
            </div>

            <div style="margin-top: 14px; font-size: 11px; color: #94a3b8; text-align: center;">
                Tampilan preview mendekati notifikasi banner heads-up di perangkat Android warga.
            </div>
        </div>

        <!-- Ringkasan Statistik Device -->
        <div style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <h4 style="font-size: 13px; font-weight: bold; color: #0f172a; margin: 0 0 12px 0;">Estimasi Jangkauan</h4>
            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between; color: #475569;">
                    <span>Total Akun Warga:</span>
                    <strong style="color: #0f172a;">{{ $totalWarga }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; color: #475569;">
                    <span>Total Petugas:</span>
                    <strong style="color: #0f172a;">{{ $totalPetugas }}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; color: #059669; font-weight: 600; padding-top: 8px; border-top: 1px solid #e2e8f0;">
                    <span>Device Siap FCM:</span>
                    <span>{{ $totalDeviceAktif }} HP</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleTargetFields() {
        const tipe = document.querySelector('input[name="target_tipe"]:checked').value;
        document.getElementById('field_kecamatan').style.display = (tipe === 'kecamatan') ? 'block' : 'none';
        document.getElementById('field_desa').style.display = (tipe === 'desa') ? 'block' : 'none';
    }

    function updatePreview() {
        const title = document.getElementById('judulInput').value.trim();
        const body = document.getElementById('pesanInput').value.trim();

        document.getElementById('previewTitle').innerText = title || 'Judul Pengumuman';
        document.getElementById('previewBody').innerText = body || 'Isi pengumuman yang ditulis oleh admin akan tampil di sini saat ponsel warga menerima push notification.';

        document.getElementById('charCountTitle').innerText = title.length + '/100';
        document.getElementById('charCountBody').innerText = body.length + '/500';
    }

    // Run on load
    document.addEventListener('DOMContentLoaded', function() {
        toggleTargetFields();
        updatePreview();
    });
</script>
@endsection
