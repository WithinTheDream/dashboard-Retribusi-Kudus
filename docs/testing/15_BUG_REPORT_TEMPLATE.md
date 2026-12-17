# 15 — Template Laporan Bug (`Bug Reporting Template`)

Gunakan template di bawah ini setiap kali Anda menemukan kegagalan (*Failed*) atau perilaku tak terduga selama pengujian manual. Simpan daftar bug pada issue tracker proyek atau buat file baru di folder ini (misal `BUG_LOG.md`).

---

## 1. Template Kosong (Salin untuk Setiap Bug Baru)

```markdown
### [BUG-XXXX] — <Judul Bug Singkat & Spesifik>

- **Bug ID:** BUG-XXXX
- **Judul Bug:** <Ringkasan masalah, misal: "Gagal menyimpan pengajuan saat memilih Desa Karangbener">
- **Test Case ID:** TC-XXXX-XX
- **Severity:** Critical / High / Medium / Low
- **Priority:** P0 (Blocker) / P1 (High) / P2 (Medium) / P3 (Low)
- **Platform:** Web Admin / Flutter Warga / Flutter Petugas / API Backend
- **Role:** <Akun & role yang dipakai, misal: qa_petugas_a (petugas)>
- **Environment:**
  - OS & Perangkat: <misal: Android 14 Emulator Pixel 7 / Windows 11 Chrome 131>
  - Laravel / PHP: <misal: Laravel 13.26.1 / PHP 8.4.4>
  - Database: <SQLite / MySQL 8.0>
  - Flutter / Build Mode: <misal: Flutter 3.35.2 (debug)>
  - Base URL: <misal: http://10.0.2.2:8000/api/mobile>

#### Preconditions
- <Kondisi awal sebelum bug muncul, misal: Baseline seeder aktif, tagihan INV-202609-000101 berstatus belum_bayar>

#### Steps to Reproduce
1. <Langkah 1>
2. <Langkah 2>
3. <Langkah 3>

#### Expected Result
- <Perilaku yang seharusnya terjadi sesuai Test Case>

#### Actual Result
- <Perilaku aktual yang terjadi saat diuji>

#### Screenshot / Screen Recording
- <Lampirkan path file gambar/video atau link bukti visual>

#### API Request & Response *(Jika Terkait API)*
- **Endpoint:** `<METHOD> <URL>`
- **HTTP Status:** `<misal: 500 Internal Server Error>`
- **Request Body (disamarkan):**
  ```json
  {}
  ```
- **Response Body:**
  ```json
  {}
  ```

#### Log Error
- **Laravel Log (`storage/logs/laravel.log`):**
  ```text
  <Tempel 10-20 baris pesan error relevan, pastikan TANPA password/token/key>
  ```
- **Flutter Console / Browser Console:**
  ```text
  <Tempel pesan exception Dart / JS console>
  ```

#### Data Terkait (Disamarkan)
- ID Resource: <misal: tagihan_id=4, nomor_tagihan=INV-202609-000101>
- Data pribadi/sensitif: <Gunakan data fiktif atau disamarkan, misal NIK 3319********0001>

#### Status Perbaikan
- [ ] Open
- [ ] In Progress
- [ ] Fixed (Menunggu Retest)
- [ ] Verified / Closed
- [ ] Won't Fix / Deferred

#### Regression Test Result
- **Tanggal Retest:** <YYYY-MM-DD>
- **Commit / Versi Perbaikan:** <hash atau deskripsi>
- **Hasil Retest:** Passed / Failed
- **Catatan:** <Konfirmasi bug hilang dan fitur terkait tidak rusak>
```

---

## 2. Panduan Klasifikasi Severity & Priority

| Level | Definisi |
|---|---|
| **Critical** | Celah keamanan (IDOR, bypass auth/RBAC, kebocoran KTP/data offline), kesalahan perhitungan uang/double payment, crash fatal yang menghentikan alur bisnis inti |
| **High** | Fitur utama gagal berjalan sesuai spesifikasi namun masih ada workaround sementara, atau validasi penting terlewat |
| **Medium** | Error non-fatal, ketidaksesuaian pesan validasi, masalah filter/pagination, atau minor functional glitch |
| **Low** | Masalah kosmetik UI, typo teks, alignment kecil, atau peningkatan UX opsional |

---

## 3. `[CONTOH PENGISIAN / SAMPLE ONLY — BUKAN BUG AKTUAL]`

> [!WARNING]
> **PERHATIAN:** Bagian di bawah ini **HANYALAH CONTOH REFERENSI PENGISIAN TEMPLATE** dan **bukan** bug aktual yang ditemukan pada pengujian saat ini.

### [CONTOH / SAMPLE] BUG-0000 — Captcha Login Web Admin Gagal Dimuat (HTTP 500) Saat Ekstensi PHP `gd` Nonaktif

- **Bug ID:** `BUG-0000` *(CONTOH)*
- **Judul Bug:** Gambar captcha pada halaman `/login` Web Admin tidak muncul dan mengembalikan HTTP 500 ketika ekstensi PHP `gd` belum diaktifkan
- **Test Case ID:** `TC-AUTH-01`
- **Severity:** High
- **Priority:** P1 (High)
- **Platform:** Web Admin
- **Role:** Guest (`qa_superadmin` saat mencoba login)
- **Environment:**
  - OS & Perangkat: Windows 11, Google Chrome 131
  - Laravel / PHP: Laravel 13.26.1 / PHP 8.4.4
  - Database: SQLite lokal (`database/database.sqlite`)
  - Base URL: `http://127.0.0.1:8000`

#### Preconditions
- Server lokal dijalankan dengan `php artisan serve`, ekstensi `gd` pada `php.ini` dalam keadaan dikomentari (`;extension=gd`).

#### Steps to Reproduce
1. Buka browser dan kunjungi `http://127.0.0.1:8000/login`.
2. Amati area gambar captcha di atas kolom input captcha.
3. Buka DevTools → tab Network dan lihat request `GET /captcha-image`.

#### Expected Result
- Gambar captcha 5 karakter tampil jelas dengan status `200 OK` (`Content-Type: image/png`).

#### Actual Result
- Ikon broken image muncul pada kolom captcha; request `GET /captcha-image` mengembalikan HTTP `500 Internal Server Error`.

#### Screenshot / Screen Recording
- `screenshots/sample_captcha_500.png` *(contoh)*

#### API Request & Response
- **Endpoint:** `GET http://127.0.0.1:8000/captcha-image`
- **HTTP Status:** `500 Internal Server Error`
- **Response Body:** *(HTML error page karena `APP_DEBUG=true`)*

#### Log Error
- **Laravel Log (`storage/logs/laravel.log`):**
  ```text
  local.ERROR: Call to undefined function App\Http\Controllers\imagecreatetruecolor()
  ```

#### Data Terkait (Disamarkan)
- Tidak ada data pengguna sensitif terlibat.

#### Status Perbaikan
- [x] Verified / Closed *(CONTOH: Diselesaikan dengan mengaktifkan `extension=gd` pada `php.ini` sesuai `01_ENVIRONMENT_SETUP.md`)*

#### Regression Test Result
- **Tanggal Retest:** *(CONTOH)* 2026-12-17
- **Hasil Retest:** Passed *(CONTOH — Setelah `extension=gd` aktif, `GET /captcha-image` kembali `200 OK` dan login berhasil)*
