# 18 — Release Readiness Checklist (Go / No-Go Sebelum Deployment Production)

Dokumen ini menetapkan **kriteria kelulusan wajib** sebelum aplikasi `dashboard-Retribusi-Kudus` dan `retribusikudusapp` di-deploy ke server dan perangkat produksi.

---

## 1. Kriteria Kelulusan Pengujian (Quality Gate)

- [ ] **0 Bug Critical** berstatus Open.
- [ ] **0 Bug High** berstatus Open.
- [ ] **100% Test Case Critical** pada seluruh modul berstatus **Passed**.
- [ ] **100% Test Case Security (`TC-SEC-01` s/d `TC-SEC-17`)** berstatus **Passed**.
- [ ] **100% Test Case Keuangan** (Tagihan, Pembayaran Tunai Online/Offline, Setoran & Rekonsiliasi, Midtrans) berstatus **Passed**.
- [ ] **9/9 Skenario End-to-End (`TC-E2E-01` s/d `TC-E2E-09`)** berstatus **Passed** (khusus `TC-E2E-07` live push FCM diverifikasi setelah credential Firebase produksi terpasang).
- [ ] Automated test terbaru lulus 100%:
  - [ ] Laravel: `php artisan test` lulus semua (0 failure) & `php artisan migrate:status` bersih.
  - [ ] Flutter: `flutter analyze` (0 issues) & `flutter test` lulus semua.
- [ ] Seluruh temuan pada [14_AUDIT_TRACEABILITY.md](./14_AUDIT_TRACEABILITY.md) terverifikasi tanpa regresi.
- [ ] Dokumen [16_UAT_CHECKLIST.md](./16_UAT_CHECKLIST.md) telah ditandatangani oleh seluruh pemangku kepentingan terkait.

---

## 2. Konfigurasi Production — Laravel (`dashboard-Retribusi-Kudus`)

- [ ] `APP_ENV=production` dan **`APP_DEBUG=false`** (wajib!).
- [ ] `APP_URL=https://<domain-resmi-kudus>` memakai sertifikat SSL/TLS valid.
- [ ] `APP_KEY` unik produksi sudah di-generate dan aman (tidak ada di Git).
- [ ] Database produksi menggunakan MySQL/MariaDB terpisah dari database testing, **tanpa** akun/data `qa_*` dari `ManualTestingSeeder`.
- [ ] Backup database penuh telah diambil **sebelum** menjalankan `php artisan migrate --force` (jangan pernah menjalankan `migrate:fresh` atau `db:wipe`!).
- [ ] Ekstensi PHP produksi lengkap (`pdo_mysql`, `gd`, `mbstring`, `openssl`, `fileinfo`, `curl`).
- [ ] `php artisan storage:link` aktif dan folder private storage (`storage/app/private_dokumen_pengajuan` / disk `local`) **tidak dapat diakses** langsung via web server (Nginx/Apache).
- [ ] Cron job server aktif untuk Laravel Scheduler (`* * * * * php /path/artisan schedule:run >> /dev/null 2>&1`) guna menjalankan `tagihan:generate-bulanan`.
- [ ] `SANCTUM_TOKEN_EXPIRATION` diatur sesuai kebijakan keamanan (misal `1440` menit).
- [ ] **Midtrans Production:**
  - [ ] `MIDTRANS_IS_PRODUCTION=true`
  - [ ] `MIDTRANS_SERVER_KEY` & `MIDTRANS_CLIENT_KEY` berisi kunci **Production** asli di `.env` (tidak pernah di-commit).
  - [ ] *Payment Notification URL* di Midtrans Dashboard diarahkan ke `https://<domain-resmi>/api/midtrans/webhook`.
- [ ] **Firebase Cloud Messaging (FCM):**
  - [ ] `FCM_PROJECT_ID` dan mekanisme token OAuth2 HTTP v1 (`FCM_ACCESS_TOKEN` / service account) terkonfigurasi aman di server.
- [ ] Cache produksi dioptimalkan: `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.

---

## 3. Konfigurasi Production — Flutter (`retribusikudusapp`)

- [ ] Build rilis memakai `--dart-define=APP_ENV=production` dan `--dart-define=API_BASE_URL=https://<domain-resmi>/api/mobile`.
- [ ] `--dart-define=SUPPORT_PHONE=<nomor-wa-resmi-dinas>` dan `--dart-define=SUPPORT_EMAIL=<email-resmi-dinas>` diisi dengan kontak resmi Dinas LH Kudus.
- [ ] `AndroidManifest.xml` release memastikan `usesCleartextTraffic="false"` (wajib HTTPS).
- [ ] File `google-services.json` (Android) / `GoogleService-Info.plist` (iOS) menggunakan project Firebase **Production**.
- [ ] Keystore signing rilis Android disimpan aman di luar repository Git.
- [ ] Build release APK/AAB berhasil (`flutter build appbundle --release --dart-define=...`) dan lolos smoke test instalasi pada perangkat Android fisik.

---

## 4. Kesiapan Operasional & Rollback Plan

- [ ] Akun Super Admin, Admin Dinas, Bendahara, dan Pimpinan produksi dibuat dengan password kuat (bukan `Password123!`).
- [ ] Prosedur rollback database dan rilis versi sebelumnya telah disiapkan & didokumentasikan.
- [ ] Monitoring log error (`storage/logs/laravel.log`) dan rotasi log harian (`LOG_CHANNEL=daily`) telah diaktifkan.
- [ ] Rencana jadwal peluncuran untuk fitur lanjutan (jika diminta: Grafik Pendapatan Dashboard & CRUD Desa terpisah) sudah disepakati bersama pimpinan.

---

## 5. Keputusan Akhir Rilis

- **Keputusan:** `[ ] GO (Siap Deploy)`  |  `[ ] NO-GO (Ditunda)`
- **Tanggal & Waktu:** `____ / ____ / 2026  __:__ WIB`
- **Penanggung Jawab Rilis:** `____________________`
- **Alasan / Catatan:** `________________________________________________________`
