# 04 — Pengujian Web Admin (`dashboard-Retribusi-Kudus`)

Dokumen ini mencakup seluruh test case untuk modul Web Admin pada `http://127.0.0.1:8000/admin`.
Seluruh menu, tombol, dan route mengikuti implementasi terbaru pada `routes/web.php` dan `resources/views/layouts/admin.blade.php`.

> [!NOTE]
> **Catatan Kejujuran Implementasi Saat Ini:**
> - **Dashboard (`/admin/dashboard`):** Saat ini menampilkan **4 kartu ringkasan** (`Pengajuan Menunggu`, `Wajib Retribusi Aktif`, `Tagihan Belum Bayar`, `Total Pendapatan`). Komponen **Grafik Pendapatan**, kartu **Total Tunggakan (Rp)**, dan tabel **Pembayaran Terbaru** pada dashboard **belum tersedia di UI** — diuji secara eksplisit pada `TC-DASH-04` dan `TC-DASH-05` dengan status catatan `Not Implemented`.
> - **Master Wilayah (`/admin/wilayah`):** Saat ini menyediakan CRUD **Kecamatan**. Pengelolaan **Desa** belum memiliki halaman CRUD terpisah (data Desa dikelola melalui `DesaSeeder`) — diuji pada `TC-WIL-04`.

---

## A. Authentication & RBAC Login

### TC-AUTH-01 — Login Berhasil sebagai Super Admin
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin` (`super_admin`)
- **Platform:** Web Admin
- **Precondition:** Server Laravel berjalan (`http://127.0.0.1:8000`), `ManualTestingSeeder` sudah dijalankan, ekstensi PHP `gd` aktif agar gambar captcha tampil.
- **Test Data:** Username `qa_superadmin`, Password `Password123!`, Captcha sesuai gambar.
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Buka browser dan kunjungi `http://127.0.0.1:8000/login`.
2. Masukkan `qa_superadmin` pada kolom Username/Email.
3. Masukkan `Password123!` pada kolom Password.
4. Ketik kode captcha yang muncul pada gambar `/captcha-image`.
5. Klik tombol **Masuk / Login**.

**Expected Result:**
- Berhasil redirect ke `/admin/dashboard` (bukan error `Route [home] not defined`).
- Sidebar menampilkan seluruh menu Utama, Data Master, Operasional, Laporan & Audit, dan Sistem.
- Nama user `Super Admin QA` tampil di header/profil.

**Backend Verification:**
- Endpoint: `POST /login` → `302 Found` ke `/admin/dashboard` (`GET /admin/dashboard` → `200 OK`).
- Tabel: `sessions` (1 baris sesi baru), `audit_logs` (jika tercatat).
- SQL read-only: `SELECT id, username, role, role_id FROM users WHERE username = 'qa_superadmin';`

**Postcondition / Cleanup:** Biarkan login untuk smoke test atau klik **Logout** sebelum masuk TC berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-02 — Login Gagal dengan Password Salah
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Berada di halaman `/login` dalam kondisi belum login.
- **Test Data:** Username `qa_superadmin`, Password `SalahPassword999!`, Captcha valid.
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Isi Username `qa_superadmin` dan Password `SalahPassword999!`.
2. Isi Captcha yang sesuai gambar.
3. Klik **Masuk / Login**.

**Expected Result:**
- Tetap berada di `/login` dengan pesan error kredensial salah (tanpa membeberkan apakah username atau password yang salah secara teknis).
- Captcha diperbarui (tidak bisa dipakai ulang).

**Backend Verification:**
- Endpoint: `POST /login` → `302 Found` kembali ke `/login` dengan session error.
- Tidak ada sesi autentikasi aktif untuk user.

**Postcondition / Cleanup:** Tidak ada perubahan data.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-03 — Login Gagal dengan Akun Tidak Terdaftar
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** Guest
- **Platform:** Web Admin
- **Precondition:** Berada di `/login`.
- **Test Data:** Username `akun_tidak_ada_999`, Password `Password123!`, Captcha valid.
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Isi Username `akun_tidak_ada_999`, Password `Password123!`, dan Captcha valid.
2. Klik **Masuk / Login**.

**Expected Result:**
- Login ditolak dengan pesan validasi autentikasi gagal yang aman.
- Tidak terjadi HTTP 500.

**Backend Verification:**
- Endpoint: `POST /login` → `302 Found` ke `/login`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-04 — Validasi Captcha Salah atau Kosong
- **Prioritas:** High
- **Jenis pengujian:** Negative / Security
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Berada di `/login`.
- **Test Data:** Username `qa_superadmin`, Password `Password123!`, Captcha `ZZZZZ` (salah).
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Masukkan username dan password benar.
2. Masukkan captcha salah `ZZZZZ`, klik **Masuk / Login**.
3. Ulangi dengan mengosongkan kolom captcha.

**Expected Result:**
- Sistem menolak login dengan pesan error captcha tidak sesuai / wajib diisi.
- User tidak dapat masuk ke dashboard meski password benar.

**Backend Verification:**
- Endpoint: `POST /login` → `302 Found` kembali ke `/login` dengan validation error `captcha`.

**Postcondition / Cleanup:** Refresh captcha sebelum login normal.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-05 — Rate Limiting Login Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Security
- **Role:** Guest
- **Platform:** Web Admin
- **Precondition:** Gunakan IP lokal yang sama, belum terkena limit.
- **Test Data:** 11 kali percobaan `POST /login` berturut-turut dalam 1 menit dengan password salah.
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Lakukan percobaan login gagal berulang kali (hingga 11 kali dalam < 60 detik).
2. Amati respons pada percobaan ke-11.

**Expected Result:**
- Mulai percobaan ke-11, server memblokir permintaan dengan pesan terlalu banyak percobaan (*Too Many Requests*).

**Backend Verification:**
- Endpoint: `POST /login` (`throttle:auth-login`, 10/menit) → `429 Too Many Requests`.

**Postcondition / Cleanup:** Tunggu 60 detik atau jalankan `php artisan cache:clear` sebelum melanjutkan pengujian login.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-06 — Logout Web Admin & Invalidate Session
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Sudah login di Web Admin.
- **Test Data:** Sesi aktif `qa_superadmin`.
- **Lokasi Menu:** Tombol **Logout** pada header/sidebar Web Admin.

**Langkah pengujian:**
1. Klik tombol **Logout**.
2. Setelah diarahkan ke `/login`, tekan tombol **Back** browser atau ketik langsung `http://127.0.0.1:8000/admin/dashboard`.

**Expected Result:**
- Logout berhasil dan mengarah ke `/login`.
- Akses ulang `/admin/dashboard` langsung dialihkan kembali ke `/login` (sesi tidak aktif lagi).

**Backend Verification:**
- Endpoint: `POST /logout` → `302 Found` ke `/login`.
- Tabel `sessions`: session ID lama terhapus/di-regenerate.

**Postcondition / Cleanup:** Sesi bersih.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-07 — Session Expiry pada Web Admin
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case / Security
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Sudah login di `/admin/dashboard`.
- **Test Data:** Hapus baris sesi aktif di tabel `sessions` atau hapus cookie sesi browser.
- **Lokasi Menu:** `/admin/dashboard` → klik menu apa pun (misal `/admin/tagihan`).

**Langkah pengujian:**
1. Login sebagai `qa_superadmin`.
2. Buka DevTools browser → Application → Cookies → hapus cookie `laravel_session` (simulasi sesi kedaluwarsa).
3. Klik menu **Tagihan** atau refresh halaman.

**Expected Result:**
- Sistem otomatis mengarahkan user kembali ke `/login` tanpa menampilkan error stack trace.

**Backend Verification:**
- Endpoint: `GET /admin/tagihan` → `302 Found` ke `/login`.

**Postcondition / Cleanup:** Login ulang jika diperlukan.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-08 — Login Setiap Role Web Admin (Least Privilege Verification)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_admindinas`, `qa_bendahara`, `qa_pimpinan`, `qa_auditor` (custom role), serta `qa_warga_a` & `qa_petugas_a` (negatif).
- **Platform:** Web Admin
- **Precondition:** Logout sebelum setiap pergantian akun.
- **Test Data:** Password `Password123!` untuk semua akun.
- **Lokasi Menu:** `/login`

**Langkah pengujian:**
1. Login dengan `qa_admindinas` → catat apakah berhasil masuk `/admin/dashboard` & menu yang tampil. Logout.
2. Login dengan `qa_bendahara` → verifikasi berhasil masuk dashboard dan menu keuangan (`Tagihan`, `Pembayaran`, `Setoran Petugas`, `Laporan`) tampil. Logout.
3. Login dengan `qa_pimpinan` → verifikasi berhasil masuk dashboard (read-only). Logout.
4. Login dengan `qa_auditor` (custom role `auditor_testing`) → verifikasi berhasil masuk dashboard dan hanya tampil `Dashboard`, `Laporan`, `Audit Log`. Logout.
5. Coba login di `/login` memakai `qa_warga_a` dan `qa_petugas_a`.

**Expected Result:**
- `admin_dinas`, `bendahara`, `pimpinan`, dan custom role `auditor_testing` **semuanya berhasil** masuk ke `/admin/dashboard` (perbaikan bug `User::isAdmin()` & `AdminMiddleware`).
- `qa_warga_a` (`user`) dan `qa_petugas_a` (`petugas`) **ditolak** masuk Web Admin (kembali ke `/login` dengan pesan error atau `403`).

**Backend Verification:**
- `User::canAccessAdminPanel()` mengecek role/permission dari DB.
- SQL read-only: `SELECT u.username, u.role, r.name AS role_rel FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.username LIKE 'qa_%';`

**Postcondition / Cleanup:** Logout dari akun terakhir.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-09 — Percobaan Akses Dashboard & Modul Admin Tanpa Autentikasi
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** Guest (belum login)
- **Platform:** Web Admin
- **Precondition:** Browser Incognito / belum login.
- **Test Data:** URL `/admin/dashboard`, `/admin/pengajuan`, `/admin/pembayaran`, `/admin/pengguna`, `/admin/setoran`.
- **Lokasi Menu:** Address bar browser.

**Langkah pengujian:**
1. Buka jendela Incognito.
2. Akses langsung masing-masing URL: `/admin/dashboard`, `/admin/pengajuan`, `/admin/pembayaran`, `/admin/pengguna`, `/admin/setoran`.

**Expected Result:**
- Seluruh URL langsung redirect ke `/login`. Tidak ada data sensitif yang tampil.

**Backend Verification:**
- Middleware `auth` & `admin` mengembalikan `302 Found` ke `/login`.

**Postcondition / Cleanup:** Tutup Incognito.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-AUTH-10 — Percobaan Akses Halaman Tanpa Permission (Direct URL)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_auditor` (hanya `dashboard.view`, `laporan.view`, `audit.view`) & `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_auditor`.
- **Test Data:** Direct URL `/admin/pengajuan`, `/admin/pembayaran`, `/admin/pengguna`, `/admin/roles`, `/admin/wilayah`.
- **Lokasi Menu:** Address bar browser.

**Langkah pengujian:**
1. Login sebagai `qa_auditor`.
2. Ketik langsung `http://127.0.0.1:8000/admin/pengajuan` di address bar.
3. Ulangi untuk `/admin/pembayaran`, `/admin/pengguna`, `/admin/roles`, `/admin/wilayah`.
4. Logout, login sebagai `qa_bendahara`, lalu coba akses `/admin/pengguna` dan `/admin/roles`.

**Expected Result:**
- Seluruh URL tanpa permission ditolak dengan halaman **403 Forbidden** (perbaikan audit C3).

**Backend Verification:**
- HTTP Status `403 Forbidden` pada seluruh route yang tidak diizinkan bagi role tersebut.

**Postcondition / Cleanup:** Logout.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## B. Dashboard

### TC-DASH-01 — Verifikasi Statistik Wajib Retribusi Aktif & Pengajuan Menunggu
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Baseline `ManualTestingSeeder` aktif.
- **Test Data:** WR aktif = 3 (`WR-QA-BAE-0001`, `WR-QA-DAWE-0001`, `WR-QA-NOTARIF-01`), Pengajuan menunggu = 1 (`REG-QA-202609-0002`).
- **Lokasi Menu:** Sidebar → **Dashboard** (`/admin/dashboard`).

**Langkah pengujian:**
1. Login sebagai `qa_superadmin` dan buka `/admin/dashboard`.
2. Catat angka pada kartu **Wajib Retribusi Aktif** dan **Pengajuan Menunggu**.
3. Bandingkan dengan query database.

**Expected Result:**
- Angka pada UI **persis sama** dengan hasil query database.

**Backend Verification:**
- Endpoint: `GET /admin/dashboard` → `200 OK` (`Admin\DashboardController@index`).
- SQL read-only:
  ```sql
  SELECT COUNT(*) AS wr_aktif FROM wajib_retribusis WHERE status_aktif = 1;
  SELECT COUNT(*) AS pengajuan_menunggu FROM pengajuan_wajib_retribusis WHERE status_pengajuan = 'menunggu';
  ```

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-DASH-02 — Verifikasi Statistik Tagihan Belum Bayar
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder aktif (3 tagihan `belum_bayar`, 1 tagihan `dibatalkan`, 3 `lunas`).
- **Test Data:** Kartu **Tagihan Belum Bayar**.
- **Lokasi Menu:** `/admin/dashboard`

**Langkah pengujian:**
1. Catat angka pada kartu **Tagihan Belum Bayar**.
2. Pastikan tagihan berstatus `dibatalkan` (`INV-202605-000101`) **tidak** ikut terhitung.

**Expected Result:**
- Angka kartu sesuai jumlah baris `status = 'belum_bayar'` (baseline: `3`).

**Backend Verification:**
- SQL read-only: `SELECT COUNT(*) FROM tagihans WHERE status = 'belum_bayar';`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-DASH-03 — Verifikasi Total Pendapatan (Hanya Pembayaran Valid)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder memiliki 3 pembayaran valid masing-masing Rp 15.000 (total Rp 45.000).
- **Test Data:** Kartu **Total Pendapatan**.
- **Lokasi Menu:** `/admin/dashboard`

**Langkah pengujian:**
1. Catat nominal pada kartu **Total Pendapatan** di `/admin/dashboard`.
2. Bandingkan dengan hasil SUM database untuk `status_pembayaran = 'valid'`.
3. (Setelah `TC-BYR-07` membatalkan 1 pembayaran) cek ulang bahwa pembayaran `dibatalkan` tidak dihitung.

**Expected Result:**
- Nominal `Total Pendapatan` pada UI cocok 100% dengan `SUM(nominal_bayar)` berstatus `valid`.

**Backend Verification:**
- SQL read-only: `SELECT COALESCE(SUM(nominal_bayar),0) FROM pembayarans WHERE status_pembayaran = 'valid';`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-DASH-04 — Cek Ketersediaan Grafik Pendapatan & Pembayaran Terbaru *(Belum Tersedia di UI)*
- **Prioritas:** Low
- **Jenis pengujian:** Edge Case (Gap Verification)
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login di `/admin/dashboard`.
- **Test Data:** Halaman `resources/views/admin/dashboard.blade.php`.
- **Lokasi Menu:** `/admin/dashboard`

**Langkah pengujian:**
1. Amati seluruh elemen pada halaman `/admin/dashboard`.
2. Periksa apakah terdapat komponen grafik pendapatan, kartu total tunggakan (Rp), atau tabel pembayaran terbaru.

**Expected Result:**
- **Catatan Kejujuran:** Pada implementasi saat ini, `/admin/dashboard` hanya merender 4 kartu ringkasan (`Pengajuan Menunggu`, `Wajib Retribusi Aktif`, `Tagihan Belum Bayar`, `Total Pendapatan`). Grafik pendapatan & tabel pembayaran terbaru **belum diimplementasikan** pada view dashboard (rekap detail keuangan berada di menu **Laporan** & **Pembayaran**). Tandai sebagai `Blocked` / `Not Implemented` jika stakeholder mewajibkannya.

**Backend Verification:**
- File terkait: `dashboard-Retribusi-Kudus/resources/views/admin/dashboard.blade.php`, `app/Http/Controllers/Admin/DashboardController.php`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-DASH-05 — Akses Dashboard oleh Role Terbatas (`qa_pimpinan` & `qa_auditor`)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_pimpinan`, `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_pimpinan`, lalu ulangi sebagai `qa_auditor`.
- **Test Data:** Akun `qa_pimpinan` & `qa_auditor`.
- **Lokasi Menu:** `/admin/dashboard`

**Langkah pengujian:**
1. Login sebagai `qa_pimpinan` → buka `/admin/dashboard`.
2. Logout, login sebagai `qa_auditor` → buka `/admin/dashboard`.

**Expected Result:**
- Keduanya dapat melihat 4 kartu statistik dashboard tanpa error 403 atau 500.

**Backend Verification:**
- Endpoint: `GET /admin/dashboard` → `200 OK` (permission `dashboard.view`).

**Postcondition / Cleanup:** Logout.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## C. Master Wilayah

### TC-WIL-01 — Tambah Kecamatan Baru
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin` atau `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Nama Kecamatan: `Kecamatan QA Baru`.
- **Lokasi Menu:** Sidebar → **Data Master → Wilayah** (`/admin/wilayah`) → klik **+ Tambah Wilayah**.

**Langkah pengujian:**
1. Buka menu **Wilayah** (`/admin/wilayah`).
2. Klik tombol **+ Tambah** (`/admin/wilayah/create`).
3. Isi input `kecamatan` dengan `Kecamatan QA Baru`.
4. Klik **Simpan**.

**Expected Result:**
- Berhasil menyimpan tanpa error validasi field (perbaikan audit D1: input `name="kecamatan"`).
- Muncul flash message sukses dan `Kecamatan QA Baru` tampil pada tabel Wilayah.

**Backend Verification:**
- Endpoint: `POST /admin/wilayah` → `302 Found` ke `/admin/wilayah`.
- SQL read-only: `SELECT * FROM kecamatans WHERE kecamatan = 'Kecamatan QA Baru';`

**Postcondition / Cleanup:** Simpan data ini untuk `TC-WIL-02` dan `TC-WIL-03`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-02 — Edit Nama Kecamatan
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `Kecamatan QA Baru` dari `TC-WIL-01` tersedia.
- **Test Data:** Ubah menjadi `Kecamatan QA Revisi`.
- **Lokasi Menu:** `/admin/wilayah` → klik **Edit** pada `Kecamatan QA Baru`.

**Langkah pengujian:**
1. Klik **Edit** pada baris `Kecamatan QA Baru`.
2. Ubah nama menjadi `Kecamatan QA Revisi`.
3. Klik **Update / Simpan**.

**Expected Result:**
- Flash message sukses tampil, nama pada tabel berubah menjadi `Kecamatan QA Revisi`.

**Backend Verification:**
- Endpoint: `PUT /admin/wilayah/{id}` → `302 Found`.
- SQL read-only: `SELECT * FROM kecamatans WHERE kecamatan = 'Kecamatan QA Revisi';`

**Postcondition / Cleanup:** Biarkan untuk `TC-WIL-03`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-03 — Hapus Kecamatan yang Tidak Memiliki Relasi
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `Kecamatan QA Revisi` belum memiliki Desa/WR/Penugasan.
- **Test Data:** Baris `Kecamatan QA Revisi`.
- **Lokasi Menu:** `/admin/wilayah` → tombol **Hapus**.

**Langkah pengujian:**
1. Klik tombol **Hapus** pada `Kecamatan QA Revisi`.
2. Konfirmasi penghapusan.

**Expected Result:**
- Data terhapus dengan flash message sukses dan hilang dari daftar.

**Backend Verification:**
- Endpoint: `DELETE /admin/wilayah/{id}` → `302 Found`.
- SQL read-only: `SELECT COUNT(*) FROM kecamatans WHERE kecamatan = 'Kecamatan QA Revisi';` → `0`.

**Postcondition / Cleanup:** Data uji bersih.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-04 — Pengelolaan Desa *(Catatan: Belum Ada CRUD Terpisah)*
- **Prioritas:** Low
- **Jenis pengujian:** Edge Case (Gap Verification)
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login di Web Admin.
- **Test Data:** Daftar Desa yang muncul di dropdown (misal form WR, Petugas, TPS).
- **Lokasi Menu:** `/admin/wilayah` & `/admin/petugas/create`.

**Langkah pengujian:**
1. Periksa menu **Wilayah** (`/admin/wilayah`): konfirmasi hanya menampilkan daftar Kecamatan (tidak ada CRUD Desa).
2. Buka `/admin/petugas/create` atau `/admin/tps/create` dan pilih Kecamatan `Bae`.
3. Verifikasi dropdown **Desa** terisi otomatis (Dersalam, Karangbener, dll. dari `DesaSeeder`).

**Expected Result:**
- Dropdown Desa bekerja dinamis berdasarkan Kecamatan yang dipilih.
- **Catatan:** Halaman CRUD khusus Desa belum tersedia (temuan audit D9: *PARTIALLY FIXED*, menggunakan `DesaSeeder`).

**Backend Verification:**
- Endpoint dropdown AJAX: `GET /admin/desa-by-kecamatan/{kecamatanId}` → `200 OK` (JSON daftar desa).
- SQL read-only: `SELECT COUNT(*) FROM desas;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-05 — Validasi Kecamatan Duplikat & Kosong
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Kecamatan `Bae` sudah ada di database.
- **Test Data:** Input `Bae` (duplikat) dan input kosong `""`.
- **Lokasi Menu:** `/admin/wilayah/create`.

**Langkah pengujian:**
1. Submit form dengan input kosong → amati pesan error.
2. Submit form dengan input `Bae` → amati pesan error.

**Expected Result:**
- Keduanya ditolak oleh validasi Laravel dengan pesan error yang jelas pada form (bukan error SQL 500).

**Backend Verification:**
- Endpoint: `POST /admin/wilayah` → `302 Found` kembali ke form dengan validation error `kecamatan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-06 — Proteksi Hapus Kecamatan yang Masih Digunakan (Relasi Desa/WR)
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Kecamatan `Bae` masih memiliki Desa (`Dersalam`), WR (`WR-QA-BAE-0001`), dan Penugasan.
- **Test Data:** Baris Kecamatan `Bae`.
- **Lokasi Menu:** `/admin/wilayah`.

**Langkah pengujian:**
1. Klik tombol **Hapus** pada Kecamatan `Bae` dan konfirmasi.

**Expected Result:**
- Penghapusan **ditolak** secara aman dengan flash message error (tidak terjadi crash SQL foreign key constraint 500).
- Kecamatan `Bae` beserta seluruh desa dan WR-nya tetap utuh.

**Backend Verification:**
- Endpoint: `DELETE /admin/wilayah/{id_bae}` → `302 Found` dengan session `error`.
- SQL read-only: `SELECT COUNT(*) FROM kecamatans WHERE kecamatan = 'Bae';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-07 — Verifikasi Route `/admin/wilayah/{id}` (No `show()` Crash 500)
- **Prioritas:** Medium
- **Jenis pengujian:** Negative / Edge Case
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login di Web Admin.
- **Test Data:** URL `/admin/wilayah/1` (dan `/admin/tarif/1`, `/admin/jenis-retribusi/1`).
- **Lokasi Menu:** Address bar browser.

**Langkah pengujian:**
1. Akses `http://127.0.0.1:8000/admin/wilayah/1` via browser (GET).
2. Ulangi untuk `/admin/tarif/1` dan `/admin/jenis-retribusi/1`.

**Expected Result:**
- Mengembalikan `404 Not Found` atau `405 Method Not Allowed` secara bersih — **tidak** crash `BadMethodCallException: Method show does not exist` (HTTP 500) (perbaikan audit D8).

**Backend Verification:**
- `routes/web.php` menggunakan `->except(['show'])`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## D. Jenis Retribusi & Tarif

### TC-TARIF-01 — Tambah, Edit, dan Hapus Jenis Retribusi
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Kode `QA_TEST`, Nama `Pasar Testing` → Edit menjadi `Pasar Testing Revisi` → Hapus.
- **Lokasi Menu:** Sidebar → **Data Master → Jenis Retribusi** (`/admin/jenis-retribusi`).

**Langkah pengujian:**
1. Klik **+ Tambah**, isi Kode `QA_TEST`, Nama `Pasar Testing`, klik **Simpan**.
2. Klik **Edit** pada `QA_TEST`, ubah Nama menjadi `Pasar Testing Revisi`, klik **Simpan**.
3. Klik **Hapus** pada `QA_TEST` dan konfirmasi.

**Expected Result:**
- Create, Update, dan Delete berhasil tanpa error, masing-masing menampilkan flash message sukses.

**Backend Verification:**
- Endpoints: `POST /admin/jenis-retribusi`, `PUT /admin/jenis-retribusi/{id}`, `DELETE /admin/jenis-retribusi/{id}` → `302 Found`.
- Tabel: `jenis_retribusis`.

**Postcondition / Cleanup:** Data `QA_TEST` sudah terhapus.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-02 — Tambah Tarif Baru dengan `satuan`, `periode`, dan `is_aktif`
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Jenis Retribusi `UMKM` tersedia.
- **Test Data:** Jenis `UMKM`, Nominal `35000`, Satuan `bulan`, Periode `2027`, Status `Aktif` (`is_aktif=1`).
- **Lokasi Menu:** Sidebar → **Data Master → Tarif** (`/admin/tarif`) → **+ Tambah Tarif**.

**Langkah pengujian:**
1. Buka `/admin/tarif/create`.
2. Pilih Jenis Retribusi `UMKM`.
3. Isi Nominal `35000`, Satuan `bulan`, Periode `2027`, centang/pilih `Aktif`.
4. Klik **Simpan**.

**Expected Result:**
- Tarif tersimpan tanpa crash SQL `satuan`/`periode` NOT NULL (perbaikan audit D2).
- Baris tarif baru muncul di tabel lengkap dengan kolom Nominal, Satuan, Periode, dan badge Aktif.

**Backend Verification:**
- Endpoint: `POST /admin/tarif` → `302 Found`.
- SQL read-only: `SELECT * FROM tarifs WHERE periode = 2027 AND nominal = 35000;`

**Postcondition / Cleanup:** Simpan untuk `TC-TARIF-03`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-03 — Edit Tarif & Aktivasi / Penonaktifan (`is_aktif`)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Tarif `UMKM` periode `2027` dari `TC-TARIF-02` tersedia.
- **Test Data:** Ubah nominal ke `40000`, ubah `is_aktif` ke Nonaktif (`0`), lalu hapus setelah verifikasi.
- **Lokasi Menu:** `/admin/tarif` → **Edit**.

**Langkah pengujian:**
1. Klik **Edit** pada tarif `UMKM` periode `2027`.
2. Ubah Nominal ke `40000` dan set status menjadi **Nonaktif**.
3. Klik **Simpan** dan verifikasi badge berubah menjadi **Nonaktif**.
4. Hapus tarif uji `2027` tersebut agar tidak mengubah tarif baseline `2026`.

**Expected Result:**
- Perubahan nominal dan toggle `is_aktif` tersimpan akurat di database.

**Backend Verification:**
- Endpoint: `PUT /admin/tarif/{id}` → `302 Found`.
- SQL read-only: `SELECT nominal, satuan, periode, is_aktif FROM tarifs WHERE periode = 2027;`

**Postcondition / Cleanup:** Tarif 2027 dihapus.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-04 — Validasi Nominal Tarif Negatif / Nol / Non-Numerik
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Berada di `/admin/tarif/create`.
- **Test Data:** Nominal `-5000`, kemudian `0`, kemudian `abc`.
- **Lokasi Menu:** `/admin/tarif/create`.

**Langkah pengujian:**
1. Isi Nominal `-5000`, Satuan `bulan`, Periode `2026`, klik **Simpan**.
2. Ulangi dengan `0` dan teks `abc`.

**Expected Result:**
- Seluruh input tidak valid ditolak dengan pesan validasi yang jelas pada kolom nominal; tidak tersimpan ke DB.

**Backend Verification:**
- Endpoint: `POST /admin/tarif` → `302 Found` dengan validation error `nominal`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-05 — Pagination & Pencarian pada Jenis Retribusi dan Tarif
- **Prioritas:** Low
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Berada di `/admin/jenis-retribusi` dan `/admin/tarif`.
- **Test Data:** Kata kunci pencarian `RT` atau `UMKM` (jika tersedia kolom search), serta link pagination `links()`.
- **Lokasi Menu:** `/admin/jenis-retribusi`, `/admin/tarif`.

**Langkah pengujian:**
1. Buka `/admin/jenis-retribusi`, periksa tidak ada error Blade/JS dan pagination component (`links()`) dirender bila data melebihi batas halaman (perbaikan audit D8).
2. Uji pencarian/filter jika tersedia di halaman.

**Expected Result:**
- Halaman termuat dengan `200 OK`, bebas error console JS, dan pagination bekerja normal.

**Backend Verification:**
- Endpoints: `GET /admin/jenis-retribusi`, `GET /admin/tarif` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-06 — Proteksi Hapus Jenis Retribusi yang Masih Dipakai WR/Tarif
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Jenis `RT` masih digunakan oleh tarif & WR `WR-QA-BAE-0001`.
- **Test Data:** Baris Jenis Retribusi `RT`.
- **Lokasi Menu:** `/admin/jenis-retribusi`.

**Langkah pengujian:**
1. Klik **Hapus** pada jenis `RT` dan konfirmasi.

**Expected Result:**
- Sistem menolak penghapusan atau menampilkan pesan error aman tanpa merusak data WR/tarif existing.

**Backend Verification:**
- Endpoint: `DELETE /admin/jenis-retribusi/{id_rt}`.
- SQL read-only: `SELECT COUNT(*) FROM jenis_retribusis WHERE kode = 'RT';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TARIF-07 — Verifikasi Tarif Aktif & Periode Dipakai Saat Generate Tagihan
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Jenis `RT` memiliki 2 tarif: periode `2024` = Rp 10.000 (`is_aktif=false`) dan periode `2026` = Rp 15.000 (`is_aktif=true`).
- **Test Data:** Generate tagihan untuk `WR-QA-BAE-0001` bulan `11` tahun `2026`.
- **Lokasi Menu:** `/admin/tagihan` → **+ Tambah / Generate Tagihan**.

**Langkah pengujian:**
1. Generate tagihan bulan `11` tahun `2026` untuk `WR-QA-BAE-0001` (Jenis `RT`).
2. Periksa nominal tagihan yang terbentuk.

**Expected Result:**
- Nominal tagihan **Rp 15.000** (menggunakan tarif aktif 2026), **bukan** Rp 10.000 (tarif nonaktif 2024) (perbaikan audit D6).

**Backend Verification:**
- `Tarif::resolveActiveTarif($jenisId, 2026)` mengembalikan nominal `15000`.
- SQL read-only: `SELECT nomor_tagihan, nominal, status FROM tagihans WHERE bulan = 11 AND tahun = 2026;`

**Postcondition / Cleanup:** Hapus atau batalkan tagihan bulan 11 setelah selesai verifikasi jika diperlukan untuk TC selanjutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## E. Wajib Retribusi & Pengajuan

### TC-WR-01 — Melihat Daftar & Filter Wajib Retribusi
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder aktif (3 WR aktif).
- **Test Data:** Kata kunci `WR-QA-BAE-0001`.
- **Lokasi Menu:** Sidebar → **Operasional → Wajib Retribusi** (`/admin/wajib-retribusi`).

**Langkah pengujian:**
1. Buka `/admin/wajib-retribusi`.
2. Periksa tabel menampilkan `WR-QA-BAE-0001`, `WR-QA-DAWE-0001`, dan `WR-QA-NOTARIF-01`.
3. Gunakan pencarian / filter jika tersedia.

**Expected Result:**
- Daftar WR tampil akurat lengkap dengan Kode WR, Nama, Wilayah, Jenis Retribusi, dan Status Aktif.

**Backend Verification:**
- Endpoint: `GET /admin/wajib-retribusi` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-02 — Tambah & Ubah Data Wajib Retribusi Manual (Normalisasi RW)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Nama `WR Manual QA`, NIK `3319000000000088`, Kecamatan `Bae`, Desa `Dersalam`, RT `5`, RW `2`, Jenis `RT`, No HP `081234567888`.
- **Lokasi Menu:** `/admin/wajib-retribusi/create` → lalu **Edit**.

**Langkah pengujian:**
1. Klik **+ Tambah Wajib Retribusi**.
2. Isi seluruh field wajib termasuk RW `2` (1 digit) dan RT `5`, klik **Simpan**.
3. Periksa hasil tersimpan lalu klik **Edit**, ubah alamat menjadi `Jl. Revisi QA No. 2`, klik **Simpan**.

**Expected Result:**
- WR berhasil dibuat dan diedit.
- Kolom `rw` otomatis ternormalisasi menjadi `002` (3 digit) dan `qr_code` terisi otomatis format `WRQR-...` (tanpa NIK).

**Backend Verification:**
- Endpoints: `POST /admin/wajib-retribusi`, `PUT /admin/wajib-retribusi/{id}` → `302 Found`.
- SQL read-only: `SELECT kode, qr_code, rw, alamat FROM wajib_retribusis WHERE nik = '3319000000000088';`

**Postcondition / Cleanup:** Hapus WR manual uji (`3319000000000088`) setelah selesai jika tidak dibutuhkan lagi.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-03 — Melihat Detail Wajib Retribusi & Cek Riwayat Tagihan/Pembayaran
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `WR-QA-BAE-0001` tersedia.
- **Test Data:** Baris `WR-QA-BAE-0001`.
- **Lokasi Menu:** `/admin/wajib-retribusi` → klik **Detail** (`/admin/wajib-retribusi/{id}`).

**Langkah pengujian:**
1. Klik **Detail** pada `WR-QA-BAE-0001`.
2. Periksa informasi identitas: Kode, Nama, NIK, Jenis, Kecamatan, Desa, Alamat, RT/RW (`001`/`002`), No HP, Status Aktif.
3. Buka menu **Tagihan** dan **Pembayaran** untuk memverifikasi riwayat tagihan (`INV-202606..202610`) dan pembayaran WR tersebut.

**Expected Result:**
- Halaman detail termuat bersih (`200 OK`) dengan data lengkap dan akurat.
- *(Catatan: riwayat tagihan & pembayaran dilihat pada menu Tagihan dan Pembayaran masing-masing.)*

**Backend Verification:**
- Endpoint: `GET /admin/wajib-retribusi/{id}` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-04 — Nonaktifkan Status Wajib Retribusi (Dampak ke Generate Tagihan)
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Terdapat 1 WR uji.
- **Test Data:** Ubah `status_aktif` menjadi `Nonaktif` (`0`) pada WR uji sementara.
- **Lokasi Menu:** `/admin/wajib-retribusi/{id}/edit`.

**Langkah pengujian:**
1. Edit WR uji sementara, ubah status menjadi **Nonaktif**, simpan.
2. Jalankan generate tagihan massal periode baru.

**Expected Result:**
- WR nonaktif **tidak** dibuatkan tagihan baru oleh proses generate massal.

**Backend Verification:**
- SQL read-only: `SELECT status_aktif FROM wajib_retribusis WHERE id = {id};` → `0`.

**Postcondition / Cleanup:** Kembalikan status aktif bila memakai WR utama.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-05 — Melihat Daftar Pengajuan dari Mobile
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder memiliki `REG-QA-202609-0002` (`menunggu`) dan `REG-QA-202609-0003` (`ditolak`).
- **Test Data:** Pengajuan `REG-QA-202609-0002` milik `qa_warga_b`.
- **Lokasi Menu:** Sidebar → **Operasional → Pengajuan** (`/admin/pengajuan`).

**Langkah pengujian:**
1. Buka `/admin/pengajuan`.
2. Periksa kolom Nomor Pengajuan, Nama Pemohon, Jenis Retribusi, Wilayah, dan Status badge.

**Expected Result:**
- Seluruh pengajuan tampil sesuai statusnya (`menunggu`, `disetujui`, `ditolak`).

**Backend Verification:**
- Endpoint: `GET /admin/pengajuan` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-06 — Preview Dokumen KTP Privat di Halaman Review Pengajuan
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Pengajuan `REG-QA-202609-0002` memiliki dokumen KTP tersimpan di private storage (`private_dokumen_pengajuan/qa_ktp_dummy.png`).
- **Test Data:** Dokumen KTP `REG-QA-202609-0002`.
- **Lokasi Menu:** `/admin/pengajuan` → klik **Review / Edit** pada `REG-QA-202609-0002`.

**Langkah pengujian:**
1. Buka halaman review pengajuan `REG-QA-202609-0002`.
2. Periksa bagian **Dokumen Pendukung (KTP)**: klik link/preview dokumen.
3. Salin URL preview dokumen (`/admin/pengajuan/dokumen/{id}`), buka di jendela Incognito (tanpa login).
4. Coba juga akses langsung URL publik `http://127.0.0.1:8000/storage/private_dokumen_pengajuan/qa_ktp_dummy.png`.

**Expected Result:**
- Admin berizin dapat melihat/mengunduh preview KTP dengan `200 OK` (perbaikan audit A3).
- Jendela Incognito diarahkan ke `/login` (tidak bisa diakses publik).
- URL publik `/storage/private_dokumen_pengajuan/...` mengembalikan `404 Not Found`.

**Backend Verification:**
- Endpoint: `GET /admin/pengajuan/dokumen/{dokumen}` → `200 OK` (admin berizin), `302` (guest), `403` (user tanpa permission `pengajuan.view`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-07 — Menyetujui Pengajuan & Pembuatan Wajib Retribusi Atomik
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Pengajuan `REG-QA-202609-0002` (`qa_warga_b`) berstatus `menunggu`.
- **Test Data:** Status `disetujui`, Catatan Admin `Dokumen lengkap, disetujui QA`.
- **Lokasi Menu:** `/admin/pengajuan/{id}/edit`.

**Langkah pengujian:**
1. Buka review `REG-QA-202609-0002`.
2. Ubah status menjadi **Disetujui**, isi catatan `Dokumen lengkap, disetujui QA`.
3. Klik **Simpan / Update**.
4. Buka menu **Wajib Retribusi** (`/admin/wajib-retribusi`).

**Expected Result:**
- Status pengajuan berubah menjadi `disetujui`.
- Secara otomatis dan atomik tercipta 1 record `wajib_retribusis` baru untuk `qa_warga_b` dengan `status_aktif = true`, `qr_code` valid (`WRQR-...`), `rw = '003'`, dan `tps_id` terhubung bila ada TPS pada wilayah tersebut.
- Tercatat 1 baris baru pada `histori_pengajuans` dan `audit_logs`.

**Backend Verification:**
- Endpoint: `PUT /admin/pengajuan/{id}` → `302 Found`.
- SQL read-only:
  ```sql
  SELECT kode, qr_code, rw, status_aktif FROM wajib_retribusis WHERE nik = '3319000000000002';
  SELECT * FROM histori_pengajuans WHERE pengajuan_id = (SELECT id FROM pengajuan_wajib_retribusis WHERE nomor_pengajuan = 'REG-QA-202609-0002');
  ```

**Postcondition / Cleanup:** Catat hasil untuk pengujian `TC-WR-09` (anti-duplikat).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-08 — Menolak Pengajuan & Pemeriksaan Histori Pengajuan
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Terdapat 1 pengajuan baru berstatus `menunggu` (buat dari Flutter Warga di `TC-WRG-AJU-01` atau gunakan data pengajuan uji).
- **Test Data:** Status `ditolak`, Catatan `Alamat belum lengkap, mohon perbaiki`.
- **Lokasi Menu:** `/admin/pengajuan/{id}/edit`.

**Langkah pengujian:**
1. Buka review pengajuan berstatus `menunggu`.
2. Pilih status **Ditolak** dan isi catatan penolakan.
3. Klik **Simpan**.

**Expected Result:**
- Status pengajuan berubah menjadi `ditolak` beserta catatan admin.
- **Tidak** ada record `wajib_retribusis` baru yang dibuat.
- Baris histori penolakan tercatat pada `histori_pengajuans`.

**Backend Verification:**
- SQL read-only: `SELECT status, catatan FROM histori_pengajuans ORDER BY id DESC LIMIT 5;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-09 — Pencegahan Duplikasi Wajib Retribusi Jika Pengajuan Disetujui Ulang
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `REG-QA-202609-0002` sudah disetujui di `TC-WR-07`.
- **Test Data:** Pengajuan `REG-QA-202609-0002`.
- **Lokasi Menu:** `/admin/pengajuan/{id}/edit`.

**Langkah pengujian:**
1. Buka kembali halaman edit `REG-QA-202609-0002`.
2. Ubah catatan menjadi `Cek ulang catatan`, biarkan status `disetujui`, lalu klik **Simpan**.

**Expected Result:**
- Tidak terjadi error duplikasi dan **tidak** membuat baris `wajib_retribusis` kedua untuk pengajuan yang sama (jumlah WR untuk `pengajuan_id` tersebut tetap 1).

**Backend Verification:**
- SQL read-only: `SELECT COUNT(*) FROM wajib_retribusis WHERE pengajuan_id = (SELECT id FROM pengajuan_wajib_retribusis WHERE nomor_pengajuan = 'REG-QA-202609-0002');` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WR-10 — Histori Pengajuan Tampil pada Halaman Review Admin
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `REG-QA-202609-0002` sudah melewati status `menunggu` → `disetujui`.
- **Test Data:** Pengajuan `REG-QA-202609-0002`.
- **Lokasi Menu:** `/admin/pengajuan/{id}/edit`.

**Langkah pengujian:**
1. Buka `/admin/pengajuan/{id}/edit` untuk `REG-QA-202609-0002`.
2. Gulir ke bagian **Histori Pengajuan**.

**Expected Result:**
- Riwayat perubahan status (`menunggu`, `disetujui`), catatan, waktu, dan user pelaku tampil rapi (perbaikan audit A6).

**Backend Verification:**
- Relasi `PengajuanWajibRetribusi::histori()` ter-load dengan eager loading.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## F. Tagihan

### TC-TAG-01 — Generate Tagihan Manual untuk 1 Wajib Retribusi
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `WR-QA-BAE-0001` belum memiliki tagihan untuk Bulan `12` Tahun `2026`.
- **Test Data:** WR `WR-QA-BAE-0001`, Bulan `12`, Tahun `2026`.
- **Lokasi Menu:** Sidebar → **Operasional → Tagihan** (`/admin/tagihan`) → **+ Tambah Tagihan**.

**Langkah pengujian:**
1. Buka `/admin/tagihan/create`.
2. Pilih WR `WR-QA-BAE-0001`, Bulan `12`, Tahun `2026`.
3. Klik **Simpan**.

**Expected Result:**
- Tagihan tercipta dengan format nomor standar `INV-202612-XXXXXX`, nominal otomatis Rp 15.000 (tarif aktif `RT` 2026), status `belum_bayar`.

**Backend Verification:**
- Endpoint: `POST /admin/tagihan` → `302 Found`.
- SQL read-only: `SELECT nomor_tagihan, nominal, status FROM tagihans WHERE bulan = 12 AND tahun = 2026;`

**Postcondition / Cleanup:** Biarkan untuk uji duplikasi `TC-TAG-04`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-02 — Generate Tagihan Massal dari Web Admin
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Terdapat WR aktif dengan tarif aktif (`WR-QA-BAE-0001`, `WR-QA-DAWE-0001`) dan 1 WR tanpa tarif (`WR-QA-NOTARIF-01`).
- **Test Data:** Bulan `1` Tahun `2027` (periode baru belum ada tagihan).
- **Lokasi Menu:** `/admin/tagihan` → form/tombol **Generate Tagihan Massal** (`POST /admin/tagihan/generate`).

**Langkah pengujian:**
1. Pada halaman `/admin/tagihan`, pilih Bulan `1` dan Tahun `2027` pada form Generate Massal.
2. Klik **Generate Tagihan**.

**Expected Result:**
- Tagihan dibuat untuk `WR-QA-BAE-0001` dan `WR-QA-DAWE-0001` dengan format `INV-202701-XXXXXX` dan nominal sesuai tarif aktif.
- `WR-QA-NOTARIF-01` **dilewati** (tidak diberi nominal dummy Rp 0 atau Rp 10.000) dan pesan ringkasan menginformasikan jumlah tagihan dibuat serta jumlah yang dilewati karena belum memiliki tarif aktif.

**Backend Verification:**
- Endpoint: `POST /admin/tagihan/generate` → `302 Found`.
- SQL read-only: `SELECT t.nomor_tagihan, w.kode, t.nominal FROM tagihans t JOIN wajib_retribusis w ON w.id = t.wajib_retribusi_id WHERE t.bulan = 1 AND t.tahun = 2027;`

**Postcondition / Cleanup:** Biarkan untuk uji idempotensi `TC-TAG-05`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-03 — Generate Tagihan Otomatis Melalui Scheduler Command
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** Developer / System (CLI)
- **Platform:** Laravel CLI / Web Admin
- **Precondition:** Terminal berada di `dashboard-Retribusi-Kudus`.
- **Test Data:** Periode Bulan `2` Tahun `2027`.
- **Lokasi Menu:** Terminal PowerShell + `/admin/tagihan`.

**Langkah pengujian:**
1. Jalankan: `php artisan tagihan:generate-bulanan --bulan=2 --tahun=2027`
2. Jalankan perintah yang **sama persis** untuk kedua kalinya.
3. Periksa daftar tagihan di `/admin/tagihan`.

**Expected Result:**
- Eksekusi pertama membuat tagihan `INV-202702-XXXXXX` untuk WR aktif bertarif aktif dan melaporkan WR tanpa tarif yang dilewati.
- Eksekusi kedua menghasilkan **0 tagihan baru** (bebas duplikasi, idempoten).

**Backend Verification:**
- SQL read-only: `SELECT wajib_retribusi_id, COUNT(*) AS jml FROM tagihans WHERE bulan = 2 AND tahun = 2027 GROUP BY wajib_retribusi_id HAVING COUNT(*) > 1;` → 0 baris.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-04 — Cegah Duplikasi Tagihan Manual pada Periode Sama
- **Prioritas:** Critical
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Tagihan `WR-QA-BAE-0001` Bulan `12` Tahun `2026` sudah ada (`TC-TAG-01`).
- **Test Data:** WR `WR-QA-BAE-0001`, Bulan `12`, Tahun `2026`.
- **Lokasi Menu:** `/admin/tagihan/create`.

**Langkah pengujian:**
1. Buka `/admin/tagihan/create`.
2. Pilih WR `WR-QA-BAE-0001`, Bulan `12`, Tahun `2026`, klik **Simpan**.

**Expected Result:**
- Ditolak dengan pesan validasi bahwa tagihan untuk WR dan periode tersebut sudah ada (perbaikan audit D6).
- Tidak terjadi error SQL 500 maupun baris ganda.

**Backend Verification:**
- Endpoint: `POST /admin/tagihan` → `302 Found` dengan validation error.
- Unique constraint DB `(wajib_retribusi_id, bulan, tahun)`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-05 — Generate Massal Berulang pada Periode yang Sama
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Periode Bulan `1` Tahun `2027` sudah pernah di-generate pada `TC-TAG-02`.
- **Test Data:** Bulan `1` Tahun `2027`.
- **Lokasi Menu:** `/admin/tagihan`.

**Langkah pengujian:**
1. Jalankan kembali Generate Massal untuk Bulan `1` Tahun `2027`.

**Expected Result:**
- Sistem melaporkan 0 tagihan baru dibuat (seluruh WR yang sudah punya tagihan dilewati tanpa error).

**Backend Verification:**
- SQL read-only: total baris periode `1/2027` tidak bertambah.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-06 — Edit & Pembatalan Tagihan (`dibatalkan`)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Tagihan `WR-QA-BAE-0001` bulan `12/2026` berstatus `belum_bayar`.
- **Test Data:** Ubah status tagihan bulan `12/2026` menjadi `dibatalkan`.
- **Lokasi Menu:** `/admin/tagihan` → **Edit** pada tagihan bulan `12/2026`.

**Langkah pengujian:**
1. Klik **Edit** pada tagihan bulan `12/2026`.
2. Ubah status menjadi **Dibatalkan** (`dibatalkan`), klik **Simpan**.

**Expected Result:**
- Status tagihan berubah menjadi `dibatalkan` dengan badge yang sesuai.
- Tagihan tidak lagi muncul dalam daftar tagihan belum bayar petugas maupun total tunggakan.

**Backend Verification:**
- Endpoint: `PUT /admin/tagihan/{id}` → `302 Found`.
- SQL read-only: `SELECT status FROM tagihans WHERE bulan = 12 AND tahun = 2026;` → `dibatalkan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-07 — Penanganan WR yang Belum Memiliki Tarif Aktif Saat Generate Manual
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `WR-QA-NOTARIF-01` bertipe `QA_NOTARIF` yang tidak punya tarif aktif.
- **Test Data:** WR `WR-QA-NOTARIF-01`, Bulan `12`, Tahun `2026`.
- **Lokasi Menu:** `/admin/tagihan/create`.

**Langkah pengujian:**
1. Buka `/admin/tagihan/create`.
2. Pilih `WR-QA-NOTARIF-01`, Bulan `12`, Tahun `2026`, klik **Simpan**.

**Expected Result:**
- Sistem menolak pembuatan tagihan dengan pesan bahwa tarif aktif untuk jenis retribusi tersebut belum tersedia — **tidak** membuat tagihan bernominal dummy.

**Backend Verification:**
- Endpoint: `POST /admin/tagihan` → `302 Found` dengan error message.
- SQL read-only: `SELECT COUNT(*) FROM tagihans WHERE wajib_retribusi_id = (SELECT id FROM wajib_retribusis WHERE kode = 'WR-QA-NOTARIF-01');` → `0`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TAG-08 — Proteksi Hapus Tagihan oleh Role Tanpa `tagihan.delete`
- **Prioritas:** Medium
- **Jenis pengujian:** Security
- **Role:** `qa_bendahara` / `qa_pimpinan`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_bendahara`.
- **Test Data:** Menu `/admin/tagihan`.
- **Lokasi Menu:** `/admin/tagihan`.

**Langkah pengujian:**
1. Login sebagai `qa_bendahara` dan buka `/admin/tagihan`.
2. Periksa apakah tombol Hapus disembunyikan.
3. Jika mencoba mengirim request `DELETE /admin/tagihan/{id}`, verifikasi ditolak `403`.

**Expected Result:**
- Bendahara dapat melihat daftar tagihan, tetapi tidak dapat menghapus tagihan (`403 Forbidden`).

**Backend Verification:**
- Permission `tagihan.delete` hanya diberikan pada role berwenang (perbaikan audit C4).

**Postcondition / Cleanup:** Logout.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## G. Pembayaran

### TC-BYR-01 — Pencatatan Pembayaran Manual dari Web Admin
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara` atau `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Terdapat tagihan `belum_bayar` (misal periode `2/2027` milik `WR-QA-BAE-0001` dari `TC-TAG-03`).
- **Test Data:** Tagihan `2/2027`, Metode `tunai`.
- **Lokasi Menu:** Sidebar → **Operasional → Pembayaran** (`/admin/pembayaran`) → **+ Catat Pembayaran**.

**Langkah pengujian:**
1. Buka `/admin/pembayaran/create`.
2. Pilih tagihan `belum_bayar` periode `2/2027` dan metode `tunai`.
3. Klik **Simpan**.

**Expected Result:**
- Pembayaran baru tercatat dengan `status_pembayaran = 'valid'` dan nominal otomatis sesuai `tagihan.nominal` (Rp 15.000).
- Status tagihan otomatis berubah menjadi **`lunas`**.

**Backend Verification:**
- Endpoint: `POST /admin/pembayaran` → `302 Found`.
- SQL read-only: `SELECT nomor_pembayaran, nominal_bayar, status_pembayaran FROM pembayarans ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Simpan ID pembayaran ini untuk uji pembatalan/reversal pada `TC-BYR-07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-02 — Verifikasi Pembayaran Tunai dari Mobile Petugas Tampil di Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Pembayaran tunai dari `ManualTestingSeeder` (`BYR-QA-KEMARIN-0003`) atau hasil `TC-PTG-BYR-01` tersedia.
- **Test Data:** `BYR-QA-KEMARIN-0003`.
- **Lokasi Menu:** `/admin/pembayaran`.

**Langkah pengujian:**
1. Buka `/admin/pembayaran`.
2. Cari `BYR-QA-KEMARIN-0003`.

**Expected Result:**
- Tampil dengan metode `tunai`, nominal Rp 15.000, nama petugas `Petugas A`, status `valid`, dan status setor `Belum Disetor`.

**Backend Verification:**
- Endpoint: `GET /admin/pembayaran` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-03 — Verifikasi Pembayaran Online Midtrans Tampil di Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder memiliki `BYR-QA-202607-0002` (`midtrans_qris`, order `RET-QA-202607-0001`).
- **Test Data:** `BYR-QA-202607-0002`.
- **Lokasi Menu:** `/admin/pembayaran`.

**Langkah pengujian:**
1. Buka `/admin/pembayaran` dan cari `BYR-QA-202607-0002`.

**Expected Result:**
- Tampil dengan metode `midtrans_qris`, status `valid`, `is_setor = true` (karena dana langsung masuk rekening Midtrans, tidak menunggu setoran fisik petugas).

**Backend Verification:**
- SQL read-only: `SELECT p.nomor_pembayaran, p.metode_pembayaran, p.is_setor, m.transaction_status FROM pembayarans p JOIN midtrans_transactions m ON m.pembayaran_id = p.id WHERE p.nomor_pembayaran = 'BYR-QA-202607-0002';`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-04 — Percobaan Membayar Tagihan yang Sudah Lunas (Anti-Double Payment)
- **Prioritas:** Critical
- **Jenis pengujian:** Negative
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Tagihan `INV-202606-000101` sudah `lunas`.
- **Test Data:** Tagihan `INV-202606-000101`.
- **Lokasi Menu:** `/admin/pembayaran/create`.

**Langkah pengujian:**
1. Buka `/admin/pembayaran/create`.
2. Periksa dropdown tagihan: pastikan tagihan `INV-202606-000101` tidak muncul.
3. Jika dipaksa mengirim POST dengan `tagihan_id` milik tagihan lunas tersebut, amati responsnya.

**Expected Result:**
- Sistem menolak pembayaran ganda dengan pesan bahwa tagihan sudah lunas; tidak tercipta baris pembayaran kedua.

**Backend Verification:**
- SQL read-only: `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = (SELECT id FROM tagihans WHERE nomor_tagihan = 'INV-202606-000101') AND status_pembayaran = 'valid';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-05 — Percobaan Membayar Tagihan yang Dibatalkan
- **Prioritas:** Critical
- **Jenis pengujian:** Negative
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Tagihan `INV-202605-000101` berstatus `dibatalkan`.
- **Test Data:** Tagihan `INV-202605-000101`.
- **Lokasi Menu:** `/admin/pembayaran/create`.

**Langkah pengujian:**
1. Buka `/admin/pembayaran/create`.
2. Verifikasi `INV-202605-000101` tidak ditawarkan untuk dibayar.
3. Bila diuji via POST langsung, verifikasi ditolak (perbaikan audit D7).

**Expected Result:**
- Tagihan `dibatalkan` tidak pernah dapat dibayar dari Web Admin maupun API.

**Backend Verification:**
- SQL read-only: `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = (SELECT id FROM tagihans WHERE nomor_tagihan = 'INV-202605-000101');` → `0`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-06 — Detail Pembayaran & Konsistensi Nominal
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Terdapat pembayaran `BYR-QA-202606-0001`.
- **Test Data:** `BYR-QA-202606-0001`.
- **Lokasi Menu:** `/admin/pembayaran` → klik **Detail** (`/admin/pembayaran/{id}`).

**Langkah pengujian:**
1. Klik **Detail** pada `BYR-QA-202606-0001`.
2. Bandingkan nominal, nomor tagihan, waktu bayar, metode, dan petugas penerima.

**Expected Result:**
- Informasi sesuai 100% dengan tabel `pembayarans` dan `tagihans`.

**Backend Verification:**
- Endpoint: `GET /admin/pembayaran/{id}` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-07 — Pembatalan / Reversal Pembayaran Beraudit (Bukan Hard Delete)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Audit
- **Role:** `qa_superadmin` atau `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Pembayaran manual dari `TC-BYR-01` (belum masuk setoran diterima) tersedia.
- **Test Data:** Pembayaran periode `2/2027` dari `TC-BYR-01`.
- **Lokasi Menu:** `/admin/pembayaran` → tombol **Batalkan / Hapus** (`DELETE /admin/pembayaran/{id}`).

**Langkah pengujian:**
1. Catat nomor pembayaran dan nomor tagihan periode `2/2027`.
2. Klik tombol **Batalkan / Hapus** pada transaksi tersebut dan konfirmasi.
3. Periksa kembali baris transaksi di tabel `/admin/pembayaran` dan status tagihan di `/admin/tagihan`.

**Expected Result:**
- Transaksi **tidak dihapus permanen** dari database, melainkan diubah menjadi `status_pembayaran = 'dibatalkan'` (reversal beraudit — perbaikan audit D7).
- Status tagihan `2/2027` otomatis kembali menjadi **`belum_bayar`**.
- Total pendapatan di Dashboard dan Laporan langsung berkurang Rp 15.000.

**Backend Verification:**
- Endpoint: `DELETE /admin/pembayaran/{id}` → `302 Found`.
- SQL read-only:
  ```sql
  SELECT nomor_pembayaran, status_pembayaran, dibatalkan_oleh, dibatalkan_at FROM pembayarans ORDER BY id DESC LIMIT 1;
  SELECT status FROM tagihans WHERE bulan = 2 AND tahun = 2027;
  ```

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BYR-08 — Verifikasi Audit Trail pada Pembayaran & Pembatalan
- **Prioritas:** High
- **Jenis pengujian:** Audit
- **Role:** `qa_superadmin` atau `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** `TC-BYR-01` dan `TC-BYR-07` baru saja dijalankan.
- **Test Data:** Riwayat aksi pada `/admin/audit-logs`.
- **Lokasi Menu:** Sidebar → **Laporan & Audit → Audit Log** (`/admin/audit-logs`).

**Langkah pengujian:**
1. Buka `/admin/audit-logs`.
2. Periksa entri terbaru terkait pencatatan dan pembatalan pembayaran.

**Expected Result:**
- Tercatat pelaku (user), jenis aksi (`pembayaran.*`), target record, waktu kejadian, serta nilai sebelum/sesudah tanpa menyimpan password/token/KTP.

**Backend Verification:**
- SQL read-only: `SELECT action, model_type, model_id, user_id, created_at FROM audit_logs ORDER BY id DESC LIMIT 10;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## H. Setoran Petugas

### TC-STR-01 — Melihat Daftar Setoran Masuk & Riwayat Setoran
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder memiliki `SET-QA-202606-0001` (`diterima`) dan `SET-QA-202608-0002` (`ditolak`).
- **Test Data:** Daftar setoran.
- **Lokasi Menu:** Sidebar → **Operasional → Setoran Petugas** (`/admin/setoran`).

**Langkah pengujian:**
1. Login sebagai `qa_bendahara` dan buka `/admin/setoran`.
2. Periksa tampilan nomor setoran, nama petugas, tanggal setor, total nominal, dan badge status (`menunggu`, `diterima`, `ditolak`).

**Expected Result:**
- Seluruh setoran tampil rapi sesuai data database.

**Backend Verification:**
- Endpoint: `GET /admin/setoran` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-02 — Melihat Rincian Pembayaran di Dalam Satu Setoran
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** `SET-QA-202606-0001` tersedia.
- **Test Data:** Setoran `SET-QA-202606-0001`.
- **Lokasi Menu:** `/admin/setoran` → klik **Detail** (`/admin/setoran/{id}`).

**Langkah pengujian:**
1. Klik **Detail** pada `SET-QA-202606-0001`.
2. Periksa daftar pembayaran yang tergabung (`BYR-QA-202606-0001`, nominal Rp 15.000) dan bandingkan totalnya dengan header setoran.

**Expected Result:**
- Total nominal pada header sama persis dengan penjumlahan seluruh rincian pembayaran di dalamnya.

**Backend Verification:**
- Endpoint: `GET /admin/setoran/{id}` → `200 OK`.
- SQL read-only: `SELECT sd.setoran_id, p.nomor_pembayaran, p.nominal_bayar, sd.is_active FROM setoran_details sd JOIN pembayarans p ON p.id = sd.pembayaran_id;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-03 — Menolak Setoran Petugas & Pelepasan Kunci Transaksi
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Petugas A telah men-submit 1 setoran baru berstatus `menunggu` (berisi `BYR-QA-KEMARIN-0003` dari `TC-PTG-STR-04`).
- **Test Data:** Aksi `ditolak`, Catatan `Uang fisik belum lengkap, mohon hitung ulang`.
- **Lokasi Menu:** `/admin/setoran/{id}` → form verifikasi Bendahara.

**Langkah pengujian:**
1. Buka detail setoran berstatus `menunggu`.
2. Pilih aksi **Tolak Setoran** (`ditolak`) dan isi catatan alasan penolakan.
3. Klik **Simpan / Verifikasi**.

**Expected Result:**
- Status setoran berubah menjadi `ditolak` dengan `bendahara_id` dan `waktu_verifikasi` terisi.
- Histori setoran ditolak tetap tersimpan.
- Transaksi `BYR-QA-KEMARIN-0003` otomatis dilepas kembali: `pembayarans.is_setor = false`, `setoran_details.is_active = false`, `active_pembayaran_id = NULL` (perbaikan audit D4).

**Backend Verification:**
- Endpoint: `POST /admin/setoran/{id}/verify` → `302 Found`.
- SQL read-only:
  ```sql
  SELECT is_setor FROM pembayarans WHERE nomor_pembayaran = 'BYR-QA-KEMARIN-0003';
  SELECT is_active, active_pembayaran_id FROM setoran_details WHERE pembayaran_id = (SELECT id FROM pembayarans WHERE nomor_pembayaran = 'BYR-QA-KEMARIN-0003');
  ```

**Postcondition / Cleanup:** Lanjutkan ke `TC-STR-04` untuk menyetor ulang dan menyetujui.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-04 — Pengajuan Ulang & Penyetujuan Setoran oleh Bendahara
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a` (submit ulang) → `qa_bendahara` (approve)
- **Platform:** Flutter Petugas + Web Admin
- **Precondition:** `TC-STR-03` baru selesai (transaksi `BYR-QA-KEMARIN-0003` kembali berstatus belum setor).
- **Test Data:** Setoran baru dari pengajuan ulang Petugas A.
- **Lokasi Menu:** Flutter Petugas **Rekap Setoran** → Web Admin `/admin/setoran/{id}`.

**Langkah pengujian:**
1. Di aplikasi Petugas A, buka **Rekap Setoran**: pastikan `BYR-QA-KEMARIN-0003` muncul kembali dan klik **Ajukan Setoran**.
2. Di Web Admin sebagai `qa_bendahara`, buka setoran baru tersebut.
3. Pilih **Terima / Setujui** (`diterima`), isi catatan `Uang fisik cocok`, klik **Simpan**.

**Expected Result:**
- Pengajuan ulang berhasil tanpa error unique constraint!
- Status setoran baru menjadi `diterima`, histori setoran ditolak sebelumnya tetap terjaga.
- `pembayarans.is_setor = true` dan `active_pembayaran_id` terisi pada setoran baru.

**Backend Verification:**
- SQL read-only: `SELECT s.nomor_setoran, s.status_setoran, sd.is_active, sd.active_pembayaran_id FROM setoran_details sd JOIN setorans s ON s.id = sd.setoran_id WHERE sd.pembayaran_id = (SELECT id FROM pembayarans WHERE nomor_pembayaran = 'BYR-QA-KEMARIN-0003');`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-05 — Verifikasi Transaksi Offline Kemarin Tampil pada Setoran
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** `BYR-QA-KEMARIN-0003` (memiliki `waktu_bayar` kemarin & `status_sync = true`) disetorkan oleh Petugas A.
- **Test Data:** Setoran berisi `BYR-QA-KEMARIN-0003`.
- **Lokasi Menu:** `/admin/setoran/{id}`.

**Langkah pengujian:**
1. Buka detail setoran yang memuat `BYR-QA-KEMARIN-0003`.
2. Periksa tanggal bayar asli (`waktu_bayar` kemarin) vs tanggal setor hari ini.

**Expected Result:**
- Transaksi offline kemarin berhasil masuk setoran dan tampil dengan timestamp asli (perbaikan audit D4).

**Backend Verification:**
- SQL read-only: `SELECT waktu_bayar, synced_at, is_setor FROM pembayarans WHERE nomor_pembayaran = 'BYR-QA-KEMARIN-0003';`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-06 — Pencegahan Verifikasi Ulang Setoran yang Sudah Diputuskan
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Setoran `SET-QA-202606-0001` sudah berstatus `diterima`.
- **Test Data:** `SET-QA-202606-0001`.
- **Lokasi Menu:** `/admin/setoran/{id}`.

**Langkah pengujian:**
1. Buka detail `SET-QA-202606-0001`.
2. Periksa bahwa tombol Terima/Tolak sudah tidak aktif / disembunyikan.
3. Jika dipaksa mengirim `POST /admin/setoran/{id}/verify`, pastikan ditolak.

**Expected Result:**
- Setoran yang sudah final (`diterima`/`ditolak`) tidak dapat diubah statusnya lagi.

**Backend Verification:**
- `Admin\SetoranController@verify` memeriksa `status_setoran === 'menunggu'`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-STR-07 — Konsistensi Total Uang Setoran vs Pembayaran Tunai Valid
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Minimal 1 setoran `diterima` tersedia.
- **Test Data:** Seluruh setoran `diterima`.
- **Lokasi Menu:** `/admin/setoran` & query DB.

**Langkah pengujian:**
1. Bandingkan total seluruh setoran `diterima` milik Petugas A dengan penjumlahan pembayaran tunai valid berstatus `is_setor = 1` milik Petugas A.

**Expected Result:**
- Jumlah uang cocok 100% hingga rupiah terakhir; tidak ada transaksi Midtrans online yang ikut terhitung sebagai uang tunai petugas.

**Backend Verification:**
- SQL read-only:
  ```sql
  SELECT COALESCE(SUM(total_setoran),0) AS total_setoran_diterima FROM setorans WHERE status_setoran = 'diterima';
  SELECT COALESCE(SUM(nominal_bayar),0) AS total_tunai_setor FROM pembayarans WHERE metode_pembayaran = 'tunai' AND status_pembayaran = 'valid' AND is_setor = 1;
  ```

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## I. Petugas & Penugasan Wilayah

### TC-PTG-01 — Membuat Akun Petugas Baru dari Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Nama `Petugas Baru QA`, Username `qa_petugas_baru`, Email `qa.petugasbaru@retribusikudus.test`, No HP `081100000077`, Password `Password123!`.
- **Lokasi Menu:** Sidebar → **Operasional → Kelola Petugas** (`/admin/petugas`) → **+ Tambah Petugas**.

**Langkah pengujian:**
1. Buka `/admin/petugas/create`.
2. Isi seluruh field wajib dan klik **Simpan**.

**Expected Result:**
- Akun petugas baru tercipta dengan `role = 'petugas'` dan `role_id` otomatis sinkron ke ID role `petugas`.

**Backend Verification:**
- Endpoint: `POST /admin/petugas` → `302 Found`.
- SQL read-only: `SELECT username, role, role_id FROM users WHERE username = 'qa_petugas_baru';`

**Postcondition / Cleanup:** Simpan untuk `TC-PTG-02..07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-02 — Mengubah Data Akun Petugas
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Akun `qa_petugas_baru` tersedia.
- **Test Data:** Ubah Nama menjadi `Petugas Baru QA Revisi`, No HP `081100000078`.
- **Lokasi Menu:** `/admin/petugas` → **Edit**.

**Langkah pengujian:**
1. Klik **Edit** pada `qa_petugas_baru`.
2. Ubah nama & nomor HP, kosongkan password (tidak mengganti password), klik **Simpan**.

**Expected Result:**
- Nama dan nomor HP berubah tanpa error dan password lama tetap berfungsi.

**Backend Verification:**
- Endpoint: `PUT /admin/petugas/{id}` → `302 Found`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-03 — Proteksi Controller Petugas Tidak Boleh Mengubah Akun Non-Petugas
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Ketahui ID user `qa_superadmin` (misal ID `1`).
- **Test Data:** URL `/admin/petugas/{id_superadmin}/edit`.
- **Lokasi Menu:** Address bar browser.

**Langkah pengujian:**
1. Login sebagai `qa_admindinas`.
2. Akses langsung `http://127.0.0.1:8000/admin/petugas/{id_superadmin}/edit`.

**Expected Result:**
- Ditolak dengan **404 Not Found** (perbaikan audit C3: `abort_unless($petuga->isPetugas(), 404)`).

**Backend Verification:**
- Endpoint: `GET /admin/petugas/{id_superadmin}/edit` → `404 Not Found`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-04 — Penugasan Wilayah Tingkat Kecamatan (`desa_id = NULL`)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Akun `qa_petugas_baru` tersedia.
- **Test Data:** Kecamatan `Kota`, Desa *(kosong / Semua Desa)*, RW *(kosong)*, Tipe Penugasan `penagihan`.
- **Lokasi Menu:** `/admin/petugas/{id}/penugasan` (atau halaman kelola penugasan pada detail/edit petugas).

**Langkah pengujian:**
1. Buka halaman penugasan wilayah untuk `qa_petugas_baru`.
2. Pilih Kecamatan `Kota`, biarkan Desa kosong, biarkan RW kosong, pilih tipe `penagihan`.
3. Klik **Simpan / Tambah Penugasan**.

**Expected Result:**
- Penugasan berhasil tersimpan dengan `desa_id = NULL` tanpa error NOT NULL constraint (perbaikan audit D3).

**Backend Verification:**
- SQL read-only: `SELECT user_id, kecamatan_id, desa_id, rw, tipe_penugasan FROM penugasan_wilayahs WHERE user_id = (SELECT id FROM users WHERE username = 'qa_petugas_baru');`

**Postcondition / Cleanup:** Lanjutkan ke `TC-PTG-05`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-05 — Penugasan Tingkat Desa & RW + Normalisasi RW (`1`, `01`, `001`)
- **Prioritas:** High
- **Jenis pengujian:** Positive / Edge Case
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Akun `qa_petugas_baru` tersedia.
- **Test Data:** Kecamatan `Bae`, Desa `Dersalam`, RW input `1` (lalu uji `01` dan `001`), Tipe `pengambilan`.
- **Lokasi Menu:** Halaman penugasan wilayah `qa_petugas_baru`.

**Langkah pengujian:**
1. Tambahkan penugasan Kecamatan `Bae`, Desa `Dersalam`, ketik RW `1` (1 digit), pilih tipe `pengambilan`, simpan.
2. Periksa nilai RW yang tersimpan pada UI dan database.
3. Ubah menjadi `01`, simpan dan periksa lagi.

**Expected Result:**
- Nilai RW otomatis dinormalisasi menjadi **`001`** (3 digit) pada setiap penyimpanan (perbaikan audit D5).

**Backend Verification:**
- SQL read-only: `SELECT rw, tipe_penugasan FROM penugasan_wilayahs WHERE user_id = (SELECT id FROM users WHERE username = 'qa_petugas_baru');` → `rw = '001'`.

**Postcondition / Cleanup:** Biarkan untuk `TC-PTG-06`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-06 — Perubahan Wilayah & Tipe Penugasan Petugas
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Penugasan `qa_petugas_baru` tersedia.
- **Test Data:** Ubah tipe penugasan dari `pengambilan` menjadi `keduanya` atau hapus salah satu penugasan.
- **Lokasi Menu:** Halaman penugasan wilayah `qa_petugas_baru`.

**Langkah pengujian:**
1. Hapus penugasan lama atau tambahkan penugasan baru dengan tipe `keduanya`.
2. Login di aplikasi mobile atau Postman memakai `qa_petugas_baru` dan cek perubahan akses API.

**Expected Result:**
- Perubahan wilayah & tipe penugasan langsung berlaku pada endpoint mobile `/petugas/tagihan` dan `/petugas/tps`.

**Backend Verification:**
- Tabel `penugasan_wilayahs` mencerminkan perubahan terbaru.

**Postcondition / Cleanup:** Lanjutkan ke `TC-PTG-07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-07 — Hapus Akun Petugas Uji
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `qa_petugas_baru` belum memiliki transaksi pembayaran/setoran.
- **Test Data:** Akun `qa_petugas_baru`.
- **Lokasi Menu:** `/admin/petugas` → tombol **Hapus**.

**Langkah pengujian:**
1. Klik **Hapus** pada baris `qa_petugas_baru` dan konfirmasi.

**Expected Result:**
- Akun `qa_petugas_baru` terhapus beserta penugasannya, tidak memengaruhi akun petugas lainnya.

**Backend Verification:**
- Endpoint: `DELETE /admin/petugas/{id}` → `302 Found`.
- SQL read-only: `SELECT COUNT(*) FROM users WHERE username = 'qa_petugas_baru';` → `0`.

**Postcondition / Cleanup:** Data uji bersih.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-08 — Verifikasi Dropdown Dinamis Kecamatan → Desa pada Form Penugasan
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Berada pada form penugasan petugas.
- **Test Data:** Pilih Kecamatan `Bae` → ganti ke `Dawe`.
- **Lokasi Menu:** Form penugasan petugas (`/admin/petugas/{id}/edit` atau `/penugasan`).

**Langkah pengujian:**
1. Pilih Kecamatan `Bae` → pastikan Desa menampilkan `Dersalam`, `Karangbener`.
2. Ganti Kecamatan menjadi `Dawe` → pastikan daftar Desa berubah menjadi `Colo`, dll. dan pilihan desa lama di-reset.
3. Buka DevTools Console → pastikan tidak ada error JavaScript.

**Expected Result:**
- Dropdown Desa sinkron tanpa error JS (perbaikan audit D8: `@json(...)`).

**Backend Verification:**
- Endpoint: `GET /admin/desa-by-kecamatan/{id}` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## J. Master TPS, Rute & Monitoring Pengambilan Sampah

### TC-TPS-01 — Tambah, Edit, dan Hapus Master TPS + Koordinat
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Kode `TPS-QA-099`, Nama `TPS Uji Coba Kota`, Kecamatan `Kota`, Desa `Barongan`, Alamat `Jl. Sunan Kudus No. 1`, Latitude `-6.8048`, Longitude `110.8405`, Kapasitas `12 m3`, Jadwal `Senin, Kamis`, Interval `3`, Aktif.
- **Lokasi Menu:** Sidebar → **Data Master → Master TPS** (`/admin/tps`).

**Langkah pengujian:**
1. Klik **+ Tambah TPS**, isi seluruh field di atas, klik **Simpan**.
2. Periksa TPS baru tampil di tabel beserta QR Code otomatis (`TPSQR-...`).
3. Klik **Edit**, ubah kapasitas menjadi `20 m3`, klik **Simpan**.
4. Setelah verifikasi `TC-TPS-02`, hapus `TPS-QA-099`.

**Expected Result:**
- CRUD TPS berjalan mulus; koordinat `latitude` & `longitude` tersimpan presisi; `qr_code` otomatis unik dibuat oleh backend.

**Backend Verification:**
- Endpoints: `POST /admin/tps`, `PUT /admin/tps/{id}`, `DELETE /admin/tps/{id}` → `302 Found`.
- SQL read-only: `SELECT kode_tps, qr_code, latitude, longitude, jadwal_hari, interval_hari FROM tps WHERE kode_tps = 'TPS-QA-099';`

**Postcondition / Cleanup:** Hapus `TPS-QA-099` setelah `TC-TPS-02`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-02 — Verifikasi Format QR Code TPS & Non-Duplikasi Kode
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `TPS-BAE-001` sudah ada.
- **Test Data:** Coba tambah TPS dengan kode duplikat `TPS-BAE-001`.
- **Lokasi Menu:** `/admin/tps/create`.

**Langkah pengujian:**
1. Coba buat TPS baru dengan kode `TPS-BAE-001`.
2. Periksa juga QR Code pada daftar TPS bahwa seluruhnya menggunakan prefix `TPSQR-...`.

**Expected Result:**
- Kode duplikat ditolak dengan validation error; QR Code unik dan tidak menampakkan data sensitif.

**Backend Verification:**
- Endpoint: `POST /admin/tps` → `302 Found` dengan validation error `kode_tps`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-03 — Penugasan Petugas Pengambilan Sampah vs Penagihan
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Baseline seeder: Petugas A (`keduanya`), Petugas B (`penagihan`), Petugas C (`pengambilan`).
- **Test Data:** Daftar petugas di `/admin/petugas`.
- **Lokasi Menu:** `/admin/petugas`.

**Langkah pengujian:**
1. Periksa penugasan Petugas A, B, dan C pada halaman kelola petugas.
2. Pastikan tipe penugasan (`penagihan`, `pengambilan`, `keduanya`) dapat dibedakan dan dikelola terpisah.

**Expected Result:**
- Sistem membedakan petugas penagihan retribusi dan petugas pengambilan sampah sesuai tanggung jawabnya.

**Backend Verification:**
- SQL read-only: `SELECT u.username, pw.tipe_penugasan FROM penugasan_wilayahs pw JOIN users u ON u.id = pw.user_id;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-04 — Pengelolaan Jadwal & Relasi TPS dengan Wilayah / WR
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `TPS-BAE-001` (Kec. Bae, Desa Dersalam) dan `WR-QA-BAE-0001` tersedia.
- **Test Data:** Ubah `jadwal_hari` TPS menjadi `Senin, Rabu, Jumat, Sabtu` lalu kembalikan ke `Senin, Rabu, Jumat`.
- **Lokasi Menu:** `/admin/tps/{id}/edit`.

**Langkah pengujian:**
1. Edit `TPS-BAE-001`, ubah `jadwal_hari` dan `interval_hari`, klik **Simpan**.
2. Buka dashboard Warga A di Flutter (atau `GET /api/mobile/warga/dashboard`) dan verifikasi `info_tps.jadwal_hari` langsung berubah.
3. Kembalikan nilai ke `Senin, Rabu, Jumat`, interval `2`.

**Expected Result:**
- Perubahan jadwal TPS di Web Admin langsung terefleksi pada aplikasi Warga dan Petugas.

**Backend Verification:**
- SQL read-only: `SELECT w.kode, t.kode_tps, t.jadwal_hari, t.interval_hari FROM wajib_retribusis w JOIN tps t ON t.id = w.tps_id WHERE w.kode = 'WR-QA-BAE-0001';`

**Postcondition / Cleanup:** Jadwal dikembalikan ke semula.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-05 — Monitoring & Filter Riwayat Pengambilan Sampah di Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas` / `qa_pimpinan`
- **Platform:** Web Admin
- **Precondition:** Terdapat riwayat pengambilan sampah (baseline 3 hari lalu + hasil `TC-PTG-AMB-01`).
- **Test Data:** Filter tanggal / tipe target (`warga` / `tps`).
- **Lokasi Menu:** Sidebar → **Operasional → Monitoring Pengambilan** (`/admin/pengambilan`).

**Langkah pengujian:**
1. Buka `/admin/pengambilan`.
2. Periksa tabel menampilkan tanggal, target (Nama WR / Nama TPS), nama petugas, volume sampah, metode verifikasi (`qr_scan`/`manual`), catatan, dan link bukti foto (bila ada).
3. Uji filter berdasarkan tanggal atau tipe target.

**Expected Result:**
- Seluruh riwayat pengambilan tampil akurat dan dapat difilter tanpa error.

**Backend Verification:**
- Endpoint: `GET /admin/pengambilan` → `200 OK`.
- SQL read-only: `SELECT tipe_target, tanggal_pengambilan, volume_sampah, metode_verifikasi, status_pengambilan FROM pengambilan_sampahs ORDER BY id DESC LIMIT 10;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-06 — Nonaktifkan TPS & Efek pada API Rute Petugas
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_admindinas`
- **Platform:** Web Admin + API/Mobile
- **Precondition:** `TPS-BAE-001` aktif.
- **Test Data:** Set `status_aktif = false` sementara pada `TPS-BAE-001`, cek API, lalu aktifkan kembali.
- **Lokasi Menu:** `/admin/tps/{id}/edit`.

**Langkah pengujian:**
1. Edit `TPS-BAE-001` menjadi **Nonaktif**, simpan.
2. Cek `GET /api/mobile/petugas/tps` (Petugas A): pastikan `TPS-BAE-001` tidak muncul dalam daftar TPS aktif.
3. Aktifkan kembali `TPS-BAE-001`.

**Expected Result:**
- TPS nonaktif otomatis disembunyikan dari daftar operasional petugas.

**Backend Verification:**
- SQL read-only: `SELECT kode_tps, status_aktif FROM tps WHERE kode_tps = 'TPS-BAE-001';`

**Postcondition / Cleanup:** Wajib kembalikan `TPS-BAE-001` ke **Aktif** (`status_aktif = 1`).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-07 — Pengaturan Siklus Pengambilan Global vs Override per TPS & RBAC
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security (Tahap 1 Integration)
- **Role:** `qa_admindinas`, `qa_pimpinan` (read-only), `qa_bendahara` (ditolak)
- **Platform:** Web Admin
- **Precondition:** `PermissionSeeder` & `RolePermissionSeeder` terbaru sudah dijalankan.
- **Test Data:** Siklus Global `7` hari, Toleransi `2` hari, Override `TPS-BAE-001` = `3` hari.
- **Lokasi Menu:** Sidebar → **Pengaturan Sistem → Siklus Pengambilan** (`/admin/pengaturan`).

**Langkah pengujian:**
1. Login `qa_bendahara` → akses `/admin/pengaturan` → harus `403 Forbidden`.
2. Login `qa_pimpinan` → buka `/admin/pengaturan` → dapat melihat (`200 OK`) dalam mode read-only (tombol simpan tidak tampil, POST ditolak `403`).
3. Login `qa_admindinas` → ubah Siklus Global menjadi `7` hari, Toleransi `2` hari, dan isi Override `TPS-BAE-001` = `3` hari → klik **Simpan Pengaturan Siklus**.
4. Cek `/admin/audit-logs` bahwa perubahan tercatat.
5. *(Opsional)* Uji ubah satuan ke `Menit` (mode simulasi) → pastikan siklus global menit berlaku di API `/petugas/rute-warga`, lalu kembalikan ke `2` hari, toleransi `1` hari, override kosong.

**Expected Result:**
- Aturan prioritas siklus bekerja eksak (`global_menit` > `tps_override` > `global` > `tps_default`), prinsip least privilege terjaga, dan Audit Log tercatat.

**Backend Verification:** `GET/POST /admin/pengaturan`, `SELECT * FROM system_settings WHERE "group" = 'pengambilan';`, `SELECT kode_tps, interval_hari, interval_override_hari FROM tps;`.

**Postcondition / Cleanup:** Kembalikan pengaturan siklus ke `2 hari`, toleransi `1 hari`, override kosong.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-TPS-08 — Verifikasi TPS Auto-Clustering Haversine Saat Pengajuan Disetujui
- **Prioritas:** High
- **Jenis pengujian:** Positive / Edge Case (Tahap 1 Integration)
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Kecamatan `Bae` memiliki `TPS-BAE-001` aktif di Desa Dersalam.
- **Test Data:** Pengajuan `REG-QA-202609-0002` (Kec. Bae) yang disetujui menjadi WR baru.
- **Lokasi Menu:** `/admin/pengajuan/{id}/edit` → `/admin/wajib-retribusi`.

**Langkah pengujian:**
1. Setujui pengajuan di wilayah yang memiliki TPS aktif → cek `wajib_retribusis.tps_id` otomatis terisi TPS aktif terdekat dalam wilayah (Desa sama → Kecamatan sama via Haversine).
2. Pastikan WR lama yang sudah memiliki `tps_id` manual tidak berubah secara massal.

**Expected Result:**
- `TpsAssignmentService` hanya memilih TPS aktif dalam Kecamatan/Desa yang sesuai tanpa mengubah penugasan manual WR existing.

**Backend Verification:** `SELECT kode, tps_id FROM wajib_retribusis ORDER BY id DESC LIMIT 3;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## K. Pengguna, Role & Permission

### TC-USR-01 — Tambah & Edit Akun Pengguna Web Admin + Sinkronisasi `role` dan `role_id`
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_superadmin`.
- **Test Data:** Nama `Staf QA Baru`, Username `qa_staf_temp`, Email `qa.staf@retribusikudus.test`, Role `pimpinan`, Password `Password123!`.
- **Lokasi Menu:** Sidebar → **Sistem → Pengguna** (`/admin/pengguna`) → **+ Tambah Pengguna**.

**Langkah pengujian:**
1. Buat akun baru dengan data di atas, klik **Simpan**.
2. Edit akun tersebut dan ubah Role menjadi `bendahara`, klik **Simpan**.
3. Periksa database kolom `role` dan `role_id`.

**Expected Result:**
- Saat dibuat dan saat role diubah, kolom `users.role` (`bendahara`) dan `users.role_id` (ID tabel `roles` untuk `bendahara`) **selalu sinkron** (perbaikan audit C5).

**Backend Verification:**
- SQL read-only: `SELECT u.username, u.role, u.role_id, r.name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = 'qa_staf_temp';`

**Postcondition / Cleanup:** Hapus `qa_staf_temp` setelah selesai verifikasi.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-02 — Membuat Custom Role Baru & Mengatur Permission
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_superadmin`.
- **Test Data:** Name `verifikator_qa`, Display Name `Verifikator Pengajuan QA`, Permission: `dashboard.view`, `pengajuan.view`, `pengajuan.update`.
- **Lokasi Menu:** Sidebar → **Sistem → Role & Hak Akses** (`/admin/roles`) → **+ Tambah Role**.

**Langkah pengujian:**
1. Buka `/admin/roles/create`.
2. Isi Nama role, Display Name, dan centang hanya 3 permission (`dashboard.view`, `pengajuan.view`, `pengajuan.update`).
3. Klik **Simpan**.

**Expected Result:**
- Custom role tercipta dan muncul di daftar role beserta jumlah permission `3`.

**Backend Verification:**
- Endpoint: `POST /admin/roles` → `302 Found`.
- SQL read-only: `SELECT r.name, p.name AS perm FROM roles r JOIN role_permissions rp ON rp.role_id = r.id JOIN permissions p ON p.id = rp.permission_id WHERE r.name = 'verifikator_qa';`

**Postcondition / Cleanup:** Simpan untuk `TC-USR-03` dan `TC-USR-04`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-03 — Mengubah Permission Role & Efek Langsung pada Sesi Pengguna
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_superadmin` & `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** `qa_auditor` memiliki role `auditor_testing` (3 izin: `dashboard.view`, `laporan.view`, `audit.view`).
- **Test Data:** Role `auditor_testing` — tambah izin `wilayah.view`, uji akses, lalu cabut kembali.
- **Lokasi Menu:** `/admin/roles` → **Edit** pada `auditor_testing`.

**Langkah pengujian:**
1. Di jendela browser A (Super Admin), edit role `auditor_testing`: tambahkan `wilayah.view`, simpan.
2. Di jendela browser B (Incognito, login `qa_auditor`), buka `/admin/wilayah` → pastikan kini bisa diakses (`200 OK`).
3. Di browser A, cabut kembali `wilayah.view` dari `auditor_testing`, simpan.
4. Di browser B, refresh `/admin/wilayah`.

**Expected Result:**
- Penambahan dan pencabutan permission langsung berefek tanpa error cache usang (`403 Forbidden` segera setelah dicabut).

**Backend Verification:**
- Endpoint: `PUT /admin/roles/{id}` → `302 Found`; `GET /admin/wilayah` → `200` lalu `403`.

**Postcondition / Cleanup:** `auditor_testing` kembali memiliki 3 izin awal.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-04 — Menghapus Custom Role & Proteksi Hapus Role Sistem
- **Prioritas:** High
- **Jenis pengujian:** Positive / Negative
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Custom role `verifikator_qa` dari `TC-USR-02` tersedia (tidak dipakai user mana pun).
- **Test Data:** Role `verifikator_qa` (custom) dan `super_admin` (system).
- **Lokasi Menu:** `/admin/roles`.

**Langkah pengujian:**
1. Hapus role `verifikator_qa` → pastikan berhasil.
2. Periksa role sistem (`super_admin`, `admin_dinas`, `bendahara`, `pimpinan`, `petugas`, `user`): pastikan tidak dapat dihapus.

**Expected Result:**
- Custom role kosong berhasil dihapus; role sistem terlindungi dari penghapusan.

**Backend Verification:**
- SQL read-only: `SELECT name, is_system FROM roles;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-05 — Proteksi Akun Super Admin dari Edit/Hapus oleh Non-Super Admin
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_admindinas` (atau role dengan `pengguna.update` tetapi bukan `super_admin`)
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas` (atau buat sementara role uji dengan `pengguna.view/update/delete`).
- **Test Data:** Target akun `qa_superadmin`.
- **Lokasi Menu:** `/admin/pengguna/{id_superadmin}/edit`.

**Langkah pengujian:**
1. Akses `/admin/pengguna/{id_superadmin}/edit` atau kirim `PUT`/`DELETE` ke akun `qa_superadmin` menggunakan akun non-Super Admin.

**Expected Result:**
- Ditolak dengan **403 Forbidden** (perbaikan audit C3 — akun Super Admin terlindungi).
- Non-Super Admin juga tidak boleh menaikkan role akun lain menjadi `super_admin`.

**Backend Verification:**
- `Admin\PenggunaController` memblokir modifikasi/penghapusan akun `super_admin` serta eskalasi ke role `super_admin`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-06 — Pencegahan Super Admin Menghapus Akunnya Sendiri
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_superadmin`.
- **Test Data:** Baris `qa_superadmin` di `/admin/pengguna`.
- **Lokasi Menu:** `/admin/pengguna`.

**Langkah pengujian:**
1. Cari akun sendiri (`qa_superadmin`) pada daftar Pengguna.
2. Coba klik Hapus (jika ada) atau kirim `DELETE /admin/pengguna/{id_sendiri}`.

**Expected Result:**
- Sistem menolak penghapusan akun yang sedang login dengan pesan error aman.

**Backend Verification:**
- Akun `qa_superadmin` tetap ada di tabel `users`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-USR-07 — Matriks Pembatasan Akses per Modul (Smoke RBAC)
- **Prioritas:** High
- **Jenis pengujian:** Security
- **Role:** `qa_bendahara`, `qa_pimpinan`, `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** Siapkan sesi masing-masing role.
- **Test Data:** Akses tombol Create/Edit/Delete di menu Tagihan, WR, Pengajuan, Setoran, Banner.
- **Lokasi Menu:** Seluruh menu sidebar Web Admin.

**Langkah pengujian:**
1. Login `qa_pimpinan` → buka `/admin/wajib-retribusi`, `/admin/tagihan`, `/admin/laporan`, `/admin/audit-logs`. Coba akses `/admin/wajib-retribusi/create` → harus `403`.
2. Login `qa_bendahara` → pastikan bisa akses `/admin/setoran`, `/admin/pembayaran`, `/admin/laporan`, tetapi `/admin/banner` dan `/admin/tps` ditolak `403`.

**Expected Result:**
- Prinsip *least privilege* terpenuhi pada UI maupun backend controller.

**Backend Verification:**
- HTTP `200` untuk modul diizinkan, HTTP `403` untuk modul tidak diizinkan.

**Postcondition / Cleanup:** Logout.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## L. Laporan, Audit Log & Banner

### TC-LAP-01 — Filter Laporan Bulanan & Tahunan + Konsistensi Nominal
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara` / `qa_pimpinan`
- **Platform:** Web Admin
- **Precondition:** Data tagihan dan pembayaran baseline 2026 tersedia.
- **Test Data:** Filter Bulan `6`, Tahun `2026` → lalu Filter Bulan `5`, Tahun `2026` (bulan tagihan dibatalkan).
- **Lokasi Menu:** Sidebar → **Laporan & Audit → Laporan** (`/admin/laporan`).

**Langkah pengujian:**
1. Buka `/admin/laporan`.
2. Pilih Bulan `6` dan Tahun `2026`, klik **Filter**.
3. Periksa kartu `Total Tagihan`, `Total Tagihan Lunas`, `Total Pembayaran`, dan `Tunggakan` (perbaikan audit A7).
4. Ubah filter ke Bulan `5` dan Tahun `2026` (yang berisi `INV-202605-000101` berstatus `dibatalkan`).

**Expected Result:**
- Bulan `6/2026`: menampilkan total tagihan Rp 15.000, tagihan lunas Rp 15.000, tunggakan Rp 0.
- Bulan `5/2026`: tagihan `dibatalkan` **dikecualikan** dari perhitungan tagihan aktif & tunggakan (Rp 0).

**Backend Verification:**
- Endpoint: `GET /admin/laporan?bulan=6&tahun=2026` → `200 OK`.
- SQL read-only: `SELECT status, COALESCE(SUM(nominal),0) FROM tagihans WHERE bulan = 5 AND tahun = 2026 GROUP BY status;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-02 — Export Laporan CSV
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_bendahara` / `qa_pimpinan`
- **Platform:** Web Admin
- **Precondition:** Berada di `/admin/laporan` dengan filter Tahun `2026`.
- **Test Data:** Filter Bulan `6` Tahun `2026` (atau semua bulan 2026).
- **Lokasi Menu:** `/admin/laporan` → klik tombol **Export CSV** (`/admin/laporan/export`).

**Langkah pengujian:**
1. Klik tombol **Export CSV**.
2. Buka file `.csv` yang terunduh menggunakan Excel atau Notepad.

**Expected Result:**
- File `.csv` berhasil terunduh (`200 OK`, `Content-Type: text/csv`).
- Isi kolom dan nominal pada CSV sama dengan data yang ditampilkan pada tabel laporan Web Admin.

**Backend Verification:**
- Endpoint: `GET /admin/laporan/export` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-03 — Melihat & Memfilter Audit Log
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin` atau `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** Sudah ada beberapa aktivitas admin/transaksi sebelumnya.
- **Test Data:** Halaman `/admin/audit-logs`.
- **Lokasi Menu:** Sidebar → **Laporan & Audit → Audit Log** (`/admin/audit-logs`).

**Langkah pengujian:**
1. Buka `/admin/audit-logs`.
2. Periksa entri log terbaru (aksi verifikasi pengajuan, pembatalan pembayaran, verifikasi setoran, perubahan role).
3. Verifikasi **tidak ada** data sensitif (password plaintext, token Bearer, raw KTP) yang muncul di kolom detail/payload.

**Expected Result:**
- Tabel audit log menampilkan riwayat terurut terbaru dengan data aman dan terstruktur.

**Backend Verification:**
- Endpoint: `GET /admin/audit-logs` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-04 — Proteksi Akses Laporan & Audit Log Tanpa Permission
- **Prioritas:** Medium
- **Jenis pengujian:** Security
- **Role:** Role tanpa `audit.view` (misal `qa_bendahara`)
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_bendahara`.
- **Test Data:** URL `/admin/audit-logs`.
- **Lokasi Menu:** Address bar browser.

**Langkah pengujian:**
1. Login sebagai `qa_bendahara`.
2. Akses langsung `http://127.0.0.1:8000/admin/audit-logs`.

**Expected Result:**
- Ditolak dengan `403 Forbidden` (jika `bendahara` tidak diberi `audit.view`).

**Backend Verification:**
- Middleware/controller mengecek `audit.view`.

**Postcondition / Cleanup:** Logout.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-05 — Tambah & Edit Banner Slideshow
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** `php artisan storage:link` sudah dijalankan. Siapkan 1 file gambar `.png`/`.jpg` < 2MB.
- **Test Data:** Judul `Promo Tertib Sampah QA`, Deskripsi `Deskripsi banner uji`, Urutan `2`, Status `Aktif`.
- **Lokasi Menu:** Sidebar → **Sistem → Banner Slideshow** (`/admin/banner`) → **+ Tambah Banner**.

**Langkah pengujian:**
1. Klik **+ Tambah Banner**, isi data, unggah file gambar valid, klik **Simpan**.
2. Periksa thumbnail gambar tampil normal di daftar banner.
3. Klik **Edit**, ubah judul menjadi `Promo Tertib Sampah QA Revisi`, klik **Simpan**.

**Expected Result:**
- Banner tersimpan ke `storage/app/public/banners/` dan gambar tampil di Web Admin tanpa broken image.

**Backend Verification:**
- Endpoints: `POST /admin/banner`, `PUT /admin/banner/{id}` → `302 Found`.
- SQL read-only: `SELECT judul, gambar, is_active, urutan FROM banners ORDER BY urutan;`

**Postcondition / Cleanup:** Lanjutkan ke `TC-LAP-06` dan `TC-LAP-07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-06 — Aktivasi, Penonaktifan & Sinkronisasi Banner dengan API/Flutter
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_admindinas` + Warga Flutter
- **Platform:** Web Admin + Flutter Warga
- **Precondition:** Banner `Promo Tertib Sampah QA Revisi` aktif dan `Banner Nonaktif (Testing)` nonaktif.
- **Test Data:** Endpoint `GET /api/mobile/banners` & Beranda Flutter Warga.
- **Lokasi Menu:** `/admin/banner` + Beranda Aplikasi Warga.

**Langkah pengujian:**
1. Buka `http://127.0.0.1:8000/api/mobile/banners` (atau refresh Beranda Flutter Warga).
2. Pastikan hanya banner berstatus **Aktif** yang muncul (`Tertib Retribusi Sampah Kudus 2026` & `Promo Tertib Sampah QA Revisi`), sedangkan `Banner Nonaktif (Testing)` **tidak** muncul.
3. Nonaktifkan `Promo Tertib Sampah QA Revisi` di Web Admin, lalu refresh ulang Beranda Warga.

**Expected Result:**
- Banner nonaktif langsung menghilang dari API dan slider Beranda Flutter.
- URL gambar memakai path valid `/storage/...` (perbaikan audit E4: tidak lagi `/mobile/storage/`).

**Backend Verification:**
- Endpoint: `GET /api/mobile/banners` → `200 OK`.

**Postcondition / Cleanup:** Lanjutkan ke `TC-LAP-07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-07 — Hapus Banner Slideshow & Validasi File Non-Gambar
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Negative
- **Role:** `qa_admindinas`
- **Platform:** Web Admin
- **Precondition:** Banner `Promo Tertib Sampah QA Revisi` tersedia.
- **Test Data:** Upload file `.txt` (negatif), lalu hapus banner uji.
- **Lokasi Menu:** `/admin/banner`.

**Langkah pengujian:**
1. Coba upload file `.txt` di `/admin/banner/create` → pastikan ditolak validasi gambar.
2. Hapus banner `Promo Tertib Sampah QA Revisi` dari daftar.

**Expected Result:**
- File non-gambar ditolak dengan pesan validasi; penghapusan banner berhasil membersihkan record DB dan file terkait.

**Backend Verification:**
- Endpoint: `DELETE /admin/banner/{id}` → `302 Found`.

**Postcondition / Cleanup:** Banner uji terhapus, menyisakan 2 banner baseline.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-WIL-08 — CRUD Desa Lengkap & Proteksi FK Relasi Wilayah
- **Prioritas:** High
- **Jenis pengujian:** Positive / Negative
- **Role:** `qa_admindinas`, `qa_pimpinan`
- **Platform:** Web Admin
- **Precondition:** Login sebagai `qa_admindinas`.
- **Test Data:** Desa uji `Desa QA Sementara` pada Kecamatan `Bae`, lalu percobaan hapus Desa `Dersalam` (yang masih dipakai WR/TPS).
- **Lokasi Menu:** Sidebar → **Data Master → Wilayah** → klik **Edit** pada Kecamatan `Bae` (`/admin/wilayah/{id}/edit`).

**Langkah pengujian:**
1. Tambahkan `Desa QA Sementara`, pastikan flash sukses tampil dan nama desa muncul pada tabel.
2. Coba tambahkan lagi `Desa QA Sementara` pada kecamatan yang sama → verifikasi validasi duplikat menolak.
3. Ubah nama `Desa QA Sementara` menjadi `Desa QA Revisi` lalu simpan.
4. Hapus `Desa QA Revisi` → verifikasi berhasil dihapus.
5. Coba hapus Desa `Dersalam` yang masih memiliki WR/TPS/Penugasan → verifikasi ditolak dengan pesan error FK.
6. Login sebagai `qa_pimpinan` dan pastikan tidak dapat memodifikasi data desa (`403 Forbidden`).

**Expected Result:**
- Tambah, edit, dan hapus desa tidak terpakai berjalan normal dan tercatat di Audit Log; desa yang sedang dipakai terlindungi dari penghapusan.

**Backend Verification:** `POST /admin/wilayah/{kecamatan}/desa`, `PUT /admin/desa/{desa}`, `DELETE /admin/desa/{desa}` → `302 Found` / `403`.
**Postcondition / Cleanup:** `Desa QA Revisi` telah terhapus.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-LAP-08 — Export Laporan PDF & Konsistensi Nominal dengan CSV / Web UI
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_bendahara`, `qa_auditor`
- **Platform:** Web Admin
- **Precondition:** Periode laporan memiliki pembayaran valid, tagihan `dibatalkan`, dan/atau pembayaran `dibatalkan`.
- **Test Data:** Filter bulan & tahun yang memiliki data transaksi.
- **Lokasi Menu:** Sidebar → **Laporan & Audit → Laporan Keuangan** (`/admin/laporan`).

**Langkah pengujian:**
1. Catat angka **Total Tagihan Aktif**, **Tagihan Lunas**, **Total Nominal Tagihan**, dan **Total Nominal Dibayar** di halaman Web Admin.
2. Klik **Export CSV** dan **Export PDF** untuk periode yang sama.
3. Bandingkan seluruh transaksi dan total nominal antara Web UI, CSV, dan PDF.
4. Pastikan tagihan `dibatalkan` dan pembayaran `dibatalkan` tidak terhitung pada ketiganya.

**Expected Result:**
- File PDF terunduh valid (`application/pdf`), ber-Kop Surat instansi dinamis, dan nominal identik 100% dengan Web UI serta CSV.
- Role tanpa `laporan.export` mendapat `403 Forbidden`.

**Backend Verification:** `GET /admin/laporan/pdf?bulan={m}&tahun={y}` → `200 OK` (`Content-Type: application/pdf`).
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SET-01 — Pengaturan Kontak Resmi Help Center & Sinkronisasi Mobile `/app-config`
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_superadmin`
- **Platform:** Web Admin + API / Flutter
- **Precondition:** Login sebagai `qa_superadmin`.
- **Test Data:** `kontak_wa = 081234567890`, `kontak_email = layanan@kuduskab.go.id`, lalu uji pengosongan field.
- **Lokasi Menu:** Sidebar → **Sistem → Pengaturan Sistem → Siklus & Kontak Layanan** (`/admin/pengaturan`).

**Langkah pengujian:**
1. Isi Nama Instansi, Nomor WA (`081234567890`), Email, Alamat, Jam Operasional lalu simpan.
2. Buka `GET /api/mobile/app-config` dan layar **Pusat Bantuan** di Flutter → verifikasi WA ternormalisasi `6281234567890` dan tampil dinamis.
3. Kosongkan field `kontak_wa` lalu simpan → verifikasi `/app-config` mengembalikan `kontak_wa: null` dan tombol WhatsApp disembunyikan (tanpa nomor dummy).

**Expected Result:**
- Perubahan kontak langsung tersinkronisasi ke Flutter & tercatat di `audit_logs`.

**Backend Verification:** `POST /admin/pengaturan` → `302 Found`; `GET /api/mobile/app-config` → `200 OK`.
**Postcondition / Cleanup:** Kembalikan pengaturan kontak resmi sesuai kebutuhan QA.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-BRD-01 — Broadcast FCM Massal: Pratinjau Target, Pengiriman, Audit Log & RBAC
- **Prioritas:** High
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_admindinas`, `qa_pimpinan`, `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** Minimal 1 warga memiliki `device_tokens` aktif dan 1 warga mematikan preferensi notifikasi.
- **Test Data:** Segmen `Semua Warga`, Judul `Pengumuman QA`, Pesan `Simulasi pengumuman jadwal pengambilan`.
- **Lokasi Menu:** Sidebar → **Sistem → Pengaturan Sistem → Broadcast FCM** (`/admin/broadcast`).

**Langkah pengujian:**
1. Login sebagai `qa_admindinas`, buka `/admin/broadcast/create`, klik **Cek Estimasi Penerima**.
2. Verifikasi angka total pengguna, pengguna berperangkat aktif (`device_tokens`), dan yang difilter oleh `notification_preferences`.
3. Submit form broadcast → verifikasi riwayat tampil di `/admin/broadcast` dan tercatat di `/admin/audit-logs`.
4. Login sebagai `qa_pimpinan` → dapat melihat riwayat (`/admin/broadcast` `200`) tetapi ditolak membuat (`/admin/broadcast/create` `403`).
5. Login sebagai `qa_bendahara` → ditolak mengakses `/admin/broadcast` (`403`).

**Expected Result:**
- Preview akurat menggunakan `device_tokens` + `notification_preferences`; RBAC least-privilege ditegakkan; apabila kredensial FCM belum diisi di `.env`, status tampil sebagai peringatan informatif tanpa crash atau klaim palsu.

**Backend Verification:** `GET /admin/broadcast/preview`, `POST /admin/broadcast` → `200`/`302`; tabel `broadcast_notifications` & `audit_logs`.
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
