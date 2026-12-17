# 02 — Persiapan Akun dan Data Testing

Seluruh akun dan data uji pada panduan ini **100% fiktif** dan di-generate secara otomatis oleh seeder khusus **`ManualTestingSeeder`** (`dashboard-Retribusi-Kudus/database/seeders/ManualTestingSeeder.php`).

> [!IMPORTANT]
> `ManualTestingSeeder` hanya bisa berjalan saat `APP_ENV=local` atau `APP_ENV=testing` dan bersifat **idempoten** (aman dijalankan ulang menggunakan `updateOrCreate` / `firstOrCreate`). Tidak ada credential produksi yang digunakan.

---

## 1. Daftar Lengkap Akun Testing

**Password standar seluruh akun testing:** `Password123!`

| # | Nama Akun | Username | Email | Password | Role (`role` / `role_id`) | Ringkasan Permission | Wilayah Penugasan | Tujuan Penggunaan |
|---|---|---|---|---|---|---|---|---|
| 1 | **Super Admin QA** | `qa_superadmin` | `qa.superadmin@retribusikudus.test` | `Password123!` | `super_admin` | Semua permission (wildcard penuh) | — | Pengujian seluruh modul Web Admin, proteksi akun Super Admin, manajemen Role/Permission |
| 2 | **Admin Dinas QA** | `qa_admindinas` | `qa.admindinas@retribusikudus.test` | `Password123!` | `admin_dinas` | Operasional penuh (Wilayah, Jenis, Tarif, WR, Pengajuan, Tagihan, Pembayaran, Petugas, TPS, Pengambilan, Banner, Laporan); tidak boleh ubah Super Admin | — | Pengujian operasional harian dinas & verifikasi proteksi Super Admin |
| 3 | **Bendahara QA** | `qa_bendahara` | `qa.bendahara@retribusikudus.test` | `Password123!` | `bendahara` | `dashboard.view`, `tagihan.view`, `pembayaran.*`, `setoran.view`, `setoran.update`, `laporan.view` | — | Verifikasi setoran (terima/tolak), rekonsiliasi pembayaran, laporan keuangan, tes batas akses modul non-keuangan |
| 4 | **Pimpinan QA** | `qa_pimpinan` | `qa.pimpinan@retribusikudus.test` | `Password123!` | `pimpinan` | Read-only monitoring (`dashboard.view`, `laporan.view`, `audit.view`, view operasional tanpa create/update/delete) | — | Pengujian akses monitoring pimpinan & blokir aksi ubah/hapus |
| 5 | **Auditor Custom QA** | `qa_auditor` | `qa.auditor@retribusikudus.test` | `Password123!` | `auditor_testing` *(custom role)* | **Hanya 3 izin:** `dashboard.view`, `laporan.view`, `audit.view` | — | Pengujian custom role dengan permission terbatas (masuk dashboard diizinkan, akses modul lain 403) |
| 6 | **Petugas A** | `qa_petugas_a` | `qa.petugasa@retribusikudus.test` | `Password123!` | `petugas` | Mobile Petugas API (`role:petugas`) | **Kec. Bae**, `desa_id = NULL`, `rw = NULL`, tipe **`keduanya`** | Pengujian penagihan tunai online/offline, setoran, rute TPS/Warga, scan QR & pengambilan sampah Kec. Bae |
| 7 | **Petugas B** | `qa_petugas_b` | `qa.petugasb@retribusikudus.test` | `Password123!` | `petugas` | Mobile Petugas API (`role:petugas`) | **Kec. Dawe**, Desa **Colo**, RW **`001`**, tipe **`penagihan`** | Pengujian isolasi lintas wilayah (hanya lihat Dawe), isolasi penugasan (`penagihan` dilarang scan/ambil sampah), dan uji pergantian akun SQLite offline |
| 8 | **Petugas C** | `qa_petugas_c` | `qa.petugasc@retribusikudus.test` | `Password123!` | `petugas` | Mobile Petugas API (`role:petugas`) | **Kec. Bae**, Desa **Dersalam**, `rw = NULL`, tipe **`pengambilan`** | Pengujian pemisahan tanggung jawab: hanya boleh lihat TPS/rute & catat pengambilan sampah, dilarang melihat/menerima pembayaran tagihan |
| 9 | **Warga A** | `qa_warga_a` | `qa.wargaa@retribusikudus.test` | `Password123!` | `user` | Mobile Warga API (`role:user`) | WR Aktif: `WR-QA-BAE-0001` (Kec. Bae, Desa Dersalam, RT 001 / RW 002) | Pengujian dashboard WR aktif, tagihan belum bayar, Midtrans, QR Code WR, status & riwayat pengambilan sampah, ganti password, preferensi notif |
| 10 | **Warga B** | `qa_warga_b` | `qa.wargab@retribusikudus.test` | `Password123!` | `user` | Mobile Warga API (`role:user`) | Belum WR aktif (punya pengajuan `menunggu` & `ditolak`) | Pengujian status pengajuan pending/ditolak, review & persetujuan pengajuan oleh Admin, dan uji IDOR (dilarang mengakses dokumen/tagihan Warga A) |
| 11 | **Warga Dawe** | `qa_warga_dawe` | `qa.wargadawe@retribusikudus.test` | `Password123!` | `user` | Mobile Warga API (`role:user`) | WR Aktif: `WR-QA-DAWE-0001` (Kec. Dawe, Desa Colo, RT 001 / RW 001) | Target uji isolasi wilayah Petugas A vs Petugas B & uji QR lintas wilayah |

---

## 2. Inventaris Data Testing Saling Terhubung

`ManualTestingSeeder` menyiapkan relasi data menyeluruh berikut:

### 2.1 Master Wilayah, Jenis Retribusi & Tarif
- **Kecamatan & Desa:**
  - `Bae` → Desa `Dersalam`, `Karangbener` (+ seluruh desa dari `DesaSeeder`)
  - `Dawe` → Desa `Colo`
  - `Kota` → Desa `Barongan`
- **Jenis Retribusi:**
  - `RT` — Rumah Tangga
  - `UMKM` — Usaha Mikro / Warung
  - `QA_NOTARIF` — Kategori Tanpa Tarif (Testing) *(sengaja tidak diberi tarif aktif untuk uji edge case generate tagihan)*
- **Tarif:**
  - `RT` periode `2024` — Rp 10.000 / bulan — **`is_aktif = false`** *(nonaktif, tidak boleh terpakai)*
  - `RT` periode `2026` — Rp 15.000 / bulan — **`is_aktif = true`** *(tarif aktif)*
  - `UMKM` periode `2026` — Rp 30.000 / bulan — **`is_aktif = true`** *(tarif aktif)*

### 2.2 Master TPS & QR Code Deterministik
| Kode TPS | Nama TPS | Wilayah | QR Code | Jadwal / Interval | Status |
|---|---|---|---|---|---|
| `TPS-BAE-001` | TPS 3R Dersalam Bae | Kec. Bae, Desa Dersalam | `TPSQR-TEST-BAE-001` | Senin, Rabu, Jumat (2 hari) | Aktif |
| `TPS-DAWE-001` | TPS Colo Dawe | Kec. Dawe, Desa Colo | `TPSQR-TEST-DAWE-01` | Selasa, Jumat (3 hari) | Aktif |

### 2.3 Pengajuan & Wajib Retribusi (WR)
| No. Pengajuan | Pemohon | NIK Fiktif | Status Pengajuan | Kode WR | QR Code WR | Wilayah & TPS |
|---|---|---|---|---|---|---|
| `REG-QA-202609-0001` | `qa_warga_a` | `3319000000000001` | `disetujui` (+ KTP privat + histori) | `WR-QA-BAE-0001` | `WRQR-TEST-WARGA-A01` | Bae / Dersalam, RT 001 RW 002, `TPS-BAE-001` |
| `REG-QA-202609-0002` | `qa_warga_b` | `3319000000000002` | **`menunggu`** (+ KTP privat + histori) | *(belum ada)* | — | Bae / Karangbener, RT 002 RW 003 (UMKM) |
| `REG-QA-202609-0003` | `qa_warga_b` | `3319000000000002` | **`ditolak`** | *(tidak ada)* | — | Bae / Karangbener |
| `REG-QA-202609-0004` | `qa_warga_dawe` | `3319000000000003` | `disetujui` | `WR-QA-DAWE-0001` | `WRQR-TEST-DAWE-0001` | Dawe / Colo, RT 001 RW 001, `TPS-DAWE-001` |
| `REG-QA-202609-0005` | `qa_superadmin` | `3319000000000005` | `disetujui` | `WR-QA-NOTARIF-01` | `WRQR-TEST-NOTARIF01` | Bae / Dersalam (`QA_NOTARIF`) |

> [!TIP]
> Gunakan [qr-test-sheet.html](./qr-assets/qr-test-sheet.html) untuk menampilkan atau mencetak QR Code `WRQR-TEST-WARGA-A01`, `WRQR-TEST-DAWE-0001`, `TPSQR-TEST-BAE-001`, `TPSQR-TEST-DAWE-01`, serta 1 QR tidak valid (`INVALID-QR-999999`) saat menguji kamera scanner Petugas.

### 2.4 Tagihan, Pembayaran, Setoran, Pengambilan & Banner
- **Tagihan:**
  - `INV-202605-000101` — `WR-QA-BAE-0001` (Mei 2026) — Rp 15.000 — **`dibatalkan`** *(uji blokir bayar tagihan batal)*
  - `INV-202606-000101` — `WR-QA-BAE-0001` (Jun 2026) — Rp 15.000 — **`lunas`** (Tunai oleh Petugas A, sudah disetor `SET-QA-202606-0001` status `diterima`)
  - `INV-202607-000101` — `WR-QA-BAE-0001` (Jul 2026) — Rp 15.000 — **`lunas`** (Midtrans QRIS `RET-QA-202607-0001`, tidak boleh masuk rekap tunai petugas)
  - `INV-202608-000101` — `WR-QA-BAE-0001` (Agu 2026) — Rp 15.000 — **`lunas`** (Tunai offline kemarin `BYR-QA-KEMARIN-0003`, pernah masuk setoran ditolak `SET-QA-202608-0002`, kini `is_setor=false` → siap uji rekap & setor ulang lintas hari!)
  - `INV-202609-000101` — `WR-QA-BAE-0001` (Sep 2026) — Rp 15.000 — **`belum_bayar`** *(siap uji pembayaran tunai / Midtrans)*
  - `INV-202610-000101` — `WR-QA-BAE-0001` (Okt 2026) — Rp 15.000 — **`belum_bayar`** *(cadangan untuk uji offline / Midtrans)*
  - `INV-202609-000201` — `WR-QA-DAWE-0001` (Sep 2026) — Rp 15.000 — **`belum_bayar`** *(uji lintas wilayah Dawe)*
- **Riwayat Pengambilan Sampah:**
  - 1 catatan selesai untuk `WR-QA-BAE-0001` bertanggal **3 hari lalu** (sehingga pengambilan **hari ini** masih kosong dan siap diuji tanpa langsung 409).
- **Banner:**
  - 1 banner aktif (`Tertib Retribusi Sampah Kudus 2026`, urutan 1) dan 1 banner nonaktif (`Banner Nonaktif (Testing)` — tidak boleh tampil di API mobile).

---

## 3. Cara Membuat & Mengembalikan Data Testing Secara Aman

> [!CAUTION]
> **JANGAN PERNAH** menjalankan `migrate:fresh` atau `db:wipe` pada database utama/produksi. Selalu gunakan file SQLite testing terpisah atau database MySQL khusus `retribusi_kudus_testing`.

### 3.1 Membuat Snapshot Awal (Metode SQLite — Paling Aman)
Setelah menjalankan migrasi dan `ManualTestingSeeder` pertama kali:
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\dashboard-Retribusi-Kudus"
php artisan migrate
php artisan db:seed --class=ManualTestingSeeder
Copy-Item database\database.sqlite database\database.testing.baseline.sqlite
```

### 3.2 Mengembalikan Kondisi Baseline Setelah Selesai Satu Siklus Testing
Cukup hentikan `php artisan serve` (jika SQLite terkunci), salin kembali snapshot baseline, lalu nyalakan lagi server:
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\dashboard-Retribusi-Kudus"
Copy-Item database\database.testing.baseline.sqlite database\database.sqlite -Force
```

### 3.3 Mengembalikan Kondisi Baseline (Metode MySQL Khusus Testing)
Buat backup sekali setelah seeding awal:
```powershell
mysqldump -u root retribusi_kudus_testing > database\testing_baseline.sql
```
Untuk mengembalikan ke kondisi awal:
```powershell
mysql -u root retribusi_kudus_testing < database\testing_baseline.sql
```

### 3.4 Mengetahui ID Resource Aktual (Untuk Variabel Postman)
Jalankan perintah read-only berikut di `dashboard-Retribusi-Kudus` untuk melihat ID aktual data uji pada database Anda:
```powershell
php artisan tinker --execute="echo json_encode(['tagihan_id_bae' => \App\Models\Tagihan::where('nomor_tagihan','INV-202609-000101')->value('id'), 'tagihan_id_bae_2' => \App\Models\Tagihan::where('nomor_tagihan','INV-202610-000101')->value('id'), 'tagihan_id_dawe' => \App\Models\Tagihan::where('nomor_tagihan','INV-202609-000201')->value('id'), 'tagihan_id_batal' => \App\Models\Tagihan::where('nomor_tagihan','INV-202605-000101')->value('id'), 'wr_id_bae' => \App\Models\WajibRetribusi::where('kode','WR-QA-BAE-0001')->value('id'), 'tps_id_bae' => \App\Models\Tps::where('kode_tps','TPS-BAE-001')->value('id'), 'dokumen_id_warga_a' => \App\Models\DokumenPengajuan::first()?->id], JSON_PRETTY_PRINT);"
```
Salin angka ID yang muncul ke environment Postman (`postman/Local-Testing.postman_environment.json`) jika berbeda dengan nilai default.
