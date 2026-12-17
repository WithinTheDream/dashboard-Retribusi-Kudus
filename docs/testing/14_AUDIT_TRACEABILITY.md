# 14 — Matriks Traceability Temuan Audit (`audit_aplikasi_retribusi_kudus.md`)

Matriks ini menghubungkan **seluruh temuan audit awal** (`A1–A7`, `B1–B5`, `C1–C5`, `D1–D9`, `E1–E5`, `F1–F2`) dengan implementasi perbaikannya dan **Test Case ID** yang membuktikan perbaikan tersebut saat pengujian manual.

> [!IMPORTANT]
> Kolom **Actual Result** sengaja dibiarkan kosong dan kolom **Status** menggunakan status awal pra-eksekusi manual (`Not Tested`, `Blocked — Perlu Credential Eksternal`, `Partially Implemented / Not Implemented`, atau `Not Applicable`). Perbarui kolom tersebut setelah Anda menjalankan setiap Test Case.

---

## A. Data Diminta Tapi Dibuang / Kontradiktif

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **A1** | `no_hp` opsional di Flutter `RegisterScreen`, tetapi wajib di backend & DB | `register_screen.dart` mewajibkan `no_hp` (min 10 digit) & sinkron dengan `RegisterController.php` | `TC-WRG-AUTH-01`, `TC-WRG-AUTH-02`, `TC-E2E-01` | Form menolak registrasi tanpa No HP; akun baru tersimpan dengan `no_hp` valid | | Not Tested |
| **A2** | `NPWP` & `NIB` diminta di `PengajuanScreen` Flutter lalu dibuang backend | Field `NPWP` dan `NIB` dihapus total dari form, payload, dan controller | `TC-WRG-AJU-01`, `TC-E2E-01` | Tidak ada input NPWP/NIB di Flutter & tidak dikirim ke API | | Not Tested |
| **A3** | Upload KTP ke disk salah & tidak pernah tampil di review admin; berisiko bocor publik | Disimpan di disk `local` (`private_dokumen_pengajuan/`), validasi MIME/5MB, preview terotorisasi di `/admin/pengajuan/dokumen/{id}` & `/api/mobile/warga/pengajuan/dokumen/{id}` | `TC-WR-06`, `TC-WRG-AJU-06`, `TC-WRG-AJU-07`, `TC-SEC-07`, `TC-SEC-14` | KTP dapat dilihat admin berizin & pemilik, ditolak 403 untuk user lain, 404 pada URL publik | | Not Tested |
| **A4** | Ganti kata sandi di `SettingsPage` palsu (tidak memanggil API) | Endpoint nyata `POST /api/mobile/change-password` + rate limit + revoke token lama + integrasi `settings_page.dart` | `TC-WRG-PROF-02`, `TC-WRG-PROF-03`, `TC-SEC-15` | Password lama salah ditolak 422; ganti berhasil mencabut token lama & login password baru sukses | | Not Tested |
| **A5** | Toggle preferensi notifikasi hanya state lokal | Endpoint `GET`/`PUT /api/mobile/notification-preferences`, tabel `notification_preferences`, dicek `FcmNotificationService` | `TC-WRG-PROF-04`, `TC-FCM-05` | Toggle tersimpan permanen di DB & bertahan setelah app ditutup/dibuka ulang | | Not Tested |
| **A6** | Duplikasi kolom koordinat (`lat`/`lokasi_long` vs `latitude`/`longitude`) & tabel kosong (`histori_pengajuans`, `audit_logs`) | Migrasi data koordinat ke `latitude`/`longitude` & hapus kolom duplikat (`2026_09_01_000003`); penulisan aktif `HistoriPengajuan` & `AuditLog` | `TC-WR-07`, `TC-WR-10`, `TC-BYR-08`, `TC-LAP-03`, `TC-PTG-DASH-05` | Koordinat navigasi peta akurat; histori pengajuan & audit log terisi nyata | | Not Tested |
| **A7** | Data dimuat controller tidak ditampilkan (`email` profil, `total_tagihan_lunas`, rincian setoran) | `WargaDashboardController` kirim `email`; `laporan/index.blade.php` tampilkan `total_tagihan_lunas` + Export CSV; `rekap_setoran_page.dart` tampilkan `rincian` | `TC-WRG-PROF-01`, `TC-LAP-01`, `TC-LAP-02`, `TC-PTG-STR-01` | Email profil, total tagihan lunas laporan, dan rincian pembayaran setoran tampil lengkap | | Not Tested |

---

## B. Ketidaksinkronan Flutter ↔ Backend (7 Endpoint 404 & Fitur Mati)

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **B1** | `POST /api/mobile/fcm-token` 404 & tidak ada mekanisme revoke token | `Api/FcmController` (`POST`/`DELETE /fcm-token`) + tabel `device_tokens` + revoke saat logout + transfer kepemilikan saat ganti akun | `TC-FCM-01`, `TC-FCM-02`, `TC-FCM-03`, `TC-FCM-04`, `TC-FCM-06..08` | API token/revoke/transfer 200 OK; push live ke HP memerlukan `google-services.json` + `FCM_PROJECT_ID`/`FCM_ACCESS_TOKEN` | | Not Tested *(Live push: Blocked tanpa credential Firebase)* |
| **B2** | `POST /warga/pembayaran/midtrans/snap-token` & `finish` 404; tanpa webhook | `MidtransService`, `MidtransPaymentController`, tabel `midtrans_transactions`, `POST /api/midtrans/webhook` dengan verifikasi SHA-512 | `TC-MID-01..12`, `TC-E2E-04` | Snap token server-side nominal, verifikasi SHA-512 valid (200) / palsu (403), anti-duplicate webhook, status pending/cancel/expire/deny/refund akurat | | Not Tested *(Live Snap: Blocked tanpa `MIDTRANS_SERVER_KEY` Sandbox)* |
| **B3** | 4 endpoint petugas (`tps`, `rute-warga`, `scan-qr`, `pengambilan-sampah`) 404 | Tabel `tps` & `pengambilan_sampahs`, `PengambilanService`, `Api/Petugas/PengambilanController`, modul Web Admin `TpsController` & `PengambilanController` | `TC-TPS-01..06`, `TC-PTG-RUTE-01..05`, `TC-PTG-QR-01..06`, `TC-PTG-AMB-01..05`, `TC-E2E-06` | Seluruh endpoint 200/201 untuk wilayah sah, 403 lintas wilayah/tipe penugasan, 409 duplikat harian | | Not Tested |
| **B4** | `/warga/dashboard` tidak kirim `status_pengambilan`, `info_tps`, `riwayat_pengambilan`, `warga_qr_code`, `email` | `WargaDashboardController` melengkapi seluruh kontrak API respons dashboard | `TC-WRG-HOME-04`, `TC-WRG-QR-01..05`, `TC-WRG-PROF-01` | Seluruh informasi QR opaque, TPS, jadwal, status & riwayat pengambilan, serta email tampil real | | Not Tested |
| **B5** | `profil['desa']` berupa Map di-`.toString()` pada `WargaQrDialog` | Diperbaiki pada `beranda_warga.dart` & `profile_page.dart` memakai `nama_desa` / `desa['desa']` | `TC-WRG-QR-01`, `TC-UIX-11` | Nama desa tampil sebagai teks bersih (`Dersalam`), bukan `{id: ..., desa: ...}` | | Not Tested |

---

## C. Keamanan & RBAC

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **C1** | Endpoint `/petugas/*` bisa diakses Warga (`role:user`) & celah IDOR `tagihan_id` | `RoleMiddleware` (`role:user`, `role:petugas`) + `WilayahAccessService::canAccessWajibRetribusi()` | `TC-SEC-04`, `TC-SEC-05`, `TC-SEC-07`, `TC-SEC-08`, `TC-PTG-BYR-05`, `TC-E2E-08` | Akses lintas role, lintas wilayah, & IDOR ditolak ketat `403 Forbidden` | | Not Tested |
| **C2** | `User::isAdmin()` & `AdminMiddleware` memblokir `super_admin`, `bendahara`, `pimpinan`, custom role; redirect `route('home')` crash 500 | `User::canAccessAdminPanel()`, `AdminMiddleware`, redirect ke `/admin/dashboard` | `TC-AUTH-01`, `TC-AUTH-08`, `TC-AUTH-09`, `TC-DASH-05` | Seluruh role admin & custom role berizin masuk `/admin/dashboard`; `user`/`petugas` ditolak | | Not Tested |
| **C3** | `PengajuanController`, `PembayaranController`, `PenggunaController`, `DashboardController` tanpa cek permission; `PetugasController` tidak cek `isPetugas()` | Cek permission pada seluruh controller & view, proteksi Super Admin, `abort_unless($petuga->isPetugas(), 404)` | `TC-AUTH-10`, `TC-PTG-03`, `TC-USR-05`, `TC-USR-07`, `TC-SEC-09` | Akses tanpa permission 403; edit non-petugas di controller petugas 404; akun Super Admin terlindungi 403 | | Not Tested |
| **C4** | Permission `setoran.view`, `setoran.update`, `tagihan.delete` belum di-seed | Ditambahkan ke `PermissionSeeder` & `RolePermissionSeeder` (prinsip *least privilege*) | `TC-TAG-08`, `TC-STR-01`, `TC-USR-02`, `TC-USR-03` | Bendahara bisa kelola setoran tetapi tidak bisa hapus tagihan; custom role berfungsi dinamis | | Not Tested |
| **C5** | Upload tanpa validasi, tanpa rate limit, Sanctum tanpa expiry, raw exception leak, `role_id` null | Validasi file MIME/5MB, rate limiter `AppServiceProvider`, `SANCTUM_TOKEN_EXPIRATION=1440`, safe renderer `bootstrap/app.php`, sinkron `role`/`role_id` | `TC-AUTH-05`, `TC-USR-01`, `TC-SEC-03`, `TC-SEC-14`, `TC-SEC-15`, `TC-SEC-16` | Rate limit 429 aktif, token expired 401, upload ilegal 422, error production aman, `role` & `role_id` sinkron | | Not Tested |

---

## D. Bug Fungsional Kritis — Web Admin & Backend

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **D1** | Form Wilayah kirim `name="nama"`, controller validasi `kecamatan` | Sinkronisasi `name="kecamatan"` di `admin/wilayah/create.blade.php` & `WilayahController` | `TC-WIL-01`, `TC-WIL-02`, `TC-WIL-05` | Tambah & edit Kecamatan berhasil tersimpan tanpa error field | | Not Tested |
| **D2** | Form Tarif crash SQL `satuan`/`periode` NOT NULL & mass assignment | Lengkapkan input `satuan`, `periode`, `is_aktif` di `Admin/TarifController` & views | `TC-TARIF-02`, `TC-TARIF-03`, `TC-TARIF-04` | CRUD Tarif dengan satuan, periode, dan toggle aktif berjalan normal | | Not Tested |
| **D3** | Migration `make_desa_id_nullable_in_penugasan_wilayahs_table` kosong | Migration korektif `2026_09_01_000002` menjadikan `desa_id` nullable secara nyata | `TC-PTG-04`, `TC-PTG-DASH-01` | Penugasan tingkat kecamatan (`desa_id = NULL`) tersimpan dan mencakup semua desa di kecamatan tersebut | | Not Tested |
| **D4** | Setoran ditolak mengunci pembayaran selamanya & filter `Carbon::today()` hilangkan transaksi offline kemarin | `setoran_details.active_pembayaran_id`, pelepasan `is_setor=false` saat tolak, hapus filter `today()` di `Api/Petugas/SetoranController` | `TC-STR-03`, `TC-STR-04`, `TC-STR-05`, `TC-PTG-STR-02`, `TC-PTG-STR-05`, `TC-OFF-11`, `TC-E2E-05` | Setoran ditolak melepas transaksi agar dapat diajukan ulang; transaksi kemarin tampil & bisa disetor | | Not Tested |
| **D5** | Mismatch format RW (`'1'` vs `'001'`) | Normalisasi RW 3 digit di migrasi, controller, dan `WilayahAccessService` | `TC-WR-02`, `TC-PTG-05`, `TC-WRG-AJU-05`, `TC-E2E-01` | Input `1` atau `01` selalu tersimpan sebagai `001` dan cocok saat filter wilayah | | Not Tested |
| **D6** | Generate tagihan abaikan `is_aktif`/`periode`, duplikasi manual, format nomor beda, nominal dummy tanpa tarif | `Tarif::resolveActiveTarif()`, unique constraint `tagihans`, format seragam `INV-YYYYMM-XXXXXX`, skip/tolak WR tanpa tarif | `TC-TARIF-07`, `TC-TAG-01..05`, `TC-TAG-07` | Tarif aktif terpakai, bebas tagihan ganda, format seragam, kategori tanpa tarif tidak diberi nominal dummy | | Not Tested |
| **D7** | Tagihan `dibatalkan` bisa dibayar; hapus pembayaran tidak revert tagihan; race condition double payment | Guard `dibatalkan`, `lockForUpdate()`, `idempotency_key`, reversal beraudit `status_pembayaran='dibatalkan'` | `TC-TAG-06`, `TC-BYR-04`, `TC-BYR-05`, `TC-BYR-07`, `TC-SEC-10`, `TC-SEC-11`, `TC-SEC-17` | Tagihan dibatalkan/lunas ditolak, pembatalan pembayaran me-revert tagihan ke `belum_bayar`, concurrency aman | | Not Tested |
| **D8** | Route `show` crash 500, pagination hilang, JS error edit Blade, N+1 permission query, tabel `sessions` hilang | `except(['show'])`, `links()` pada index, `@json(...)` di Blade JS, cache permission di `Role`/`User`, migration `sessions` | `TC-WIL-07`, `TC-TARIF-05`, `TC-PTG-08`, `TC-UIX-12`, `TC-AUTH-07` | Tidak ada crash `show()` 500, pagination & JS Blade bersih, sesi database aktif | | Not Tested |
| **D9** | CRUD Desa terpisah belum ada di Master Wilayah + Grafik Pendapatan / Pembayaran Terbaru belum ada di Dashboard | CRUD Kecamatan & proteksi hapus child desa selesai; Desa dikelola via `DesaSeeder`; Dashboard menampilkan 4 kartu ringkasan | `TC-WIL-04`, `TC-DASH-04` | Dropdown Desa berfungsi normal; tidak ada klaim fitur UI yang belum dibangun | | Partially Implemented / Not Implemented |

---

## E. Bug & Peningkatan Aplikasi Mobile Flutter

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **E1** | Crash dropdown Kecamatan/Desa (`initialValue` vs `value`) & fallback master data dummy | Controlled `value` + `ValueKey` pada `pengajuan_screen.dart`; hapus fallback dummy, tambah error + retry | `TC-WRG-AJU-03`, `TC-WRG-AJU-04` | Mengganti Kecamatan setelah memilih Desa tidak crash; data master 100% dari API | | Not Tested |
| **E2** | Kebocoran SQLite offline antar akun, infinite retry 4xx, semua HTTP error masuk antrean offline | `DatabaseHelper` SQLite v2 isolasi `user_id`, UUID `idempotency_key`, exponential backoff, 5 status sinkronisasi, peringatan logout | `TC-OFF-01..16`, `TC-E2E-03`, `TC-E2E-09` | Zero leak antar petugas, error permanen (403/409/422) ditandai `requires_attention`, tidak hilang saat logout/kill | | Not Tested |
| **E3** | Hardcoded `127.0.0.1`, token plaintext di `SharedPreferences`, tanpa global 401/403, `AndroidManifest` kurang `<queries>` | `ApiClient` (`--dart-define` + global 401/403), `flutter_secure_storage`, `<queries>` & debug-only cleartext manifest | `TC-WRG-AUTH-04`, `TC-WRG-AUTH-06`, `TC-WRG-PROF-06`, `TC-OFF-04` | Konfigurasi URL dinamis, token aman, sesi kedaluwarsa otomatis redirect ke login, launcher WA/Maps/Email aman | | Not Tested |
| **E4** | Tombol Demo PKL, warga dummy QR, foto Unsplash, WA dummy, URL `/mobile/storage/`, QR via `api.qrserver.com` | Seluruh dummy/simulasi dihapus; `ApiClient.resolveStorageUrl()` & `QrImageView` lokal dipakai | `TC-WRG-HOME-01`, `TC-WRG-TAG-01`, `TC-WRG-QR-01`, `TC-WRG-PROF-06`, `TC-PTG-RUTE-03`, `TC-UIX-11` | Nol elemen dummy/simulasi, QR dirender lokal tanpa NIK, URL gambar valid | | Not Tested |
| **E5** | Tab reload terus-menerus, stack `LoginScreen` ganda, tombol `Daftar` tidak refresh | `IndexedStack` pada `WargaMainLayout` & `PetugasMainLayout`, `Navigator.pop()` di `RegisterScreen`, refresh otomatis di `BerandaWarga` | `TC-WRG-AUTH-01`, `TC-WRG-HOME-03`, `TC-WRG-AJU-08`, `TC-UIX-06` | Perpindahan tab halus tanpa reload ulang, stack back bersih, Beranda otomatis refresh pasca pengajuan | | Not Tested |

---

## F. Dead Code & Cleanup

| ID Audit | Temuan Awal | Implementasi Perbaikan | Test Case ID | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **F1** | Duplikat controller & view (`Api/Warga/PengajuanController`, `Api/TransaksiLapanganController`, `Web/DashboardController`, `welcome.blade.php`) | Diverifikasi tidak direferensikan lalu dihapus (`php artisan route:list` & `php artisan test` hijau) | `TC-UIX-12` + `php artisan test` | Seluruh route & halaman aktif berjalan bersih tanpa broken reference | | Not Tested |
| **F2** | Dump legacy `retribusikudus.sql` di repo | Dibiarkan sebagai arsip sejarah tanpa dipakai; source of truth skema berada di `database/migrations/` | — | Tidak memengaruhi sistem (`php artisan migrate:status` 34/34 Ran) | — | Not Applicable |
