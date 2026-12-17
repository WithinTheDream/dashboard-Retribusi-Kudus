# Testing Report — Retribusi Sampah Kabupaten Kudus

Laporan hasil pengujian aktual yang dijalankan pada lingkungan pengembangan terisolasi.

---

## 1. Ringkasan Eksekusi Pemeriksaan

| Repository | Perintah | Status | Hasil Aktual |
|---|---|---|---|
| `dashboard-Retribusi-Kudus` | `php artisan route:list --except-vendor` | **PASS** | 116 routes terdaftar tanpa error |
| `dashboard-Retribusi-Kudus` | `php artisan migrate --force` & `migrate:status` | **PASS** | 34/34 migration berhasil (`[1] Ran`) pada SQLite terisolasi |
| `dashboard-Retribusi-Kudus` | `php artisan test` (PHPUnit 12.5, SQLite `:memory:`) | **PASS** | **16/16 tests passed (150 assertions, 4.1s)** |
| `dashboard-Retribusi-Kudus` | `./vendor/bin/pint --dirty` | **PASS** | Seluruh file PHP yang dimodifikasi telah diformat sesuai standar Laravel Pint |
| `retribusikudusapp` | `flutter pub get` | **PASS** | Dependency terpasang (`flutter_secure_storage 9.2.4`, `uuid 4.6.0`) |
| `retribusikudusapp` | `dart format` (file dimodifikasi) | **PASS** | 8 file terformat bersih |
| `retribusikudusapp` | `flutter analyze` | **PASS** | **No issues found! (3.8s)** |
| `retribusikudusapp` | `flutter test` | **PASS** | **8/8 tests passed (All tests passed!)** |

---

## 2. Rincian Skenario yang Teruji Secara Otomatis

### A. Laravel Feature & Unit Tests (`16/16 PASSED`)
1. `Tests\Feature\SecurityAndRbacTest` (6 tests):
   - Registrasi warga: negative test tanpa `no_hp` (422) & positive test (201) + sinkronisasi `role_id`.
   - Login mobile menolak akun admin (403); cross-role negative tests (warga dilarang akses seluruh endpoint `/petugas/*` -> 403; petugas dilarang akses `/warga/*` -> 403).
   - Token Sanctum kedaluwarsa ditolak dengan `401`.
   - Ganti password: salah password lama (`422`), berhasil (`200`), pencabutan token lama, dan pencatatan `AuditLog`.
   - RBAC Web Admin: `super_admin`, `admin_dinas`, `bendahara`, `pimpinan`, dan custom role berizin `dashboard.view` dapat masuk `/admin/dashboard`; `user` & `petugas` ditolak (`403`); prinsip *least privilege* antar role; proteksi Super Admin (`403`); `PetugasController` menolak edit/hapus akun non-petugas (`404`).
   - Web login menolak akun mobile (`user`) dengan pesan error tanpa crash `route('home')` serta mendukung login via email.
2. `Tests\Feature\PengajuanAndMasterDataTest` (2 tests):
   - CRUD Master Wilayah (`kecamatan`), Tarif (`satuan`, `periode`, `is_aktif`), dan verifikasi route `show` tidak menghasilkan 500.
   - Pengajuan WR: negative test upload `.php` ditolak (`422`); upload KTP valid tersimpan di private disk `local`; normalisasi RT/RW 3 digit (`'001'`/`'002'`); anti-IDOR preview KTP (`403` untuk warga lain, `200` untuk pemilik & admin berizin); approval admin atomik membuat WR + `qr_code` opaque tanpa NIK + link TPS + `HistoriPengajuan`.
3. `Tests\Feature\BillingPaymentSetoranTest` (3 tests):
   - `tagihan:generate`: memilih tarif aktif sesuai periode (mengabaikan tarif lama nonaktif), melewati kategori tanpa tarif (tanpa nominal dummy), dan idempoten saat dijalankan berulang.
   - Pembayaran tunai & rekonsiliasi setoran: anti-IDOR petugas luar wilayah (`403`), guard tagihan `dibatalkan` (`422`), offline sync kemarin + `idempotency_key` (retry tidak menggandakan pembayaran), rekap setoran memuat transaksi hari sebelumnya, penolakan setoran wajib catatan, penolakan melepas `is_setor` sambil menyimpan histori `setoran_details`, pengajuan ulang setoran berhasil, dan mencegah verifikasi ulang setoran final.
   - Reversal pembayaran admin: mencatat `status_pembayaran='dibatalkan'`, mengembalikan status tagihan ke `belum_bayar`, dan mencatat `AuditLog`.
4. `Tests\Feature\MidtransTpsFcmTest` (3 tests):
   - Midtrans: anti-IDOR snap token (`403`), mock Snap API membuat `MidtransTransaction` dengan nominal server, webhook invalid signature ditolak (`403`), webhook `settlement` SHA-512 valid melunasi tagihan, duplicate webhook bersifat idempoten, dan webhook `refund` membalikkan status pembayaran & tagihan.
   - TPS, Rute, QR & Pengambilan: pemisahan tugas (`penagihan`-only ditolak `403` saat scan pengambilan), QR invalid (`404`), fetch TPS & rute warga, scan QR WR, upload bukti foto pengambilan, duplikasi hari sama ditolak (`409`), serta kelengkapan respons `GET /api/mobile/warga/dashboard`.
   - FCM: registrasi token, perpindahan kepemilikan token saat ganti akun di perangkat sama, pembaruan & penghormatan `notification_preferences`, serta pencabutan token saat logout.
5. `Tests\Feature\ExampleTest` & `Tests\Unit\ExampleTest` (2 tests): redirect root `/` ke `/login` & basic unit check.

### B. Flutter Unit & Widget Tests (`8/8 PASSED`)
1. `test/app_logic_test.dart`:
   - `ApiClient.resolveStorageUrl` menghasilkan URL `/storage/...` tanpa bug `/mobile/storage/...`.
   - `ApiClient.isNetworkException` membedakan error jaringan/timeout vs error parsing/server.
   - `DatabaseHelper.computeNextRetry` memverifikasi exponential backoff dengan batas maksimal 1 jam.
   - `RegisterScreen` menandai seluruh 5 field wajib termasuk `Nomor WhatsApp / HP`.
   - `PengajuanScreen` terverifikasi tidak lagi menampilkan field `NPWP` maupun `NIB`.
2. `test/widget_test.dart`:
   - Smoke test `SplashScreen` → `LoginScreen` dengan mock `SharedPreferences` & `FlutterSecureStorage`.
   - `AppFormatters.formatRupiah` dan `AppFormatters.formatTanggal`.

---

## 3. Keterbatasan Lingkungan Pengujian (Eksplisit)
- **Kredensial Eksternal Live Belum Tersedia:** Pengujian Midtrans Snap/Webhook menggunakan `Http::fake()` dan perhitungan SHA-512 resmi Midtrans (belum memukul server live Midtrans Sandbox karena `MIDTRANS_SERVER_KEY` kosong di `.env`). Demikian pula pengiriman live ke server Firebase Cloud Messaging menunggu `FCM_PROJECT_ID` dan `FCM_ACCESS_TOKEN` / `FCM_SERVER_KEY`.
- **Ekstensi PHP `ext-gd` di CLI Windows:** Ekstensi `gd` belum diaktifkan pada instalasi PHP 8.4 CLI lokal sehingga test upload gambar menggunakan payload byte PNG 1x1 asli (bukan `UploadedFile::fake()->image()`). Captcha gambar `/captcha-image` memerlukan `ext-gd` aktif pada server web produksi.
- **Device/Emulator Fisik Android:** Pengujian Flutter dijalankan via VM test (`flutter test`); pengujian UI kamera QR (`mobile_scanner`), Google Maps intent (`url_launcher`), dan SQLite native pada perangkat Android fisik/emulator disarankan dilakukan pada tahap UAT.
