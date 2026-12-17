# Changelog — Retribusi Sampah Kabupaten Kudus

Ringkasan seluruh perubahan yang diimplementasikan secara langsung pada kedua repository (`dashboard-Retribusi-Kudus` dan `retribusikudusapp`).

---

## Backend & Web Admin Dashboard (`dashboard-Retribusi-Kudus`)

### Security, Authentication & RBAC (Phase 1)
- Menambahkan `App\Http\Middleware\RoleMiddleware` (alias `role`) untuk mengunci grup endpoint `/api/mobile/warga/*` (`role:user`) dan `/api/mobile/petugas/*` (`role:petugas`).
- Menambahkan `App\Services\WilayahAccessService` untuk otorisasi kepemilikan/cakupan wilayah petugas (penagihan vs pengambilan) dan normalisasi RW 3 digit (`001`).
- Menambahkan rate limiting terkonfigurasi di `AppServiceProvider` (`auth-login`, `auth-register`, `password-change`, `sensitive-api`).
- Mengaktifkan masa berlaku token Sanctum (`SANCTUM_TOKEN_EXPIRATION=1440` menit) di `config/sanctum.php` dan pencabutan token saat login/logout/ganti password.
- Menambahkan global safe JSON exception renderer di `bootstrap/app.php` (menyembunyikan raw error saat `APP_DEBUG=false`).
- Memperbaiki `User::isAdmin()` / `User::canAccessAdminPanel()` dan `AdminMiddleware` agar `super_admin`, `admin`, `admin_dinas`, `bendahara`, `pimpinan`, dan custom role dengan `dashboard.view` dapat masuk sesuai hak akses.
- Memperbaiki `AuthController@login` (dukungan login username/email, captcha CSPRNG `random_int`, menghapus redirect rusak ke `route('home')`, menambah route `/`).
- Menyelaraskan `users.role` & `users.role_id` pada `RegisterController`, `PenggunaController`, `UserSeeder`, serta migrasi backfill.
- Melengkapi `PermissionSeeder` & `RolePermissionSeeder` berdasarkan prinsip *least privilege* (`setoran.*`, `tagihan.delete`, `pengajuan.delete`, `pembayaran.cancel`, `tps.*`, `pengambilan.*`, dan menghapus permission web admin dari `user` & `petugas`).
- Mengoptimalkan `Role::hasPermission()` dan `User::hasPermission()` dengan caching in-memory per-request (menghilangkan N+1 query di sidebar & tabel admin).
- Menambahkan proteksi Super Admin di `PenggunaController` & `RoleController`, serta validasi `isPetugas()` di `PetugasController`.

### Database & Critical Functional Bugs (Phase 2)
- Menambahkan 7 migration baru non-destruktif (`2026_09_01_000001` s/d `2026_09_01_000007`) untuk: `sessions`/`password_reset_tokens`, nullable `penugasan_wilayahs.desa_id` + `tipe_penugasan`, standarisasi koordinat `latitude`/`longitude` + migrasi data aman + `qr_code` unik WR, constraint anti-duplikasi tagihan/pembayaran/setoran, tabel `midtrans_transactions`, tabel `tps` & `pengambilan_sampahs`, serta tabel `device_tokens` & `notification_preferences`.
- Memperbaiki form Tambah Wilayah (`name="kecamatan"`), CRUD Tarif lengkap (`satuan`, `periode`, `is_aktif`), menghapus route `show` tidak terdefinisi pada `wilayah`, `jenis-retribusi`, `tarif`.
- Memperbaiki pagination & flash error di `jenis-retribusi/index.blade.php`, penomoran halaman pada tabel admin, dan JS error dropdown Kecamatan/Desa via `@json(...)`.
- Mengamankan upload KTP ke private disk `local` (`private_dokumen_pengajuan/`) dengan validasi MIME/ukuran, menyediakan endpoint preview terautentikasi (`GET /admin/pengajuan/dokumen/{dokumen}` dan `GET /api/mobile/warga/pengajuan/dokumen/{dokumen}`), menampilkan preview KTP & riwayat `HistoriPengajuan` pada halaman review admin, serta membuat WR secara atomik.

### Billing, Payment & Cash Reconciliation (Phase 3)
- Memperbaiki `GenerateTagihanBulanan` dan `Admin\TagihanController`: menggunakan `Tarif::resolveActiveTarif()` sesuai `is_aktif=true` & `periode`, format standar `INV-YYYYMM-XXXXXX`, anti-duplikasi, dan melewati kategori tanpa tarif aktif tanpa nominal dummy Rp 0.
- Memperbaiki `Api\Petugas\PembayaranController` & `Admin\PembayaranController`: `DB::transaction` + `lockForUpdate()`, `idempotency_key`, anti-IDOR wilayah, larangan bayar tagihan `dibatalkan`, anti-bentrok tunai vs Midtrans, serta mekanisme pembatalan/reversal tercatat (`status_pembayaran = 'dibatalkan'`) pengganti hapus permanen.
- Memperbaiki `Api\Petugas\SetoranController` & `Admin\SetoranController`: menghapus batas hanya hari ini, menambah filter tanggal, mencatat transaksi hari sebelumnya, melepaskan `is_setor` & `active_pembayaran_id` saat setoran ditolak sambil mempertahankan histori `setoran_details`, dan mencegah verifikasi ulang setoran final.

### Fitur Backend Baru & Web Admin (Phase 4 & 6)
- **Midtrans Sandbox:** `MidtransService`, `MidtransPaymentController` (`snap-token`, `finish`, `webhook` dengan verifikasi SHA-512 & status check server-side).
- **TPS, Rute Warga, QR Code & Pengambilan Sampah:** `PengambilanService`, `Api\Petugas\PengambilanController` (`tps`, `rute-warga`, `scan-qr`, `pengambilan-sampah`), kelengkapan respons `WargaDashboardController`, serta modul Web Admin (`Admin\TpsController`, `Admin\PengambilanController`).
- **FCM & Preferensi Notifikasi:** `FcmNotificationService`, `Api\FcmController` (`POST/DELETE /fcm-token`, `GET/PUT /notification-preferences`).
- **Ganti Kata Sandi:** `POST /api/mobile/change-password` dengan validasi sandi lama, rate limit, dan pencabutan token lama.
- **Audit Log & Laporan:** `AuditLogService`, `Admin\AuditLogController`, perbaikan metrik `DashboardController` & `LaporanController` + fitur export CSV (`laporan.export`).
- **Cleanup:** Menghapus dead code (`Api/Warga/PengajuanController.php`, `Api/TransaksiLapanganController.php`, `Web/DashboardController.php`, `resources/views/welcome.blade.php`).

---

## Aplikasi Mobile Flutter (`retribusikudusapp`)

### Security, Storage & Config (Phase 5)
- Menambahkan `flutter_secure_storage` dan `uuid` pada `pubspec.yaml` serta menyesuaikan constraint `sdk: '>=3.7.0 <4.0.0'`.
- Menghapus hardcoded URL di `ApiClient`; mendukung `--dart-define=API_BASE_URL`, `--dart-define=APP_ENV`, `--dart-define=SUPPORT_PHONE`, dan `--dart-define=SUPPORT_EMAIL`, serta `originBaseUrl` & `resolveStorageUrl()`.
- Menambahkan global HTTP `401` (auto-logout + redirect `LoginScreen`) & `403` handler pada `ApiClient`.
- Memigrasikan seluruh layar dari `prefs.getString('token')` ke `AuthService.getToken()` (`flutter_secure_storage`) & `ApiClient`.
- Menambahkan `<queries>` (`https`, `http`, `mailto`, `tel`) di `AndroidManifest.xml` dan membatasi `usesCleartextTraffic="true"` khusus build debug (`android/app/src/debug/AndroidManifest.xml`).

### Offline Mode & Synchronization
- Merancang ulang `DatabaseHelper` ke SQLite schema v2 dengan isolasi `user_id`, `idempotency_key` (UUID v4), `original_timestamp` vs `synced_at`, status (`pending`, `syncing`, `synced`, `failed`, `requires_attention`), dan *exponential backoff*.
- Membedakan error jaringan/timeout (antre offline) vs error HTTP 4xx/5xx server di `DetailTagihanPetugasPage` dan `syncAllPending`.
- Menambahkan peringatan logout di `ProfilePage` jika petugas masih memiliki transaksi offline belum tersinkronisasi, tanpa menghapus antrean akun lain.

### Form Alignment, Features & UI Fixes
- **Registrasi:** Menjadikan `no_hp` wajib (`isRequired: true`, minimal 10 digit) dan memperbaiki navigation stack dengan `Navigator.pop()`.
- **Pengajuan WR:** Menghapus field, controller, dan payload `NPWP` & `NIB`; memperbaiki crash dropdown Kecamatan/Desa; menghapus fallback master data dummy; mengirim `latitude`/`longitude`; me-refresh dashboard setelah submit.
- **Midtrans:** Menghapus tombol `'Simulasi Bayar Berhasil (Demo PKL)'` dan flag `simulate`; hanya menandai lunas jika server mengonfirmasi `paid: true`; memperbaiki `PopScope`.
- **TPS / Scan QR / Pengambilan:** Menghapus `_demoWargaList` (`awdaw`, `vvvvv`, `Bluu`, dll.), foto sampel Unsplash, dan `api.qrserver.com` (diganti render lokal `QrImageView`); memperbaiki upload foto agar aman di Web & Mobile.
- **Rekap Setoran:** Menampilkan filter rentang tanggal, indikator transaksi hari sebelumnya, rincian pembayaran, riwayat setoran, dan dialog konfirmasi submit.
- **Settings & Help Center:** Mengintegrasikan Ubah Kata Sandi ke `POST /change-password` dan toggle notifikasi ke `GET/PUT /notification-preferences`; menghapus nomor WhatsApp dummy `+62 812-3456-7890`.
- **State Preservation:** Menggunakan `IndexedStack` di `WargaMainLayout` dan `PetugasMainLayout`.
