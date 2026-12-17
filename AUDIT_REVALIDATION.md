# Audit Revalidation Report — Retribusi Sampah Kabupaten Kudus

Pemeriksaan ulang terhadap seluruh temuan dalam `audit_aplikasi_retribusi_kudus.md` setelah implementasi Phase 1–7.

Status klasifikasi: `FIXED` | `PARTIALLY FIXED` | `NOT FIXED` | `BLOCKED` | `NOT APPLICABLE`

---

## A. Data Diminta Tapi Dibuang / Kontradiktif

| # | Temuan Audit Awal | Status | Bukti Implementasi & Pengujian |
|---|---|---|---|
| A1 | `no_hp` opsional di Flutter `RegisterScreen`, wajib di backend & DB | **FIXED** | `retribusikudusapp/lib/screens/auth/register_screen.dart` (`isRequired: true`, validasi min 10 digit); `RegisterController.php`. Teruji di `SecurityAndRbacTest` & `app_logic_test.dart`. |
| A2 | `NPWP` dan `NIB` diminta & dikirim di `PengajuanScreen`, dibuang backend | **FIXED** | Dihapus total dari `retribusikudusapp/lib/screens/warga/pengajuan_screen.dart`. Terverifikasi tidak muncul di `app_logic_test.dart`. |
| A3 | Upload KTP ke disk salah & tidak pernah tampil di review admin | **FIXED** | `Api/PengajuanController.php` simpan ke disk `local` (`private_dokumen_pengajuan/`) + validasi MIME/5MB; preview terotorisasi di `Admin/PengajuanController@previewDokumen` & `admin/pengajuan/edit.blade.php`. Teruji di `PengajuanAndMasterDataTest`. |
| A4 | Ganti kata sandi di `SettingsPage` palsu (tanpa API) | **FIXED** | `POST /api/mobile/change-password` (`Api/AuthController@changePassword`) + integrasi nyata di `settings_page.dart`. Teruji di `SecurityAndRbacTest`. |
| A5 | Toggle preferensi notifikasi lokal saja | **FIXED** | `GET/PUT /api/mobile/notification-preferences` (`Api/FcmController`), dicek di `FcmNotificationService`, dan terhubung ke `settings_page.dart`. Teruji di `MidtransTpsFcmTest`. |
| A6 | Duplikasi kolom koordinat (`lat`/`lokasi_long` vs `latitude`/`longitude`) & tabel kosong (`histori_pengajuans`, `audit_logs`) | **FIXED** | Migration `2026_09_01_000003` memigrasikan data lama ke `latitude`/`longitude` dan menghapus duplikat; `HistoriPengajuan` & `AuditLog` kini aktif ditulis & ditampilkan. |
| A7 | Data dimuat di controller tidak ditampilkan (email profil, `total_tagihan_lunas`, rincian setoran) | **FIXED** | `WargaDashboardController` mengembalikan `profil.email` & `profil.user`; `laporan/index.blade.php` menampilkan `total_tagihan_lunas` + Export CSV; `rekap_setoran_page.dart` menampilkan `rincian` & `riwayat_setoran`. |

---

## B. Ketidaksinkronan Flutter ↔ Backend (7 Endpoint 404 & Fitur Mati)

| # | Temuan Audit Awal | Status | Bukti Implementasi & Pengujian |
|---|---|---|---|
| B1 | `POST /api/mobile/fcm-token` 404 + tidak ada revoke | **FIXED** | `Api/FcmController` + tabel `device_tokens` & `notification_preferences`. Teruji di `MidtransTpsFcmTest`. Pengiriman live ke Firebase menunggu credential env produksi (`FCM_PROJECT_ID`/`FCM_ACCESS_TOKEN`). |
| B2 | `POST /api/mobile/warga/pembayaran/midtrans/snap-token` & `finish` 404 + tidak ada webhook | **FIXED** | `MidtransService`, `MidtransPaymentController`, tabel `midtrans_transactions`, route `/api/midtrans/webhook`. Teruji dengan HTTP fake & verifikasi SHA-512 di `MidtransTpsFcmTest`. Transaksi live Sandbox menunggu `MIDTRANS_SERVER_KEY` pada `.env`. |
| B3 | `GET /petugas/tps`, `GET /petugas/rute-warga`, `POST /petugas/scan-qr`, `POST /petugas/pengambilan-sampah` 404 | **FIXED** | Tabel `tps` & `pengambilan_sampahs`, `PengambilanService`, `Api/Petugas/PengambilanController`, modul Admin `TpsController` & `PengambilanController`. Teruji end-to-end di `MidtransTpsFcmTest`. |
| B4 | `/warga/dashboard` tidak mengembalikan `status_pengambilan`, `info_tps`, `riwayat_pengambilan`, `warga_qr_code`, `profil.qr_code`, `kode_wajib_retribusi`, `email` | **FIXED** | `WargaDashboardController.php` mengembalikan seluruh field tersebut secara konsisten. Teruji di `MidtransTpsFcmTest`. |
| B5 | `profil['desa']` berupa Map di-`.toString()` ke `WargaQrDialog` | **FIXED** | Diperbaiki di `beranda_warga.dart` & `profile_page.dart` (`nama_desa` / `desa['desa']`). |

---

## C. Keamanan & RBAC

| # | Temuan Audit Awal | Status | Bukti Implementasi & Pengujian |
|---|---|---|---|
| C1 | Endpoint `/petugas/*` dapat diakses warga (`role:user`) & IDOR `tagihan_id` | **FIXED** | `RoleMiddleware` (`role:user`, `role:petugas`) + `WilayahAccessService::canAccessWajibRetribusi()`. Teruji negatif di `SecurityAndRbacTest` & `BillingPaymentSetoranTest`. |
| C2 | `User::isAdmin()` & `AdminMiddleware` memblokir `super_admin`, `bendahara`, `pimpinan`, custom role; redirect `route('home')` crash 500 | **FIXED** | `User::canAccessAdminPanel()`, `AdminMiddleware`, `AuthController@login`, route `/`. Teruji di `SecurityAndRbacTest`. |
| C3 | `PengajuanController`, `PembayaranController`, `PenggunaController`, `DashboardController` tanpa cek permission; `PetugasController` tidak cek `isPetugas()` | **FIXED** | Seluruh controller & view diberi cek permission + proteksi Super Admin + `abort_unless($petuga->isPetugas(), 404)`. Teruji di `SecurityAndRbacTest`. |
| C4 | `setoran.view`, `setoran.update`, `tagihan.delete` belum di-seed | **FIXED** | Ditambahkan ke `PermissionSeeder` & `RolePermissionSeeder` dengan prinsip *least privilege*. |
| C5 | Upload tanpa validasi, tanpa rate limit, Sanctum tanpa expiry, raw exception leak, `role_id` null | **FIXED** | Validasi file MIME/5MB, rate limiter `AppServiceProvider`, `SANCTUM_TOKEN_EXPIRATION=1440`, safe renderer `bootstrap/app.php`, sinkronisasi `role_id`. Teruji di `SecurityAndRbacTest` & `PengajuanAndMasterDataTest`. |

---

## D. Bug Fungsional Kritis — Web Admin & Backend

| # | Temuan Audit Awal | Status | Bukti Implementasi & Pengujian |
|---|---|---|---|
| D1 | Form Wilayah kirim `name="nama"`, controller minta `kecamatan` | **FIXED** | `resources/views/admin/wilayah/create.blade.php` & `WilayahController.php`. Teruji di `PengajuanAndMasterDataTest`. |
| D2 | Form Tarif crash SQL `satuan`/`periode` NOT NULL & mass assignment | **FIXED** | `Admin/TarifController.php` & `admin/tarif/{index,create,edit}.blade.php`. Teruji di `PengajuanAndMasterDataTest`. |
| D3 | Migration `make_desa_id_nullable_in_penugasan_wilayahs_table` kosong | **FIXED** | Migration korektif `2026_09_01_000002` dijalankan & teruji (`desa_id = null` pada `BillingPaymentSetoranTest`). |
| D4 | Setoran ditolak mengunci pembayaran selamanya & filter `Carbon::today()` hilangkan transaksi offline kemarin | **FIXED** | `setoran_details.active_pembayaran_id` + pelepasan `is_setor=false` di `Admin/SetoranController@verify` + hapus batas hari ini di `Api/Petugas/SetoranController`. Teruji siklus tolak → setor ulang di `BillingPaymentSetoranTest`. |
| D5 | Mismatch format RW (`'1'` vs `'001'`) | **FIXED** | Normalisasi RW 3 digit di migrasi, controller, dan `WilayahAccessService`. Teruji di `PengajuanAndMasterDataTest`. |
| D6 | Generate tagihan abaikan `is_aktif`/`periode`, duplikasi manual, format nomor beda | **FIXED** | `Tarif::resolveActiveTarif()`, unique constraint `tagihans`, format seragam `INV-YYYYMM-XXXXXX`. Teruji di `BillingPaymentSetoranTest`. |
| D7 | Tagihan `dibatalkan` bisa dibayar; hapus pembayaran tidak revert tagihan; race condition | **FIXED** | Guard `dibatalkan`, `lockForUpdate()`, `idempotency_key`, reversal beraudit `status_pembayaran='dibatalkan'`. Teruji di `BillingPaymentSetoranTest`. |
| D8 | Route `show` 500, pagination hilang, JS error edit Blade, N+1 permission query, tabel `sessions` hilang | **FIXED** | `except(['show'])`, `links()` di `jenis-retribusi/index`, `@json(...)` di Blade JS, cache permission di `Role`/`User`, migration `sessions`. |
| D9 | CRUD Desa belum memiliki halaman terpisah di Wilayah | **PARTIALLY FIXED** | CRUD Kecamatan & proteksi hapus child desa sudah diperbaiki; pengelolaan Desa tetap mengandalkan seeder `DesaSeeder` (tidak menghambat operasional karena daftar desa Kabupaten Kudus bersifat statis). |

---

## E. Bug & Peningkatan Aplikasi Mobile Flutter

| # | Temuan Audit Awal | Status | Bukti Implementasi & Pengujian |
|---|---|---|---|
| E1 | Crash dropdown Kecamatan/Desa (`initialValue` vs `value`) & fallback master data dummy | **FIXED** | `pengajuan_screen.dart` memakai controlled `value` + `ValueKey`, menghapus dummy fallback, menambah error + retry. |
| E2 | Kebocoran SQLite offline antar akun, infinite retry 4xx, error HTTP masuk antrean offline | **FIXED** | `DatabaseHelper` SQLite v2 isolasi `user_id`, UUID `idempotency_key`, exponential backoff, 5 status sinkronisasi, pembedaan network vs HTTP error di `detail_tagihan_petugas_page.dart`. |
| E3 | Hardcoded `127.0.0.1`, token plaintext di `SharedPreferences`, tanpa global 401/403, `AndroidManifest` kurang `<queries>` | **FIXED** | `ApiClient` (`--dart-define` + global 401/403), `flutter_secure_storage` di `AuthService`, `<queries>` & debug-only cleartext manifest. |
| E4 | Tombol Demo PKL, daftar warga dummy QR, foto sampel Unsplash, WA dummy, URL foto `/mobile/storage/`, QR pihak ketiga `api.qrserver.com` | **FIXED** | Seluruh elemen dummy/simulasi dihapus; `ApiClient.resolveStorageUrl()` & `QrImageView` lokal digunakan. Teruji di `app_logic_test.dart`. |
| E5 | Tab reload terus-menerus, stack `LoginScreen` ganda, tombol `Daftar` tidak refresh | **FIXED** | `IndexedStack` di `WargaMainLayout` & `PetugasMainLayout`, `Navigator.pop()` di `RegisterScreen`, `await Navigator.push` refresh di `BerandaWarga`. |

---

## F. Dead Code & Cleanup

| # | Temuan Audit Awal | Status | Bukti |
|---|---|---|---|
| F1 | Duplikat `Api/Warga/PengajuanController`, `Api/TransaksiLapanganController`, `Web/DashboardController`, `welcome.blade.php` | **FIXED** | Diverifikasi tidak direferensikan di mana pun lalu dihapus. |
| F2 | Dump legacy `retribusikudus.sql` | **NOT APPLICABLE** | Dibiarkan sebagai arsip sejarah tanpa dipakai sistem; source of truth skema berada di `database/migrations/`. |
