# 10 — Pengujian Integrasi End-to-End Lintas Platform (9 Skenario Bisnis)

Dokumen ini berisi **9 skenario bisnis lengkap dari awal sampai akhir** yang melintasi **Web Admin**, **Flutter Warga**, dan **Flutter Petugas** secara berurutan.

> [!IMPORTANT]
> Sebelum menjalankan rangkaian 9 skenario ini pada **Phase 15**, disarankan mengembalikan database testing ke snapshot baseline (`Copy-Item database\database.testing.baseline.sqlite database\database.sqlite -Force`) agar seluruh data deterministik dan bebas sisa pengujian sebelumnya.

---

### TC-E2E-01 — Scenario 1: Siklus Warga Baru (Registrasi → Pengajuan → Review KTP → WR Aktif → Generate Tagihan)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End)
- **Role:** Guest → `e2e_warga01` (baru) → `qa_admindinas` → `qa_petugas_a`
- **Platform:** Flutter Warga → Web Admin → Flutter Warga & Flutter Petugas
- **Precondition:** Snapshot baseline aktif, server Laravel berjalan.
- **Test Data:** Username `e2e_warga01`, Email `e2e.warga01@retribusikudus.test`, No HP `081300001001`, Password `Password123!`, NIK `3319000000001001`, Jenis `RT`, Kec. `Bae`, Desa `Dersalam`, RT `004`, RW `2`, Foto KTP dummy valid.
- **Lokasi Menu:** Berurutan lintas 3 platform.

**Langkah pengujian:**
1. **[Flutter Warga — Guest]** Buka `RegisterScreen`, daftarkan `e2e_warga01` dengan No HP wajib terisi → berhasil `201`.
2. **[Flutter Warga — `e2e_warga01`]** Login → buka `PengajuanScreen` → pastikan tidak ada field NPWP/NIB → isi data di atas (RW ketik `2`), pilih titik lokasi peta, unggah foto KTP valid, klik **Kirim Pengajuan** → Beranda langsung refresh menampilkan status `Menunggu`.
3. **[Web Admin — `qa_admindinas`]** Login → buka `/admin/pengajuan` → klik Review pada pengajuan `e2e_warga01` → klik preview dokumen KTP (harus tampil `200 OK`) → ubah status menjadi **Disetujui** dengan catatan `Disetujui E2E`, klik **Simpan**.
4. **[Web Admin — `qa_admindinas`]** Buka `/admin/wajib-retribusi`: verifikasi WR baru tercipta atomik dengan `rw = '002'`, `qr_code = 'WRQR-...'`, dan `status_aktif = true`.
5. **[Web Admin — `qa_admindinas`]** Buka `/admin/tagihan` → jalankan Generate Tagihan Massal untuk Bulan `11` Tahun `2026`.
6. **[Flutter Warga — `e2e_warga01`]** Refresh Beranda & Tab Tagihan → pastikan profil WR aktif, QR Code tampil, dan tagihan Bulan `11/2026` Rp 15.000 (`belum_bayar`) muncul.
7. **[Flutter Petugas — `qa_petugas_a`]** Refresh Daftar Tagihan wilayah Bae → pastikan tagihan `e2e_warga01` Bulan `11/2026` Rp 15.000 muncul siap ditagih!

**Expected Result:**
- Seluruh siklus dari pendaftaran akun hingga tagihan siap ditagih berjalan mulus tanpa satu pun error atau ketidakkonsistenan data antar platform.

**Backend Verification:**
- SQL read-only:
  ```sql
  SELECT w.kode, w.rw, w.qr_code, t.nomor_tagihan, t.nominal, t.status
  FROM wajib_retribusis w JOIN tagihans t ON t.wajib_retribusi_id = w.id
  WHERE w.nik = '3319000000001001';
  ```

**Postcondition / Cleanup:** Biarkan tagihan `e2e_warga01` untuk dipakai pada `TC-E2E-02`!
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-02 — Scenario 2: Pembayaran Tunai Online → Riwayat Warga → Setoran → Verifikasi Bendahara → Laporan
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End)
- **Role:** `qa_petugas_a` → `e2e_warga01` → `qa_bendahara`
- **Platform:** Flutter Petugas → Flutter Warga → Web Admin
- **Precondition:** Tagihan `e2e_warga01` Bulan `11/2026` (Rp 15.000) dari `TC-E2E-01` berstatus `belum_bayar`.
- **Test Data:** Tagihan Bulan `11/2026` milik `e2e_warga01`.
- **Lokasi Menu:** Flutter Petugas Tagihan & Rekap → Flutter Warga Riwayat → Web Admin Setoran & Laporan.

**Langkah pengujian:**
1. **[Flutter Petugas — `qa_petugas_a`]** Dalam kondisi online, buka detail tagihan `e2e_warga01` (Rp 15.000), tekan **Bayar Tunai** dan konfirmasi.
2. **[Flutter Warga — `e2e_warga01`]** Pull-to-refresh → tagihan hilang dari `Belum Bayar` dan tampil di **Riwayat Pembayaran** (`tunai`, Rp 15.000).
3. **[Flutter Petugas — `qa_petugas_a`]** Buka tab **Rekap Setoran** → pastikan transaksi `e2e_warga01` (Rp 15.000) dan transaksi kemarin `BYR-QA-KEMARIN-0003` (Rp 15.000) tampil dalam rincian → klik **Ajukan Setoran**.
4. **[Web Admin — `qa_bendahara`]** Login → buka `/admin/setoran` → klik Detail setoran baru berstatus `Menunggu` → periksa rincian dan total uang → klik **Terima / Setujui**.
5. **[Web Admin — `qa_bendahara`]** Buka `/admin/dashboard` dan `/admin/laporan` (Bulan `11`, Tahun `2026`) → verifikasi Total Pendapatan dan Laporan Bulanan langsung mencerminkan pembayaran Rp 15.000 tersebut.

**Expected Result:**
- Status tagihan `lunas`, pembayaran tercatat `is_setor = true`, setoran `diterima`, dan angka laporan keuangan konsisten 100%.

**Backend Verification:** SQL cek `tagihans.status = 'lunas'`, `pembayarans.is_setor = 1`, `setorans.status_setoran = 'diterima'`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-03 — Scenario 3: Pembayaran Tunai Offline → SQLite → Sync Online → Setoran → Verifikasi Bendahara
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End)
- **Role:** `qa_petugas_a` → `qa_bendahara`
- **Platform:** Flutter Petugas (Offline → Online) → Web Admin
- **Precondition:** Tagihan `INV-202609-000101` (`Warga A`, Rp 15.000) berstatus `belum_bayar`.
- **Test Data:** `INV-202609-000101`.
- **Lokasi Menu:** Flutter Petugas → Database Inspector → Web Admin `/admin/setoran`.

**Langkah pengujian:**
1. **[Flutter Petugas — `qa_petugas_a`]** Muat daftar tagihan saat online hingga `INV-202609-000101` terlihat.
2. Matikan koneksi internet perangkat (*Airplane Mode*).
3. Bayar tunai `INV-202609-000101` → verifikasi tersimpan di SQLite `pembayaran_pending` (`status = 'pending'`, `idempotency_key` UUID).
4. Tutup dan buka kembali aplikasi dalam kondisi offline → transaksi tetap utuh.
5. Aktifkan internet → jalankan sinkronisasi → status SQLite berubah `synced`, tagihan di Laravel menjadi `lunas` (`status_sync = 1`).
6. **[Flutter Petugas — `qa_petugas_a`]** Buka **Rekap Setoran** → ajukan setoran untuk transaksi hasil sync tersebut.
7. **[Web Admin — `qa_bendahara`]** Buka `/admin/setoran`, verifikasi rincian dan setujui setoran.

**Expected Result:**
- Transaksi offline tidak hilang, tidak terduplikasi, mempertahankan waktu bayar asli, berhasil disetorkan, dan terverifikasi Bendahara.

**Backend Verification:** SQL cek `pembayarans.status_sync = 1`, `pembayarans.is_setor = 1`, `tagihans.status = 'lunas'`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-04 — Scenario 4: Pembayaran Online Midtrans Sandbox → Webhook → Pelunasan → Dashboard Admin
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End — Memerlukan Midtrans Sandbox Keys atau Simulasi Webhook)
- **Role:** `qa_warga_a` → `qa_bendahara`
- **Platform:** Flutter Warga → Midtrans Sandbox → Web Admin
- **Precondition:** Tagihan `INV-202610-000101` (`Warga A`, Rp 15.000) berstatus `belum_bayar`. Konfigurasi Midtrans Sandbox aktif (atau gunakan simulasi webhook SHA-512 Postman).
- **Test Data:** `INV-202610-000101`.
- **Lokasi Menu:** Flutter Warga Tagihan → Midtrans Snap → Web Admin Dashboard & Pembayaran.

**Langkah pengujian:**
1. **[Flutter Warga — `qa_warga_a`]** Buka tagihan `INV-202610-000101` → tekan **Bayar Online (Midtrans)**.
2. Selesaikan pembayaran pada Midtrans Sandbox Simulator (VA/QRIS).
3. Pastikan webhook `settlement` diterima `POST /api/midtrans/webhook` dengan verifikasi SHA-512 valid (atau panggil `/midtrans/finish`).
4. **[Flutter Warga — `qa_warga_a`]** Refresh halaman Tagihan & Riwayat → tagihan berstatus lunas & muncul pada Riwayat Pembayaran.
5. **[Web Admin — `qa_bendahara`]** Buka `/admin/dashboard` & `/admin/pembayaran` → Total Pendapatan bertambah Rp 15.000, transaksi tampil dengan metode `midtrans_*` dan `is_setor = true`.
6. **[Flutter Petugas — `qa_petugas_a`]** Pastikan `INV-202610-000101` hilang dari daftar penagihan dan **tidak** masuk Rekap Setoran tunai Petugas A.

**Expected Result:**
- Pembayaran online terlunasi aman, tersinkron di ketiga platform, dan tidak mengotori rekonsiliasi uang tunai petugas.

**Backend Verification:** `midtrans_transactions.transaction_status = 'settlement'`, `signature_verified = 1`, `tagihans.status = 'lunas'`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-05 — Scenario 5: Setoran Ditolak Bendahara → Pelepasan Transaksi → Pengajuan Ulang → Disetujui
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End)
- **Role:** `qa_petugas_a` → `qa_bendahara` → `qa_petugas_a` → `qa_bendahara`
- **Platform:** Flutter Petugas ↔ Web Admin
- **Precondition:** Terdapat 1 tagihan `belum_bayar` baru untuk `WR-QA-BAE-0001` (misal generate bulan `12/2026`).
- **Test Data:** Tagihan `12/2026` Rp 15.000.
- **Lokasi Menu:** Flutter Petugas Tagihan & Setoran ↔ Web Admin `/admin/setoran`.

**Langkah pengujian:**
1. **[Flutter Petugas — `qa_petugas_a`]** Terima pembayaran tunai tagihan `12/2026` (Rp 15.000).
2. **[Flutter Petugas — `qa_petugas_a`]** Buka **Rekap Setoran** → klik **Ajukan Setoran** (Setoran #1).
3. **[Web Admin — `qa_bendahara`]** Buka `/admin/setoran` → buka Setoran #1 → klik **Tolak** dengan catatan `Uang pecahan rusak, mohon tukar`.
4. **[Flutter Petugas — `qa_petugas_a`]** Refresh **Rekap Setoran**: verifikasi Setoran #1 tampil di Riwayat berstatus `Ditolak`, dan transaksi Rp 15.000 kembali tersedia pada bagian **Belum Disetor**.
5. **[Flutter Petugas — `qa_petugas_a`]** Klik **Ajukan Setoran** lagi (Setoran #2).
6. **[Web Admin — `qa_bendahara`]** Buka Setoran #2 → klik **Terima / Setujui**.
7. **[Web Admin — `qa_bendahara`]** Verifikasi di `/admin/setoran` bahwa histori Setoran #1 (`ditolak`) dan Setoran #2 (`diterima`) keduanya tersimpan rapi.

**Expected Result:**
- Penolakan setoran tidak pernah mengunci pembayaran selamanya; pengajuan ulang berhasil tanpa konflik dan seluruh histori audit tetap utuh.

**Backend Verification:** 2 baris pada `setoran_details` untuk `pembayaran_id` sama: baris Setoran #1 (`is_active=0`, `active_pembayaran_id=NULL`), baris Setoran #2 (`is_active=1`, `active_pembayaran_id=pembayaran_id`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-06 — Scenario 6: Siklus Pengambilan Sampah (Admin TPS → Rute Petugas → Scan QR → Catat → Monitoring Warga & Admin)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (End-to-End)
- **Role:** `qa_admindinas` → `qa_petugas_a` → `qa_warga_a` → `qa_admindinas`
- **Platform:** Web Admin → Flutter Petugas → Flutter Warga → Web Admin
- **Precondition:** `WR-QA-BAE-0001` belum diambil hari ini; `qr-test-sheet.html` terbuka.
- **Test Data:** `TPS-BAE-001` (`TPSQR-TEST-BAE-001`) dan `WR-QA-BAE-0001` (`WRQR-TEST-WARGA-A01`).
- **Lokasi Menu:** Web Admin `/admin/tps` & `/admin/pengambilan` ↔ Flutter Petugas Rute/Scan QR ↔ Flutter Warga Beranda.

**Langkah pengujian:**
1. **[Web Admin — `qa_admindinas`]** Buka `/admin/tps` → periksa `TPS-BAE-001` aktif, jadwal `Senin, Rabu, Jumat`, koordinat valid, dan QR `TPSQR-TEST-BAE-001`.
2. **[Flutter Petugas — `qa_petugas_a`]** Buka tab **Rute / TPS** → pilih `TPS 3R Dersalam Bae` → buka **Rute Warga** → pastikan `Warga A` berstatus *Belum Diambil Hari Ini*.
3. **[Flutter Petugas — `qa_petugas_a`]** Buka **Scan QR** → pindai QR `WRQR-TEST-WARGA-A01` (dari layar HP Warga A atau `qr-test-sheet.html`).
4. Pilih Volume `Normal`, isi catatan `Diambil E2E Scenario 6`, klik **Simpan Pengambilan**.
5. **[Flutter Warga — `qa_warga_a`]** Pull-to-refresh Beranda → status langsung berubah menjadi **Sudah Diambil Hari Ini** dan riwayat terbaru tampil.
6. **[Web Admin — `qa_admindinas`]** Buka `/admin/pengambilan` → catatan pengambilan `Warga A` oleh `Petugas A` dengan metode `qr_scan` tampil di urutan teratas.

**Expected Result:**
- Alur operasional pengambilan sampah tersinkron penuh lintas Admin, Petugas, dan Warga; percobaan scan & simpan ulang di hari sama ditolak `409 Conflict`.

**Backend Verification:** Tabel `pengambilan_sampahs` memiliki 1 baris baru hari ini untuk `warga:1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-07 — Scenario 7: Notifikasi Lintas Platform (Pengajuan/Tagihan → FCM → Aplikasi Warga)
- **Prioritas:** High
- **Jenis pengujian:** Positive (End-to-End — Live Push Memerlukan Firebase Credentials)
- **Role:** `qa_warga_b` → `qa_admindinas`
- **Platform:** Flutter Warga + Web Admin + Firebase
- **Precondition:** `qa_warga_b` login dan mendaftarkan FCM token (`device_tokens` aktif) dengan `notif_status = true`, `notif_tagihan = true`.
- **Test Data:** Pengajuan `REG-QA-202609-0002` milik `qa_warga_b`.
- **Lokasi Menu:** Flutter Warga Pengaturan → Web Admin `/admin/pengajuan` & `/admin/tagihan` → HP Warga B.

**Langkah pengujian:**
1. **[Flutter Warga — `qa_warga_b`]** Pastikan preferensi notifikasi di `SettingsPage` seluruhnya ON dan token terdaftar di `device_tokens`.
2. **[Web Admin — `qa_admindinas`]** Setujui pengajuan `REG-QA-202609-0002` milik `qa_warga_b`.
3. Amati notifikasi persetujuan diterima di perangkat `qa_warga_b` (jika Firebase aktif) dan saat dibuka menampilkan status WR aktif.
4. **[Web Admin — `qa_admindinas`]** Generate tagihan baru untuk WR milik `qa_warga_b` → amati notifikasi tagihan baru masuk di perangkat `qa_warga_b`.

**Expected Result:**
- Backend memicu `FcmNotificationService` pasca-commit DB dan mematuhi tabel `notification_preferences`.
- *(Jika credential Firebase belum terpasang, verifikasi token & preferensi API lulus, lalu tandai pengiriman push live sebagai **Blocked**.)*

**Backend Verification:** `device_tokens` aktif & `notification_preferences` terisi.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-08 — Scenario 8: RBAC & Pembatasan Wilayah Dua Petugas Berbeda
- **Prioritas:** Critical
- **Jenis pengujian:** Security (End-to-End)
- **Role:** `qa_admindinas` → `qa_petugas_a` (Bae, `keduanya`) & `qa_petugas_b` (Dawe/Colo/RW `001`, `penagihan`)
- **Platform:** Web Admin → Flutter Petugas → Postman
- **Precondition:** Penugasan baseline aktif untuk Petugas A dan Petugas B.
- **Test Data:** Tagihan Bae (`INV-202609-000101`), Tagihan Dawe (`INV-202609-000201`), QR Dawe (`WRQR-TEST-DAWE-0001`).
- **Lokasi Menu:** Web Admin `/admin/petugas` → Flutter Petugas → Postman.

**Langkah pengujian:**
1. **[Web Admin — `qa_admindinas`]** Verifikasi di `/admin/petugas`: Petugas A ditugaskan di Kec. Bae (`keduanya`), Petugas B di Kec. Dawe Desa Colo RW `001` (`penagihan`).
2. **[Flutter Petugas — `qa_petugas_a`]** Login → hanya melihat tagihan Bae dan TPS Bae (`TPS-BAE-001`).
3. **[Flutter Petugas — `qa_petugas_b`]** Login → hanya melihat tagihan Dawe (`INV-202609-000201`), tidak melihat tagihan Bae maupun TPS.
4. **[Postman — Serangan Lintas Wilayah]** Pakai token `qa_petugas_a`: coba bayar tagihan Dawe (`POST /petugas/pembayaran/tunai`) dan coba scan QR Dawe (`POST /petugas/scan-qr` `WRQR-TEST-DAWE-0001`).
5. **[Postman — Serangan Lintas Tipe Penugasan]** Pakai token `qa_petugas_b` (`penagihan` saja): coba scan QR Dawe (`WRQR-TEST-DAWE-0001`) dan catat pengambilan sampah.

**Expected Result:**
- Setiap petugas hanya melihat data dalam cakupan wilayah & tipe penugasannya.
- Seluruh percobaan akses lintas wilayah maupun lintas tipe penugasan ditolak tegas oleh backend dengan **`403 Forbidden`**.

**Backend Verification:** HTTP `403` pada langkah 4 dan 5; data database tidak berubah.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-E2E-09 — Scenario 9: Pergantian Akun & Keamanan Transaksi Offline pada 1 Perangkat
- **Prioritas:** Critical
- **Jenis pengujian:** Security & Data Integrity (End-to-End)
- **Role:** `qa_petugas_a` → `qa_petugas_b` → `qa_petugas_a`
- **Platform:** Flutter Petugas + SQLite + Web Admin
- **Precondition:** Terdapat 1 tagihan `belum_bayar` di wilayah Bae (misal `INV-202609-000101`).
- **Test Data:** 1 perangkat Android yang dipakai bergantian oleh Petugas A dan Petugas B.
- **Lokasi Menu:** Flutter Petugas (Offline → Logout → Login Petugas B → Logout → Login Petugas A → Sync) → Web Admin.

**Langkah pengujian:**
1. **[Petugas A — Online → Offline]** Login `qa_petugas_a`, muat daftar tagihan Bae, matikan internet, lalu bayar tunai offline 1 tagihan Bae. Pastikan tercatat 1 pending di SQLite (`user_id = ID Petugas A`).
2. **[Petugas A — Logout]** Tekan Logout → amati peringatan masih ada transaksi pending offline → konfirmasi logout (data SQLite milik Petugas A tetap disimpan aman).
3. **[Petugas B — Online]** Aktifkan internet, login sebagai `qa_petugas_b` pada HP yang sama.
4. Periksa panel Pending/Sync di aplikasi Petugas B dan picu sinkronisasi: pastikan **0 transaksi pending** tampil untuk Petugas B, dan transaksi milik Petugas A **tidak** terkirim ke server sebagai Petugas B.
5. **[Petugas B → Petugas A]** Logout `qa_petugas_b`, lalu login kembali sebagai `qa_petugas_a`.
6. Periksa 1 transaksi pending milik Petugas A muncul kembali → jalankan sinkronisasi → berhasil `synced`.
7. **[Web Admin — `qa_bendahara`]** Buka `/admin/pembayaran` dan verifikasi transaksi tersebut tercatat atas nama **Petugas A** (bukan Petugas B).

**Expected Result:**
- Isolasi penuh transaksi offline per `user_id` di SQLite v2; nol kebocoran antar petugas dan nol kehilangan data.

**Backend Verification:** `SELECT user_id, status_sync FROM pembayarans ORDER BY id DESC LIMIT 1;` → `user_id` = ID `qa_petugas_a`.

**Postcondition / Cleanup:** Selesai seluruh skenario E2E!
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
