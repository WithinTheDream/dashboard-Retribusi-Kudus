# 01 — Persiapan Environment Testing (Laravel & Flutter)

Panduan ini menjelaskan langkah demi langkah menyiapkan backend Laravel (`dashboard-Retribusi-Kudus`) dan aplikasi mobile Flutter (`retribusikudusapp`) pada mesin lokal untuk pengujian manual yang aman dan terisolasi.

---

## 1. Prasyarat Software & Versi

| Komponen | Versi Minimum / Disarankan | Keterangan |
|---|---|---|
| **PHP** | PHP `>= 8.2` (teruji di `8.4.4`) | Wajib aktifkan ekstensi: `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, **`gd`** (wajib untuk captcha login Web Admin `/captcha-image`) |
| **Composer** | `>= 2.6` (teruji di `2.8.6`) | Manajer dependency PHP |
| **Laravel** | `^13.0` (`13.26.1`) + Sanctum `^4.3` | Terpasang di `dashboard-Retribusi-Kudus` |
| **Database** | MySQL `8.0+` / MariaDB `10.6+` **atau** SQLite `3` | Disarankan membuat database khusus `retribusi_kudus_testing` atau file SQLite terpisah agar tidak mengganggu database utama |
| **Flutter SDK** | `>= 3.29` (teruji di `3.35.2`) | Dart SDK `>= 3.7.0 < 4.0.0` (teruji di `3.9.0`) |
| **Android Studio / SDK** | Android API 33–35 + Platform Tools (`adb`) | Untuk Android Emulator, perangkat fisik, dan Database Inspector |
| **Postman** | Versi terbaru | Untuk pengujian API & Security (`postman/`) |
| **ngrok / Cloudflare Tunnel** *(opsional)* | Versi terbaru | Hanya diperlukan jika ingin menguji webhook **live** Midtrans Sandbox dari internet ke localhost |

> [!WARNING]
> **Cek Ekstensi PHP `gd`!** Login Web Admin menggunakan captcha gambar GD pada route `GET /captcha-image`. Jika `extension=gd` tidak aktif di `php.ini`, gambar captcha akan gagal dimuat (HTTP 500).
> Periksa dengan:
> ```powershell
> php -m | Select-String -Pattern "gd|pdo_mysql|pdo_sqlite|fileinfo"
> ```
> Jika `gd` tidak muncul, buka file `php.ini` (cek lokasinya lewat `php --ini`), hapus tanda `;` di depan `;extension=gd`, simpan, lalu restart terminal.

---

## 2. Persiapan Backend Laravel (`dashboard-Retribusi-Kudus`)

Semua perintah pada bagian ini dijalankan di direktori:
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\dashboard-Retribusi-Kudus"
```

### 2.1 Instalasi Dependency PHP
```powershell
composer install
```

### 2.2 Konfigurasi File `.env` untuk Testing
Jika file `.env` belum ada, salin dari `.env.example`:
```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Buka `dashboard-Retribusi-Kudus\.env` dan sesuaikan nilainya. Pilih **Opsi A (SQLite Terisolasi — paling cepat & aman)** atau **Opsi B (MySQL Khusus Testing)**:

#### Opsi A — SQLite Terisolasi (Direkomendasikan untuk QA Lokal Cepat)
```env
APP_NAME="Retribusi Sampah Kudus"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
# Pastikan baris DB_DATABASE, DB_HOST, dll untuk MySQL dikomentari (#)
# Laravel otomatis menggunakan database/database.sqlite

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Masa berlaku token Sanctum (menit). Default 1440 = 24 jam.
# Untuk menguji token kedaluwarsa (TC-SEC-03), sementara bisa diubah ke 1 lalu dikembalikan ke 1440.
SANCTUM_TOKEN_EXPIRATION=1440

# Midtrans Sandbox (isi dengan kunci Sandbox asli untuk pengujian live di 08_MIDTRANS_TESTING.md)
MIDTRANS_SERVER_KEY=SB-Mid-server-ISI_KEY_SANDBOX_ANDA
MIDTRANS_CLIENT_KEY=SB-Mid-client-ISI_KEY_SANDBOX_ANDA
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true

# Firebase Cloud Messaging (isi untuk pengiriman push live di 09_FCM_TESTING.md)
FCM_PROJECT_ID=
FCM_ACCESS_TOKEN=
FCM_SERVER_KEY=
```
Pastikan file SQLite tersedia:
```powershell
if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
```

#### Opsi B — MySQL Khusus Testing (Direkomendasikan untuk Simulasi Produksi & Concurrency)
Buat database baru di MySQL (jangan gunakan database utama!):
```sql
CREATE DATABASE retribusi_kudus_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Lalu atur `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=retribusi_kudus_testing
DB_USERNAME=root
DB_PASSWORD=
```

> [!CAUTION]
> Pastikan `APP_ENV=local` (bukan `production`). `ManualTestingSeeder` memiliki pengaman keras yang akan menolak berjalan apabila `APP_ENV` bukan `local` atau `testing`.

### 2.3 Menjalankan Migration & Seeder Testing
```powershell
php artisan migrate
php artisan db:seed --class=ManualTestingSeeder
```
Verifikasi status migration:
```powershell
php artisan migrate:status
```
Pastikan seluruh **34 migration** berstatus `Ran`.

### 2.4 Konfigurasi Storage
Buat symbolic link untuk file publik (banner & foto bukti pengambilan sampah):
```powershell
php artisan storage:link
```
Pastikan folder penyimpanan dokumen KTP privat (`storage/app/private/private_dokumen_pengajuan` atau `storage/app/private_dokumen_pengajuan` sesuai `config/filesystems.php` disk `local`) dapat ditulisi. `ManualTestingSeeder` secara otomatis membuat 1 berkas KTP fiktif pada disk `local` (`private_dokumen_pengajuan/qa_ktp_dummy.png`).

### 2.5 Menjalankan Server Laravel
Gunakan `--host=0.0.0.0` agar dapat diakses oleh perangkat Android fisik di jaringan Wi-Fi yang sama:
```powershell
php artisan serve --host=0.0.0.0 --port=8000
```
Biarkan terminal ini tetap terbuka selama pengujian.

### 2.6 Menjalankan Scheduler (Generate Tagihan Bulanan Otomatis)
Buka terminal baru pada direktori `dashboard-Retribusi-Kudus`:
- Untuk memicu langsung command generate tagihan bulan & tahun berjalan:
  ```powershell
  php artisan tagihan:generate-bulanan
  ```
- Atau untuk menguji periode tertentu (misal bulan `11` tahun `2026`):
  ```powershell
  php artisan tagihan:generate-bulanan --bulan=11 --tahun=2026
  ```
- Untuk menguji runner scheduler Laravel secara terus-menerus di local:
  ```powershell
  php artisan schedule:work
  ```

### 2.7 Menjalankan Queue Worker (Opsional)
Pada konfigurasi default `.env.example`, `QUEUE_CONNECTION=database`. Saat ini pengiriman notifikasi FCM dan transaksi utama dijalankan sinkron setelah commit database (`DB::afterCommit`), namun jika nanti ada job antrean tambahan, jalankan di terminal terpisah:
```powershell
php artisan queue:work --tries=3
```

### 2.8 Konfigurasi Midtrans Sandbox
1. Daftar/login di [Midtrans Sandbox Dashboard](https://dashboard.sandbox.midtrans.com/).
2. Pilih environment **Sandbox** → menu **Settings → Access Keys**.
3. Salin **Server Key** (`SB-Mid-server-...`) dan **Client Key** (`SB-Mid-client-...`) ke `.env` (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION=false`).
4. Jalankan `php artisan config:clear`.
5. Untuk menerima webhook live dari Midtrans ke komputer lokal:
   - Jalankan tunnel, misal: `ngrok http 8000`
   - Salin URL HTTPS ngrok (misal `https://abc123.ngrok-free.app`)
   - Di Midtrans Dashboard → **Settings → Configuration → Payment Notification URL**, isi:
     `https://abc123.ngrok-free.app/api/midtrans/webhook`
6. *(Alternatif tanpa ngrok)* Anda tetap dapat menguji logika verifikasi signature SHA-512 dan pelunasan webhook secara lokal menggunakan Postman (lihat [08_MIDTRANS_TESTING.md](./08_MIDTRANS_TESTING.md)).

### 2.9 Konfigurasi Firebase Cloud Messaging (FCM)
1. Buka [Firebase Console](https://console.firebase.google.com/) dan buat proyek testing.
2. Untuk Laravel backend (HTTP v1 — direkomendasikan):
   - Isi `FCM_PROJECT_ID=<id-project-firebase>` dan `FCM_ACCESS_TOKEN=<oauth2-bearer-token>` pada `.env` (atau `FCM_SERVER_KEY` jika memakai legacy key).
   - Jalankan `php artisan config:clear`.
3. Untuk Flutter Android:
   - Tambahkan Android app dengan package name `com.example.retribusikudusapp` (periksa `applicationId` pada `retribusikudusapp/android/app/build.gradle.kts`).
   - Unduh `google-services.json` dan letakkan di `retribusikudusapp/android/app/google-services.json`.
   - *(Catatan)* Tanpa `google-services.json` dan `FCM_PROJECT_ID`/`FCM_ACCESS_TOKEN`, pengiriman push real ke HP tidak dapat berjalan, tetapi seluruh endpoint API token & preferensi notifikasi tetap dapat diuji (lihat [09_FCM_TESTING.md](./09_FCM_TESTING.md)).

### 2.10 Verifikasi Awal Backend & API
Buka terminal baru dan jalankan perintah berikut untuk memastikan server aktif:
```powershell
Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/mobile/master/kecamatan" -Headers @{ Accept = "application/json" }
```
**Hasil diharapkan:** Respons JSON berisi daftar kecamatan (Bae, Dawe, Kota, dll.) dengan HTTP 200.

Buka browser dan kunjungi `http://127.0.0.1:8000/login`:
**Hasil diharapkan:** Halaman login Web Admin tampil beserta gambar captcha yang terbaca jelas.

---

## 3. Persiapan Aplikasi Mobile Flutter (`retribusikudusapp`)

Semua perintah pada bagian ini dijalankan di direktori:
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\retribusikudusapp"
```

### 3.1 Instalasi Dependency & Cek Environment
```powershell
flutter doctor
flutter pub get
```
Pastikan tidak ada error pada toolchain Flutter dan Android SDK.

### 3.2 Konfigurasi Base URL API (`--dart-define`)
Aplikasi Flutter **tidak lagi menyimpan URL hardcoded**. Konfigurasi berada di `lib/core/api_client.dart` dan membaca parameter `--dart-define`:

| Parameter `--dart-define` | Default Nilai | Fungsi |
|---|---|---|
| `APP_ENV` | `development` | Pilihan: `development`, `emulator`, `production`. Jika `production`, URL default menjadi `https://retribusi.kuduskab.go.id/api/mobile`. |
| `API_BASE_URL` | Android: `http://10.0.2.2:8000/api/mobile`<br>Desktop/Web: `http://127.0.0.1:8000/api/mobile` | Override eksplisit URL API backend |
| `SUPPORT_PHONE` | *(kosong — tombol WA nonaktif bila kosong)* | Nomor WhatsApp Help Center (contoh: `6281100000000`) |
| `SUPPORT_EMAIL` | `retribusi@kuduskab.go.id` | Email bantuan pada halaman Help Center |

> [!NOTE]
> `AndroidManifest.xml` hanya mengizinkan lalu lintas HTTP cleartext pada mode **debug** (`android/app/src/debug/AndroidManifest.xml`), sedangkan build **release** mewajibkan HTTPS (`usesCleartextTraffic="false"`).

### 3.3 Menjalankan di Android Emulator
1. Jalankan Android Virtual Device (AVD) dari Android Studio.
2. Cek perangkat terbaca:
   ```powershell
   flutter devices
   ```
3. Jalankan aplikasi (Android Emulator otomatis memetakan `10.0.2.2` ke `127.0.0.1` komputer host):
   ```powershell
   flutter run --dart-define=APP_ENV=emulator --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/mobile --dart-define=SUPPORT_PHONE=6281100000000
   ```

### 3.4 Menjalankan di Perangkat Android Fisik (HP Asli)
Anda memiliki **2 metode jaringan** yang sama-sama praktis:

#### Metode 1 — Via Kabel USB (`adb reverse`) — Paling Stabil & Tanpa Masalah Firewall!
1. Aktifkan **USB Debugging** pada HP Android dan hubungkan lewat kabel USB.
2. Teruskan port `8000` dari HP ke komputer:
   ```powershell
   adb reverse tcp:8000 tcp:8000
   ```
3. Jalankan Flutter dengan `127.0.0.1`:
   ```powershell
   flutter run --dart-define=APP_ENV=development --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/mobile --dart-define=SUPPORT_PHONE=6281100000000
   ```

#### Metode 2 — Via Wi-Fi Lokal (LAN)
1. Pastikan komputer dan HP terhubung ke **jaringan Wi-Fi yang sama**.
2. Cek IPv4 lokal komputer di PowerShell:
   ```powershell
   ipconfig
   ```
   Catat alamat IPv4 Wi-Fi, misal `192.168.1.25`.
3. Pastikan Windows Firewall mengizinkan koneksi masuk ke TCP port `8000` (profil Private Network).
4. Pastikan server Laravel dijalankan dengan `--host=0.0.0.0 --port=8000`.
5. Uji dari browser Chrome di HP: buka `http://192.168.1.25:8000/api/mobile/master/kecamatan`. Harus tampil JSON kecamatan.
6. Jalankan Flutter:
   ```powershell
   flutter run --dart-define=APP_ENV=development --dart-define=API_BASE_URL=http://192.168.1.25:8000/api/mobile --dart-define=SUPPORT_PHONE=6281100000000
   ```

### 3.5 Debugging Jika Flutter Tidak Dapat Mengakses API
1. Periksa log konsol `flutter run`: apakah muncul `SocketException`, `TimeoutException`, atau `HandshakeException`.
2. Jika memakai HP fisik tanpa `adb reverse`:
   - Pastikan Laravel berjalan di `0.0.0.0:8000`, **bukan** `127.0.0.1:8000`.
   - Matikan sementara isolasi klien (AP Isolation) di router Wi-Fi atau gunakan hotspot HP.
   - Uji endpoint langsung dari browser HP.
3. Jika error `Cleartext HTTP traffic not permitted`: pastikan Anda menjalankan build `debug` (`flutter run`), bukan `--release` dengan URL `http://`.
4. Lihat panduan lengkap pemecahan masalah pada **[13_TROUBLESHOOTING.md](./13_TROUBLESHOOTING.md)**.
