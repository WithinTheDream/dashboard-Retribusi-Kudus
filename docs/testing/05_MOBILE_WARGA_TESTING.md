# 05 — Pengujian Aplikasi Mobile — Warga (`retribusikudusapp`)

Dokumen ini berisi seluruh test case manual untuk aplikasi Flutter pada sisi **Role Warga (`user`)**.
Untuk pengujian pembayaran **Midtrans Sandbox** secara mendalam lihat **[08_MIDTRANS_TESTING.md](./08_MIDTRANS_TESTING.md)**, dan untuk pengujian **FCM** lihat **[09_FCM_TESTING.md](./09_FCM_TESTING.md)**.

---

## A. Registrasi dan Authentication

### TC-WRG-AUTH-01 — Registrasi Akun Warga dengan Data Valid
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** Guest (Warga baru)
- **Platform:** Flutter Warga
- **Precondition:** Aplikasi berjalan di Emulator/HP dan terhubung ke Laravel (`http://10.0.2.2:8000/api/mobile` atau IP LAN).
- **Test Data:** Nama Lengkap `Warga Baru QA`, Username `qa_warga_baru01`, Email `qa.wargabaru01@retribusikudus.test`, No HP `081299990001`, Password `Password123!`.
- **Lokasi Menu:** Halaman Login → tombol **Daftar Sekarang** (`RegisterScreen`).

**Langkah pengujian:**
1. Buka aplikasi, pada halaman Login klik **Daftar Sekarang**.
2. Isi Nama Lengkap, Username, Email, No HP, dan Password sesuai Test Data.
3. Klik tombol **Daftar**.

**Expected Result:**
- Registrasi berhasil dengan pesan sukses dan kembali ke halaman Login (stack tidak menumpuk ganda — perbaikan audit E5).
- Akun baru dapat langsung digunakan untuk login.

**Backend Verification:**
- Endpoint: `POST /api/mobile/register` → `201 Created`.
- Tabel: `users` (1 baris baru dengan `role = 'user'`, `role_id` sinkron ke role `user`, `no_hp = '081299990001'`).
- SQL read-only: `SELECT username, email, no_hp, role, role_id FROM users WHERE username = 'qa_warga_baru01';`

**Postcondition / Cleanup:** Simpan akun `qa_warga_baru01` untuk uji pengajuan WR baru.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-02 — Registrasi Tanpa Nomor HP (Validasi Wajib `no_hp`)
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** Guest
- **Platform:** Flutter Warga
- **Precondition:** Berada di halaman `RegisterScreen`.
- **Test Data:** Semua field terisi kecuali No HP kosong `""` (lalu uji No HP terlalu pendek `08123`).
- **Lokasi Menu:** `RegisterScreen`.

**Langkah pengujian:**
1. Isi Nama, Username, Email, Password valid, namun kosongkan kolom **No. HP**.
2. Klik tombol **Daftar**.
3. Ulangi dengan mengisi No. HP hanya 5 digit (`08123`).

**Expected Result:**
- Form Flutter langsung menolak submit sebelum/saat request dengan pesan bahwa Nomor HP wajib diisi minimal 10 digit (perbaikan audit A1).
- Tidak ada akun terbuat tanpa nomor HP.

**Backend Verification:**
- Jika diuji langsung ke API tanpa `no_hp`: `POST /api/mobile/register` → `422 Unprocessable Entity` (`errors.no_hp`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-03 — Registrasi dengan Username / Email Duplikat & Password Lemah
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** Guest
- **Platform:** Flutter Warga
- **Precondition:** Akun `qa_warga_a` (`qa.wargaa@retribusikudus.test`) sudah terdaftar.
- **Test Data:** Username `qa_warga_a` / Email `qa.wargaa@retribusikudus.test`, serta password pendek `12345`.
- **Lokasi Menu:** `RegisterScreen`.

**Langkah pengujian:**
1. Coba daftar dengan password 5 karakter (`12345`) → amati validasi client/server.
2. Coba daftar dengan password valid `Password123!` namun username `qa_warga_a` dan email `qa.wargaa@retribusikudus.test`.

**Expected Result:**
- Password < 8 karakter ditolak validasi.
- Username/email duplikat ditolak dengan pesan error spesifik yang mudah dipahami (bukan crash atau pesan teknis mentah).

**Backend Verification:**
- Endpoint: `POST /api/mobile/register` → `422 Unprocessable Entity`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-04 — Login Warga Berhasil & Gagal (Serta Penolakan Akun Admin di Mobile)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Negative
- **Role:** `qa_warga_a` & `qa_superadmin` (negatif)
- **Platform:** Flutter Warga
- **Precondition:** Berada di halaman Login (`LoginScreen`).
- **Test Data:** (1) `qa_warga_a` / `SalahPass!`, (2) `qa_superadmin` / `Password123!`, (3) `qa_warga_a` / `Password123!`.
- **Lokasi Menu:** `LoginScreen`.

**Langkah pengujian:**
1. Login dengan `qa_warga_a` dan password salah `SalahPass!` → amati pesan error.
2. Login dengan akun Web Admin `qa_superadmin` dan password `Password123!` → amati penolakan.
3. Login dengan `qa_warga_a` dan password `Password123!`.

**Expected Result:**
- Password salah menampilkan error autentikasi (`401`).
- Akun `super_admin` ditolak masuk mobile (`403 Forbidden`).
- Login `qa_warga_a` berhasil masuk ke `WargaMainLayout` (Beranda Warga) dan token disimpan aman di `flutter_secure_storage` (bukan `SharedPreferences` plaintext — perbaikan audit E3).

**Backend Verification:**
- Endpoint: `POST /api/mobile/login` → `401` (salah pass), `403` (admin), `200 OK` (warga, mengembalikan `token`, `expires_at`, `user`).

**Postcondition / Cleanup:** Tetap login sebagai `qa_warga_a` untuk `TC-WRG-AUTH-05`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-05 — Splash Screen & Auto-Login Setelah Aplikasi Ditutup
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Sudah login sebagai `qa_warga_a` pada `TC-WRG-AUTH-04`.
- **Test Data:** Token valid tersimpan di `flutter_secure_storage`.
- **Lokasi Menu:** App launcher → `SplashScreen` → `WargaMainLayout`.

**Langkah pengujian:**
1. Tutup aplikasi sepenuhnya (*swipe away / force stop*).
2. Buka kembali aplikasi.

**Expected Result:**
- `SplashScreen` tampil singkat, memvalidasi sesi token, lalu otomatis masuk ke Beranda Warga tanpa meminta login ulang.

**Backend Verification:**
- Endpoint: `GET /api/mobile/profile` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-06 — Penanganan Session Expiry / Token Dicabut (Global 401 Handler)
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Edge Case
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** `qa_warga_a` sedang login di Flutter.
- **Test Data:** Cabut token `qa_warga_a` dari backend (via tinker: `\App\Models\User::where('username','qa_warga_a')->first()->tokens()->delete();`).
- **Lokasi Menu:** Beranda Warga → lakukan pull-to-refresh atau buka tab Tagihan.

**Langkah pengujian:**
1. Hapus token Sanctum `qa_warga_a` di server.
2. Pada aplikasi Flutter, lakukan pull-to-refresh di Beranda Warga.

**Expected Result:**
- Global 401 handler di `ApiClient` mendeteksi token tidak valid/kedaluwarsa, membersihkan penyimpanan lokal, menampilkan notifikasi sesi berakhir, dan langsung mengarahkan ke `LoginScreen` (perbaikan audit E3).

**Backend Verification:**
- Endpoint: `GET /api/mobile/warga/dashboard` → `401 Unauthorized`.

**Postcondition / Cleanup:** Login ulang sebagai `qa_warga_a`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-07 — Logout Warga & Pencabutan Token
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** Akun `qa_warga_a`.
- **Lokasi Menu:** Tab **Profil** (`ProfilePage`) → tombol **Keluar / Logout**.

**Langkah pengujian:**
1. Buka tab Profil, klik **Keluar**, konfirmasi logout.
2. Tutup dan buka kembali aplikasi.

**Expected Result:**
- Kembali ke `LoginScreen`. Membuka ulang aplikasi tidak auto-login.
- Token Sanctum dan token FCM terkait telah dicabut di backend.

**Backend Verification:**
- Endpoint: `POST /api/mobile/logout` → `200 OK`.
- SQL read-only: `SELECT COUNT(*) FROM personal_access_tokens WHERE tokenable_id = (SELECT id FROM users WHERE username = 'qa_warga_a');` → berkurang / `0`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AUTH-08 — Pergantian Akun Warga A ke Warga B (Isolasi State)
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_a` → `qa_warga_b`
- **Platform:** Flutter Warga
- **Precondition:** Logout dari `qa_warga_a`.
- **Test Data:** Login `qa_warga_b` / `Password123!`.
- **Lokasi Menu:** `LoginScreen` → Beranda Warga.

**Langkah pengujian:**
1. Login sebagai `qa_warga_b`.
2. Periksa profil, status pengajuan, dan tagihan di Beranda.

**Expected Result:**
- Tidak ada sisa data `qa_warga_a` (nama, kode WR, tagihan, atau QR Code) yang tertinggal di tampilan `qa_warga_b`.

**Backend Verification:**
- Endpoint: `GET /api/mobile/warga/dashboard` mengembalikan data milik `qa_warga_b`.

**Postcondition / Cleanup:** Logout dari `qa_warga_b`, login kembali sesuai kebutuhan TC berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## B. Beranda Warga

### TC-WRG-HOME-01 — Banner Slider Tampil dari Backend (URL Storage Valid)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`, `php artisan storage:link` aktif.
- **Test Data:** Banner aktif `Tertib Retribusi Sampah Kudus 2026`.
- **Lokasi Menu:** Tab **Beranda** (`BerandaWarga`).

**Langkah pengujian:**
1. Buka tab Beranda dan amati bagian banner slider.
2. Pastikan banner nonaktif (`Banner Nonaktif (Testing)`) tidak muncul.

**Expected Result:**
- Banner aktif tampil dengan gambar valid (bukan broken image `/mobile/storage/` dan bukan foto sampel Unsplash — perbaikan audit E4).

**Backend Verification:**
- Endpoint: `GET /api/mobile/banners` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-HOME-02 — Ringkasan Tagihan & Total Sisa Tagihan Akurat
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** `WR-QA-BAE-0001` memiliki 2 tagihan `belum_bayar` baseline (Sep & Okt 2026 @ Rp 15.000 = Rp 30.000) dan 1 `dibatalkan`.
- **Test Data:** Beranda `qa_warga_a`.
- **Lokasi Menu:** Tab **Beranda**.

**Langkah pengujian:**
1. Amati kartu ringkasan sisa tagihan di Beranda.
2. Bandingkan nominal dengan jumlah tagihan `belum_bayar` di database.

**Expected Result:**
- Total sisa tagihan tampil tepat (misal Rp 30.000 pada baseline), tidak menyertakan tagihan `lunas` maupun `dibatalkan`.

**Backend Verification:**
- Endpoint: `GET /api/mobile/warga/dashboard` → `total_sisa_tagihan` = `SUM(nominal)` status `belum_bayar`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-HOME-03 — Navigasi Quick Action & Status Preservation (`IndexedStack`)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** Tombol quick action (Tagihan, QR Code, Riwayat, Pengajuan/Status) & Bottom Navigation Bar.
- **Lokasi Menu:** Tab **Beranda** & Bottom Navigation Bar.

**Langkah pengujian:**
1. Klik masing-masing tombol quick action di Beranda dan pastikan mengarah ke halaman yang benar (tidak ada tombol mati).
2. Pindah dari tab Beranda → Tagihan → Profil → kembali ke Beranda.

**Expected Result:**
- Semua tombol berfungsi.
- Berpindah tab tidak selalu me-reload seluruh halaman dari awal secara berkedip (memakai `IndexedStack` — perbaikan audit E5).

**Backend Verification:** Tidak ada permintaan ulang tak perlu hanya saat pindah tab.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-HOME-04 — Status Pengajuan & Informasi Pengambilan Sampah pada Beranda
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a` (WR aktif) & `qa_warga_b` (pengajuan menunggu)
- **Platform:** Flutter Warga
- **Precondition:** Cek kedua akun.
- **Test Data:** `qa_warga_a` & `qa_warga_b`.
- **Lokasi Menu:** Tab **Beranda**.

**Langkah pengujian:**
1. Saat login `qa_warga_a`: periksa kartu informasi pengambilan sampah (`status_pengambilan`, nama TPS `TPS 3R Dersalam Bae`, jadwal `Senin, Rabu, Jumat`).
2. Saat login `qa_warga_b` (belum WR aktif): periksa banner/status pengajuan menampilkan status `Menunggu` (atau ajakan daftar jika akun baru `qa_warga_baru01`).

**Expected Result:**
- Data real dari backend tampil akurat (perbaikan audit B4: `status_pengambilan`, `info_tps`, `riwayat_pengambilan` tidak lagi null/dummy).

**Backend Verification:**
- Endpoint: `GET /api/mobile/warga/dashboard` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-HOME-05 — Pull-to-Refresh, Loading State, Error State & Retry Action
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** Matikan sementara server Laravel atau koneksi internet HP, lalu nyalakan kembali.
- **Lokasi Menu:** Tab **Beranda**.

**Langkah pengujian:**
1. Dalam kondisi online, tarik layar ke bawah (*pull-to-refresh*) → amati indikator loading lalu data terbarui.
2. Matikan internet / matikan server Laravel → tarik *pull-to-refresh* → amati pesan error jaringan yang ramah + tombol **Coba Lagi**.
3. Nyalakan kembali internet / server → klik **Coba Lagi**.

**Expected Result:**
- Error state tampil informatif membedakan gangguan jaringan vs error server, dan tombol **Coba Lagi** berhasil memuat data kembali tanpa restart aplikasi.

**Backend Verification:** Request kembali `200 OK` setelah retry.

**Postcondition / Cleanup:** Pastikan server dan internet kembali aktif.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## C. Pengajuan Wajib Retribusi

### TC-WRG-AJU-01 — Verifikasi Penghapusan Field NPWP & NIB dari Form Pengajuan
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_baru01` (belum memiliki pengajuan)
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_baru01` (hasil `TC-WRG-AUTH-01`).
- **Test Data:** Seluruh langkah (step) pada `PengajuanScreen`.
- **Lokasi Menu:** Beranda → tombol **Daftar Wajib Retribusi** (`PengajuanScreen`).

**Langkah pengujian:**
1. Buka halaman Pengajuan Wajib Retribusi.
2. Periksa seluruh step form dari awal hingga akhir.

**Expected Result:**
- **Tidak ada** kolom input **NPWP** maupun **NIB** di seluruh halaman form (perbaikan audit A2).

**Backend Verification:** Payload `POST /api/mobile/warga/pengajuan` tidak mengirimkan field `npwp` maupun `nib`.

**Postcondition / Cleanup:** Tetap di `PengajuanScreen` untuk TC berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-02 — Validasi Identitas (NIK 16 Digit, Nama, No HP)
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Berada di step 1 `PengajuanScreen`.
- **Test Data:** NIK kurang dari 16 digit (`331900123`), NIK mengandung huruf (`331900000000ABCD`), atau Nama kosong.
- **Lokasi Menu:** `PengajuanScreen`.

**Langkah pengujian:**
1. Masukkan NIK 9 digit `331900123` lalu coba lanjut ke step berikutnya.
2. Masukkan NIK mengandung huruf lalu coba lanjut.

**Expected Result:**
- Validasi menolak input yang tidak 16 digit angka dengan pesan yang jelas.

**Backend Verification:** Validasi backend `nik => ['required', 'digits:16']`.

**Postcondition / Cleanup:** Isi NIK fiktif valid `3319000000000091`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-03 — Pemilihan Jenis Retribusi dari API (Bebas Dummy Fallback)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Edge Case
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Server Laravel aktif.
- **Test Data:** Daftar Jenis Retribusi (`RT`, `UMKM`, dll.).
- **Lokasi Menu:** `PengajuanScreen` — dropdown Jenis Retribusi.

**Langkah pengujian:**
1. Buka dropdown Jenis Retribusi dan cocokkan isinya dengan menu **Jenis Retribusi** di Web Admin.
2. *(Opsional negatif)* Jika server dimatikan sebelum membuka form, pastikan muncul error + tombol retry dan **bukan** data master dummy (perbaikan audit E1).

**Expected Result:**
- Pilihan berasal 100% dari `GET /api/mobile/master/jenis-retribusi`.

**Backend Verification:** `GET /api/mobile/master/jenis-retribusi` → `200 OK`.

**Postcondition / Cleanup:** Pilih `Rumah Tangga (RT)`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-04 — Mengganti Kecamatan Setelah Memilih Desa (Anti-Crash Dropdown)
- **Prioritas:** Critical
- **Jenis pengujian:** Edge Case (Regression Bug E1)
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Berada di step wilayah `PengajuanScreen`.
- **Test Data:** Pilih Kecamatan `Bae` → pilih Desa `Dersalam` → ubah Kecamatan ke `Dawe` → pilih Desa `Colo` → ubah kembali ke `Bae` → pilih Desa `Dersalam`.
- **Lokasi Menu:** `PengajuanScreen` — dropdown Kecamatan & Desa.

**Langkah pengujian:**
1. Pilih Kecamatan `Bae`.
2. Tunggu dropdown Desa termuat, pilih `Dersalam`.
3. Ubah pilihan Kecamatan menjadi `Dawe`.
4. Amati apakah aplikasi crash (`AssertionError` / red screen) atau mereset dropdown Desa dengan mulus.
5. Pilih Desa `Colo`, lalu ubah kembali Kecamatan ke `Bae` dan pilih `Dersalam`.

**Expected Result:**
- **Tidak terjadi crash** saat mengganti kecamatan setelah desa terpilih (perbaikan audit E1: controlled `value` + `ValueKey`).
- Pilihan desa lama di-reset secara bersih dan memuat daftar desa dari kecamatan baru.

**Backend Verification:** `GET /api/mobile/master/desa/{kecamatanId}` → `200 OK`.

**Postcondition / Cleanup:** Biarkan terpilih Kecamatan `Bae`, Desa `Dersalam`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-05 — Pengisian Alamat, RT/RW & Pemilihan Koordinat Peta
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Berada di step alamat & peta `PengajuanScreen`.
- **Test Data:** Alamat `Jl. Pengujian Mobile No. 7`, RT `3`, RW `2`, pilih pin lokasi di peta (sekitar Kudus `-6.786, 110.859`).
- **Lokasi Menu:** `PengajuanScreen`.

**Langkah pengujian:**
1. Isi Alamat, RT `3`, RW `2`.
2. Pilih atau geser titik lokasi pada peta (atau tekan tombol ambil lokasi GPS).
3. Verifikasi nilai `latitude` dan `longitude` terisi valid.

**Expected Result:**
- Koordinat berhasil dipilih dan tampil pada UI tanpa error peta.

**Backend Verification:** Field `latitude` dan `longitude` terkirim numerik dan `rw` akan dinormalisasi menjadi `002` di server.

**Postcondition / Cleanup:** Lanjutkan ke step upload KTP.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-06 — Upload Foto KTP Valid (JPG/PNG ≤ 5MB)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Siapkan 1 gambar dummy KTP fiktif berformat `.jpg`/`.png` berukuran < 5MB di galeri Emulator/HP.
- **Test Data:** File gambar KTP fiktif.
- **Lokasi Menu:** `PengajuanScreen` — step Upload Dokumen KTP.

**Langkah pengujian:**
1. Tekan tombol pilih foto KTP (Kamera atau Galeri).
2. Pilih file gambar dummy valid.
3. Amati thumbnail preview file yang dipilih sebelum submit.

**Expected Result:**
- Preview gambar tampil dengan baik dan tombol Submit aktif.

**Backend Verification:** Tersimpan pada disk `local` (`private_dokumen_pengajuan/...`), bukan di `public`.

**Postcondition / Cleanup:** Lanjutkan submit di `TC-WRG-AJU-08`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-07 — Upload Dokumen Tidak Valid (MIME Salah / Ukuran > 5MB)
- **Prioritas:** High
- **Jenis pengujian:** Negative / Security
- **Role:** `qa_warga_baru01` (atau uji via Postman `TC-SEC-14`)
- **Platform:** Flutter Warga / API
- **Precondition:** Siapkan file `.txt` / `.exe` atau gambar > 5MB.
- **Test Data:** File non-gambar atau file 6MB.
- **Lokasi Menu:** `PengajuanScreen` / Postman `POST /api/mobile/warga/pengajuan`.

**Langkah pengujian:**
1. Coba kirim file berukuran > 5MB atau ekstensi `.txt`/`.php` sebagai `dokumen[KTP]`.

**Expected Result:**
- Ditolak dengan pesan validasi file (hanya `jpg, jpeg, png, pdf`, maks 5MB). File tidak tersimpan di storage server.

**Backend Verification:** `POST /api/mobile/warga/pengajuan` → `422 Unprocessable Entity`.

**Postcondition / Cleanup:** Gunakan kembali file gambar valid untuk submit.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-08 — Submit Pengajuan Berhasil & Refresh Otomatis Beranda
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_baru01`
- **Platform:** Flutter Warga
- **Precondition:** Seluruh step `PengajuanScreen` sudah terisi valid (NIK `3319000000000091`, KTP valid).
- **Test Data:** Form lengkap `TC-WRG-AJU-02..06`.
- **Lokasi Menu:** `PengajuanScreen` → tombol **Kirim Pengajuan**.

**Langkah pengujian:**
1. Klik **Kirim Pengajuan**.
2. Amati loading, pesan berhasil, lalu halaman kembali ke Beranda Warga.
3. Periksa status pengajuan di Beranda tanpa harus menutup ulang aplikasi.

**Expected Result:**
- Submit berhasil (`201 Created`).
- Beranda Warga **langsung me-refresh otomatis** menampilkan status pengajuan `Menunggu` (perbaikan audit E5).
- Di Web Admin (`/admin/pengajuan`), pengajuan baru langsung tampil dengan dokumen KTP bisa di-preview.

**Backend Verification:**
- Endpoint: `POST /api/mobile/warga/pengajuan` → `201 Created`.
- SQL read-only: `SELECT nomor_pengajuan, rw, status_pengajuan FROM pengajuan_wajib_retribusis WHERE nik = '3319000000000091';` (`rw = '002'`).

**Postcondition / Cleanup:** Biarkan untuk uji duplikat `TC-WRG-AJU-09` dan sinkronisasi status `TC-WRG-AJU-10`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-09 — Pencegahan Pengajuan Duplikat Saat Pengajuan Masih Menunggu
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_warga_baru01` (memiliki pengajuan `menunggu`)
- **Platform:** Flutter Warga / API
- **Precondition:** `TC-WRG-AJU-08` baru saja berhasil (status `menunggu`).
- **Test Data:** Coba kirim pengajuan kedua untuk akun yang sama saat masih `menunggu`.
- **Lokasi Menu:** `PengajuanScreen` / Postman `POST /api/mobile/warga/pengajuan`.

**Langkah pengujian:**
1. Coba buka kembali pendaftaran atau kirim `POST /api/mobile/warga/pengajuan` ulang menggunakan token `qa_warga_baru01`.

**Expected Result:**
- Sistem menolak dengan pesan bahwa masih terdapat pengajuan aktif/menunggu verifikasi (`409` / `422`), mencegah data ganda.

**Backend Verification:** Jumlah pengajuan `menunggu` untuk user tersebut tetap `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-10 — Sinkronisasi Status Pengajuan (Menunggu → Ditolak / Disetujui) dengan Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas` (Web Admin) + `qa_warga_baru01` (Flutter)
- **Platform:** Web Admin + Flutter Warga
- **Precondition:** Pengajuan `qa_warga_baru01` berstatus `menunggu`.
- **Test Data:** Catatan admin saat penolakan/persetujuan.
- **Lokasi Menu:** Web Admin `/admin/pengajuan` → Flutter Warga halaman **Status Pengajuan** / Beranda.

**Langkah pengujian:**
1. Di Web Admin, ubah status pengajuan `qa_warga_baru01` menjadi **Ditolak** dengan catatan `Mohon perjelas alamat`.
2. Di Flutter (`qa_warga_baru01`), pull-to-refresh dan buka halaman status pengajuan → pastikan status `Ditolak` dan catatan admin tampil.
3. *(Opsional)* Uji juga pada `qa_warga_b` setelah disetujui di `TC-WR-07`: pastikan Beranda `qa_warga_b` berubah menjadi tampilan WR Aktif lengkap dengan Kode WR dan QR Code.

**Expected Result:**
- Perubahan status dan catatan admin di Web Admin langsung sinkron ke aplikasi Warga.

**Backend Verification:** `GET /api/mobile/warga/pengajuan/status` → `200 OK` beserta array `histori`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## D. Tagihan dan Riwayat Pembayaran Warga

### TC-WRG-TAG-01 — Melihat Daftar Tagihan Warga
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a` (`WR-QA-BAE-0001`).
- **Test Data:** Tagihan `INV-202609-000101` & `INV-202610-000101` (`belum_bayar`).
- **Lokasi Menu:** Tab **Tagihan** (`TagihanWargaPage`).

**Langkah pengujian:**
1. Buka tab **Tagihan**.
2. Periksa daftar tagihan yang muncul (periode, nomor tagihan, nominal Rp 15.000, status).
3. Pastikan tagihan `dibatalkan` (`INV-202605-000101`) tidak ditampilkan sebagai tagihan wajib bayar.

**Expected Result:**
- Daftar tagihan tampil akurat sesuai data backend; **tidak ada tombol Simulasi/Demo PKL** (perbaikan audit E4).

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `sisa_tagihan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-TAG-02 — Melihat Detail Tagihan
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Berada di tab **Tagihan**.
- **Test Data:** Tagihan `INV-202609-000101`.
- **Lokasi Menu:** Tab **Tagihan** → ketuk baris `INV-202609-000101`.

**Langkah pengujian:**
1. Ketuk tagihan `INV-202609-000101`.
2. Periksa rincian nomor tagihan, bulan/tahun, nominal Rp 15.000, status, dan tombol **Bayar Online (Midtrans)**.

**Expected Result:**
- Seluruh detail cocok dengan data Web Admin; nominal tidak bisa diedit oleh pengguna.

**Backend Verification:** Data bersumber dari `tagihans`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-TAG-03 — Melihat Riwayat Pembayaran Warga
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Baseline memiliki 3 pembayaran lunas untuk `qa_warga_a` (Jun tunai, Jul Midtrans QRIS, Agu tunai).
- **Test Data:** Riwayat pembayaran `qa_warga_a`.
- **Lokasi Menu:** Tab **Tagihan** → bagian/tab **Riwayat Pembayaran** (`RiwayatPembayaranPage`).

**Langkah pengujian:**
1. Buka halaman Riwayat Pembayaran.
2. Periksa setiap item menampilkan nomor pembayaran, metode (`tunai` / `midtrans_qris`), nominal Rp 15.000, dan tanggal bayar.

**Expected Result:**
- Seluruh pembayaran berstatus `valid` tampil rapi; pembayaran berstatus `dibatalkan` tidak tampil sebagai lunas.

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `riwayat_pembayaran`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-TAG-04 — Pencegahan Pembayaran Ganda dari Sisi Warga
- **Prioritas:** Critical
- **Jenis pengujian:** Negative
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga / API
- **Precondition:** Tagihan `INV-202606-000101` sudah `lunas`.
- **Test Data:** `tagihan_id` milik `INV-202606-000101`.
- **Lokasi Menu:** UI Warga (tombol bayar tidak muncul pada tagihan lunas) & verifikasi API `POST /api/mobile/warga/pembayaran/midtrans/snap-token`.

**Langkah pengujian:**
1. Pastikan pada daftar tagihan, `INV-202606-000101` tidak memiliki tombol Bayar.
2. Kirim request `POST /api/mobile/warga/pembayaran/midtrans/snap-token` dengan `tagihan_id` lunas tersebut melalui Postman.

**Expected Result:**
- UI tidak menyediakan tombol bayar untuk tagihan lunas; backend menolak dengan `409 Conflict`.

**Backend Verification:** `POST /api/mobile/warga/pembayaran/midtrans/snap-token` → `409 Conflict`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-TAG-05 — Refresh Status Pembayaran dari Backend Setelah Bayar Tunai/Online
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Tagihan `INV-202609-000101` baru saja dibayar (oleh Petugas atau Midtrans).
- **Test Data:** `INV-202609-000101`.
- **Lokasi Menu:** Tab **Tagihan** & **Beranda**.

**Langkah pengujian:**
1. Lakukan pull-to-refresh pada Beranda / Tab Tagihan `qa_warga_a`.

**Expected Result:**
- `INV-202609-000101` hilang dari daftar `Belum Bayar`, total sisa tagihan berkurang Rp 15.000, dan transaksi langsung muncul pada **Riwayat Pembayaran**.

**Backend Verification:** `GET /api/mobile/warga/dashboard` mengembalikan status terbaru dari DB.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## E. QR Code dan Pengambilan Sampah Warga

### TC-WRG-QR-01 — Menampilkan QR Code Wajib Retribusi (Lokal & Tanpa NIK)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a` (`WR-QA-BAE-0001`, `qr_code = WRQR-TEST-WARGA-A01`).
- **Test Data:** Dialog / Halaman **QR Code Saya** (`WargaQrDialog`).
- **Lokasi Menu:** Beranda / Profil → tombol **Tampilkan QR Code**.

**Langkah pengujian:**
1. Tekan tombol **QR Code** pada Beranda atau Profil.
2. Periksa tampilan gambar QR Code, nama warga, nama desa (bukan `{id: ..., desa: ...}` — perbaikan audit B5), dan kode WR (`WR-QA-BAE-0001`).
3. Scan QR Code yang tampil di layar memakai scanner QR umum / HP lain dan baca string mentahnya.

**Expected Result:**
- QR Code dirender lokal oleh `QrImageView` (tidak memanggil `api.qrserver.com` — perbaikan audit E4) sehingga tampil meski internet lambat.
- String mentah QR adalah `WRQR-TEST-WARGA-A01` — **tidak mengandung NIK** atau nomor HP.
- Nama desa tampil bersih (`Dersalam`, bukan `Map.toString()`).

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `warga_qr_code = 'WRQR-TEST-WARGA-A01'`, `profil.nama_desa = 'Dersalam'`.

**Postcondition / Cleanup:** Tutup dialog QR.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-QR-02 — Menampilkan Informasi TPS Terhubung
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** `WR-QA-BAE-0001` terhubung ke `TPS-BAE-001`.
- **Test Data:** `info_tps` pada Beranda / halaman Pengambilan Sampah.
- **Lokasi Menu:** Beranda Warga → kartu **Info TPS / Pengambilan Sampah**.

**Langkah pengujian:**
1. Periksa informasi TPS yang tampil di Beranda / detail pengambilan.

**Expected Result:**
- Menampilkan Nama TPS (`TPS 3R Dersalam Bae`), alamat (`Jl. Lingkar Utara Dersalam, Kec. Bae, Kudus`), dan jadwal (`Senin, Rabu, Jumat`).

**Backend Verification:** `GET /api/mobile/warga/dashboard` → objek `info_tps`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-QR-03 — Melihat Status & Jadwal Pengambilan Sampah Hari Ini
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Baseline: pengambilan terakhir 3 hari lalu (hari ini belum diambil).
- **Test Data:** Status pengambilan `qa_warga_a`.
- **Lokasi Menu:** Beranda Warga.

**Langkah pengujian:**
1. Amati indikator status pengambilan hari ini sebelum petugas mencatat pengambilan.

**Expected Result:**
- Menampilkan status belum diambil hari ini (`rumah_diambil_hari_ini = false`) beserta jadwal pengambilan dari TPS terkait.

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `rumah_diambil_hari_ini`, `status_pengambilan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-QR-04 — Melihat Riwayat Pengambilan Sampah
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Baseline memiliki 1 riwayat pengambilan bertanggal 3 hari lalu.
- **Test Data:** Riwayat pengambilan `WR-QA-BAE-0001`.
- **Lokasi Menu:** Beranda Warga → bagian **Riwayat Pengambilan Sampah**.

**Langkah pengujian:**
1. Buka daftar riwayat pengambilan sampah.
2. Periksa tanggal, volume (`normal`), nama petugas (`Petugas A`), dan catatan.

**Expected Result:**
- Data riwayat tampil sesuai record di tabel `pengambilan_sampahs`.

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `riwayat_pengambilan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-QR-05 — Perubahan Status Pengambilan Real-Time Setelah Petugas Mencatat
- **Prioritas:** High
- **Jenis pengujian:** Positive (Integrasi)
- **Role:** `qa_petugas_a` (mencatat) + `qa_warga_a` (melihat)
- **Platform:** Flutter Petugas + Flutter Warga
- **Precondition:** Petugas A baru saja menyelesaikan `TC-PTG-AMB-01` untuk `WR-QA-BAE-0001` hari ini.
- **Test Data:** `WR-QA-BAE-0001`.
- **Lokasi Menu:** Beranda Warga `qa_warga_a`.

**Langkah pengujian:**
1. Pada HP Warga A, lakukan pull-to-refresh di Beranda.
2. Periksa status pengambilan hari ini dan daftar riwayat pengambilan.

**Expected Result:**
- Indikator berubah menjadi **Sudah Diambil Hari Ini** (`rumah_diambil_hari_ini = true`) dan entri hari ini muncul di urutan paling atas riwayat pengambilan.

**Backend Verification:** `GET /api/mobile/warga/dashboard` → `rumah_diambil_hari_ini: true`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## F. Profil, Pengaturan & Help Center

### TC-WRG-PROF-01 — Menampilkan Informasi Profil & Email Akurat
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** Nama `Warga A (WR Aktif Bae)`, Email `qa.wargaa@retribusikudus.test`, No HP `081100000021`, Wilayah `Dersalam, Bae`.
- **Lokasi Menu:** Tab **Profil** (`ProfilePage`).

**Langkah pengujian:**
1. Buka tab **Profil**.
2. Cocokkan Nama, Email, No HP, Kode WR, dan nama Desa/Kecamatan.

**Expected Result:**
- Seluruh field profil termasuk **email** tampil akurat dari backend (perbaikan audit A7 & B4).

**Backend Verification:** `GET /api/mobile/profile` & `GET /api/mobile/warga/dashboard` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-02 — Ganti Password Gagal (Password Lama Salah & Konfirmasi Tidak Cocok)
- **Prioritas:** High
- **Jenis pengujian:** Negative / Security
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** (1) Password lama `SalahLama123!`, baru `BaruPass123!`, konfirmasi `BaruPass123!`. (2) Password lama `Password123!`, baru `BaruPass123!`, konfirmasi `BedaPass123!`.
- **Lokasi Menu:** Tab **Profil** → **Pengaturan (`SettingsPage`)** → **Ubah Kata Sandi**.

**Langkah pengujian:**
1. Masukkan password lama salah + password baru & konfirmasi cocok → klik **Simpan**.
2. Masukkan password lama benar + konfirmasi tidak cocok → klik **Simpan**.

**Expected Result:**
- Keduanya ditolak dengan pesan error spesifik — **tidak lagi menampilkan pesan sukses palsu** (perbaikan audit A4).

**Backend Verification:** `POST /api/mobile/change-password` → `422 Unprocessable Entity`.

**Postcondition / Cleanup:** Password `qa_warga_a` tetap `Password123!`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-03 — Ganti Password Berhasil, Pencabutan Token Lama & Login Ulang
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_baru01` *(gunakan akun uji baru agar password `qa_warga_a` tetap `Password123!`)*
- **Platform:** Flutter Warga
- **Precondition:** Login `qa_warga_baru01` di Flutter (dan simpan 1 token lama via Postman untuk menguji pencabutan sesi lama).
- **Test Data:** Lama `Password123!`, Baru `NewPassQA123!`, Konfirmasi `NewPassQA123!`.
- **Lokasi Menu:** Profil → **Pengaturan** → **Ubah Kata Sandi**.

**Langkah pengujian:**
1. Isi password lama `Password123!`, baru `NewPassQA123!`, konfirmasi `NewPassQA123!`, klik **Simpan**.
2. Amati pesan sukses hanya muncul setelah backend merespons `200 OK`.
3. Di Postman, coba panggil `GET /api/mobile/profile` memakai token lama sebelum ganti password.
4. Logout di Flutter, coba login dengan `Password123!` (harus gagal), lalu login dengan `NewPassQA123!` (harus berhasil).

**Expected Result:**
- Password tersimpan dengan bcrypt/hash Laravel.
- Seluruh token lama langsung dicabut (`401 Unauthorized` di Postman), sedangkan aplikasi Flutter menerima `data.token` baru agar tetap bisa digunakan mulus.
- Login dengan password lama gagal; login dengan password baru berhasil.

**Backend Verification:**
- Endpoint: `POST /api/mobile/change-password` (`throttle:5/min`) → `200 OK` mengembalikan `data.token`.

**Postcondition / Cleanup:** Kembalikan password `qa_warga_baru01` ke `Password123!` bila ingin dipakai ulang.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-04 — Toggle Preferensi Notifikasi Tersimpan di Backend
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** Matikan toggle **Notifikasi Tagihan** (`notif_tagihan = false`), biarkan lainnya aktif.
- **Lokasi Menu:** Profil → **Pengaturan (`SettingsPage`)**.

**Langkah pengujian:**
1. Ubah toggle **Notifikasi Tagihan** ke OFF.
2. Tutup aplikasi sepenuhnya dan buka kembali → masuk ke halaman Pengaturan.
3. Kembalikan toggle ke ON setelah verifikasi.

**Expected Result:**
- Status toggle tetap OFF setelah aplikasi dibuka kembali karena tersimpan di database (bukan state lokal semata — perbaikan audit A5).

**Backend Verification:**
- Endpoints: `PUT /api/mobile/notification-preferences`, `GET /api/mobile/notification-preferences` → `200 OK`.
- SQL read-only: `SELECT notif_tagihan, notif_status, notif_pembayaran, notif_pengambilan FROM notification_preferences WHERE user_id = (SELECT id FROM users WHERE username = 'qa_warga_a');`

**Postcondition / Cleanup:** Kembalikan seluruh toggle ke ON (`1`).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-05 — Penerimaan Notifikasi FCM di Aplikasi Warga
- **Prioritas:** Medium
- **Jenis pengujian:** Positive (Membutuhkan Konfigurasi Eksternal)
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga + Firebase
- **Precondition:** `google-services.json` terpasang di Flutter dan `FCM_PROJECT_ID` + `FCM_ACCESS_TOKEN` terisi di `.env` Laravel. *(Lihat detail lengkap di [09_FCM_TESTING.md](./09_FCM_TESTING.md).)*
- **Test Data:** Trigger tagihan baru atau pembayaran untuk `qa_warga_a`.
- **Lokasi Menu:** Notification bar Android + aplikasi Flutter Warga.

**Langkah pengujian:**
1. Izinkan permission notifikasi Android pada aplikasi Flutter.
2. Jalankan pemicu notifikasi (misal generate tagihan baru untuk `WR-QA-BAE-0001`).
3. Amati notifikasi masuk pada HP Android.

**Expected Result:**
- Push notification diterima perangkat dan mengetuk notifikasi membuka aplikasi.
- *(Jika `google-services.json` / FCM credentials belum dipasang, tandai **Blocked** — verifikasi API token & preferensi tetap dapat dijalankan di `TC-FCM-01..05`.)*

**Backend Verification:** `SELECT fcm_token, platform FROM device_tokens WHERE user_id = (SELECT id FROM users WHERE username = 'qa_warga_a');`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-06 — Help Center: Link WhatsApp, Email & External URL Launcher
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Edge Case
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Aplikasi dijalankan dengan `--dart-define=SUPPORT_PHONE=6281100000000` (uji juga tanpa `SUPPORT_PHONE`).
- **Test Data:** Tombol WhatsApp & Email di `HelpCenterPage`.
- **Lokasi Menu:** Profil → **Pusat Bantuan / Help Center**.

**Langkah pengujian:**
1. Buka halaman Help Center.
2. Verifikasi **tidak ada** nomor WhatsApp dummy hardcoded (`081234567890`) (perbaikan audit E4).
3. Ketuk tombol Email → pastikan membuka aplikasi email atau menampilkan fallback aman bila perangkat Emulator tidak memiliki app email.
4. Ketuk tombol WhatsApp → pastikan URL launcher (`<queries>` pada `AndroidManifest.xml` — perbaikan audit E3) dapat membuka WA / browser eksternal tanpa crash.

**Expected Result:**
- External launcher bekerja tanpa exception; bila `SUPPORT_PHONE` dikosongkan, tombol WA menangani kondisi tersebut secara aman.

**Backend Verification:** Tidak ada (client-side launcher).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-07 — Logout dari Menu Profil & Cek Pembersihan Storage
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Sedang login sebagai `qa_warga_a`.
- **Test Data:** Tombol Logout.
- **Lokasi Menu:** Tab **Profil** → **Keluar**.

**Langkah pengujian:**
1. Tekan **Keluar** dan konfirmasi.
2. Tekan tombol Back perangkat Android.

**Expected Result:**
- Aplikasi kembali ke `LoginScreen`, tidak bisa kembali ke halaman Profil via tombol Back, dan token terhapus dari `flutter_secure_storage` serta dicabut di backend.

**Backend Verification:** `POST /api/mobile/logout` → `200 OK`.

**Postcondition / Cleanup:** Sesi bersih.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-08 — Edit Profil Warga & Petugas (`PUT /api/mobile/profile`)
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_a` & `qa_petugas_a`
- **Platform:** Flutter Warga / Petugas
- **Precondition:** Login sebagai `qa_warga_a` (ulangi juga untuk `qa_petugas_a`).
- **Test Data:** Nama `Warga A Update`, Email valid, No HP `081234567891`.
- **Lokasi Menu:** Tab **Profil** → tombol **Edit Profil**.

**Langkah pengujian:**
1. Tekan **Edit Profil**, ubah Nama Lengkap dan Nomor HP, lalu tekan **SIMPAN PERUBAHAN**.
2. Tarik untuk refresh (`Pull-to-refresh`) dan tutup-buka aplikasi untuk memastikan data tersimpan permanen di server.
3. Uji negatif via Postman: kirim `role: "super_admin"` di payload `PUT /api/mobile/profile` → pastikan `role` tetap tidak berubah.

**Expected Result:**
- Profil langsung terbarui pada UI, tersimpan di tabel `users`, tercatat di `audit_logs`, dan field sensitif (`role`/`role_id`) tidak dapat dimanipulasi.

**Backend Verification:** `PUT /api/mobile/profile` → `200 OK`; cek tabel `users` & `audit_logs`.
**Postcondition / Cleanup:** Kembalikan nama/email awal jika diperlukan.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-AJU-11 — Perbaiki & Ajukan Ulang Pengajuan (`perbaikan` / `ditolak`)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_b`
- **Platform:** Flutter Warga
- **Precondition:** Akun memiliki pengajuan berstatus `perbaikan` atau `ditolak` dengan `catatan_admin` terisi.
- **Test Data:** Perbarui alamat & RT/RW, uji submit tanpa ganti KTP (opsional) dan dengan ganti KTP baru.
- **Lokasi Menu:** Tab **Profil** → **Status Pengajuan Retribusi** → tombol **Perbaiki & Ajukan Ulang**.

**Langkah pengujian:**
1. Buka **Status Pengajuan**, pastikan banner catatan admin tampil jelas dan tombol **Perbaiki & Ajukan Ulang** hanya muncul pada status `perbaikan`/`ditolak`.
2. Tekan **Perbaiki & Ajukan Ulang** → pastikan seluruh field lama ter-prefill (termasuk Kecamatan & Desa tanpa crash) dan **tidak ada** field NPWP/NIB.
3. Perbaiki data lalu kirim tanpa mengganti KTP (atau dengan KTP baru).
4. Verifikasi status kembali ke `menunggu` dan histori tercatat pada Web Admin.

**Expected Result:**
- Pengajuan berhasil diperbarui (`200 OK`), dokumen KTP privat tetap aman, dan percobaan memperbaiki pengajuan milik warga lain ditolak `403`.

**Backend Verification:** `POST /api/mobile/warga/pengajuan/{id}/perbaiki` → `200 OK`; tabel `pengajuan_wajib_retribusis` & `histori_pengajuans`.
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WRG-PROF-09 — Pusat Bantuan Dinamis via `/api/mobile/app-config` (Bebas Dummy)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Edge Case
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** Kontak diatur melalui Web Admin `/admin/pengaturan`.
- **Test Data:** Kondisi WA terisi vs WA dikosongkan + kondisi offline.
- **Lokasi Menu:** Tab **Profil** → **Pusat Bantuan & FAQ**.

**Langkah pengujian:**
1. Buka **Pusat Bantuan & FAQ** saat online → pastikan nama instansi, WA, email, alamat, dan jam operasional sesuai pengaturan Web Admin.
2. Kosongkan WA di Web Admin lalu pull-to-refresh halaman Pusat Bantuan → pastikan tile WhatsApp disembunyikan (tidak muncul nomor fiktif).

**Expected Result:**
- Seluruh kontak bersumber dari backend `/api/mobile/app-config` dan tidak pernah menampilkan nomor WhatsApp dummy.

**Backend Verification:** `GET /api/mobile/app-config` → `200 OK`.
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
