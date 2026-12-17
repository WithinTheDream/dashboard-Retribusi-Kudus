# Implementation Plan & Progress Checklist — Retribusi Sampah Kabupaten Kudus

Dokumen pelacak progres implementasi perbaikan serta pengembangan fitur end-to-end pada kedua repository:
- `dashboard-Retribusi-Kudus` (Laravel Backend & Web Admin Dashboard)
- `retribusikudusapp` (Flutter Mobile Application)

---

## Status Akhir: SEMUA PHASE SELESAI & TERVERIFIKASI

### Persiapan Lingkungan
- [x] Pemeriksaan git status dan lingkungan CLI (`php 8.4.4`, `composer 2.8.6`, `flutter 3.35.2`, `dart 3.9.0`)
- [x] Instalasi dependency Laravel (`composer install`) & Flutter (`flutter pub get`)
- [x] Pembuatan `IMPLEMENTATION_PLAN.md`

### Phase 1 — Security, Authentication & RBAC
- [x] Mobile API role middleware (`RoleMiddleware` untuk `warga` & `petugas`)
- [x] Resource ownership & wilayah penugasan authorization pada endpoint warga & petugas (anti-IDOR)
- [x] Rate limiting (`throttle`) pada endpoint autentikasi & sensitif (API & Web)
- [x] Kebijakan masa berlaku token Sanctum (`SANCTUM_TOKEN_EXPIRATION`) & pencabutan token
- [x] Penyembunyian raw exception di production (API error handler standar di `bootstrap/app.php`)
- [x] Perbaikan `User::isAdmin()`, `AdminMiddleware`, redirect login web (hapus referensi route `home`, tambah route `/`)
- [x] Sinkronisasi `users.role` & `users.role_id` pada registrasi, pengguna admin, seeder, dan migrasi
- [x] Penambahan permission lengkap di `PermissionSeeder` & `RolePermissionSeeder` (prinsip *least privilege*)
- [x] Penambahan pengecekan permission di seluruh controller & view admin
- [x] Proteksi Super Admin di `PenggunaController` & `RoleController` serta validasi `isPetugas()` di `PetugasController`
- [x] Optimasi `User::hasPermission()` / `Role::hasPermission()` (in-memory caching menghilangkan N+1)

### Phase 2 — Database & Critical Functional Bugs
- [x] Migration korektif: `penugasan_wilayahs.desa_id` nullable + `tipe_penugasan` (`penagihan`, `pengambilan`, `keduanya`)
- [x] Migration `sessions` & `password_reset_tokens` (guard `Schema::hasTable`)
- [x] Migration standarisasi koordinat (`latitude`, `longitude`) + migrasi data aman + penghapusan `lat`/`lokasi_long`
- [x] Migration normalisasi RW 3 digit (`001`), index, unique constraint, dan kolom `qr_code` unik WR
- [x] Perbaikan form & controller Wilayah, Tarif (`satuan`, `periode`, `is_aktif`), route `except(['show'])`
- [x] Perbaikan pagination, nomor urut halaman, flash `session('error')`, JS error dropdown Kecamatan/Desa
- [x] Upload KTP ke private disk (`local`) dengan validasi MIME/ekstensi/ukuran + endpoint preview terotorisasi
- [x] Pencatatan `HistoriPengajuan` & transaksi atomik persetujuan pengajuan + pembuatan WR

### Phase 3 — Billing, Payment & Cash Reconciliation
- [x] Perbaikan `GenerateTagihanBulanan` & `Admin\TagihanController` (tarif aktif & periode, anti-duplikasi, format `INV-YYYYMM-XXXXXX`)
- [x] Cegah pembayaran tagihan `dibatalkan`, cegah double payment (`DB::transaction` + `lockForUpdate()` + `idempotency_key`)
- [x] Mekanisme pembatalan/reversal pembayaran tercatat + audit log
- [x] Perbaikan `Setoran` ditolak (`active_pembayaran_id` + reset `is_setor=false` tanpa hapus histori) + hapus batas hari ini + filter tanggal

### Phase 4 — Implementasi Fitur Backend Baru
- [x] **A. Integrasi Midtrans Sandbox:** tabel `midtrans_transactions`, `MidtransService`, `snap-token`, `finish`, `webhook` SHA-512
- [x] **B. TPS, Rute Warga, QR Code & Pengambilan Sampah:** tabel `tps` & `pengambilan_sampahs`, 4 endpoint Petugas, kelengkapan `WargaDashboardController`, modul Admin TPS & Monitoring Pengambilan
- [x] **C. Firebase Cloud Messaging (FCM):** tabel `device_tokens` & `notification_preferences`, `POST/DELETE /fcm-token`, `GET/PUT /notification-preferences`, `FcmNotificationService`
- [x] **D. Ganti Kata Sandi:** `POST /api/mobile/change-password` dengan rate limit & pencabutan token

### Phase 5 — Flutter Mobile Application Improvements
- [x] `flutter_secure_storage` & `uuid` + `--dart-define` API URL (`ApiClient`)
- [x] Arsitektur ulang SQLite v2 (`DatabaseHelper`): isolasi `user_id`, UUID `idempotency_key`, 5 status sync, exponential backoff, peringatan logout saat pending
- [x] Global HTTP 401/403 handler & perbaikan `SplashScreen`, `RegisterScreen` (`no_hp` wajib, fix navigation stack)
- [x] Hapus NPWP & NIB dari `PengajuanScreen`, perbaiki crash dropdown Kecamatan/Desa, refresh dashboard setelah pengajuan
- [x] Integrasi penuh Midtrans (hapus Demo PKL), TPS/QR/Pengambilan (hapus dummy & Unsplash), `RekapSetoranPage`, `SettingsPage`, `HelpCenterPage`, `FcmService`, `IndexedStack`, `AndroidManifest.xml`

### Phase 6 — Code Quality, Audit Log & Cleanup
- [x] Hapus dead code & file duplikat (`Api/Warga/PengajuanController`, `Api/TransaksiLapanganController`, `Web/DashboardController`, `welcome.blade.php`)
- [x] Implementasi `AuditLog` model, `AuditLogService`, dan halaman Admin Audit Log
- [x] Perbaiki metrik `DashboardController` & `LaporanController` + Export CSV
- [x] Update `.env.example` dengan konfigurasi Midtrans, Sanctum, dan FCM

### Phase 7 — Testing, Verifikasi & Deliverables
- [x] Laravel Feature/Unit tests (`16/16 passed`, `150 assertions`) + `route:list` + `migrate:status` + Pint
- [x] Flutter tests (`8/8 passed`) + `flutter pub get` + `dart format` + `flutter analyze` (`0 issues`)
- [x] Dokumentasi final: `IMPLEMENTATION_PLAN.md`, `CHANGELOG.md`, `API_DOCUMENTATION.md`, `DATABASE_CHANGES.md`, `TESTING_REPORT.md`, `AUDIT_REVALIDATION.md`
