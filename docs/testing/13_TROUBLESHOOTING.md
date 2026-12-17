# 13 — Panduan Memeriksa Error & Troubleshooting

Dokumen ini menjadi panduan cepat untuk mendiagnosis dan menyelesaikan error saat pengujian manual berlangsung.

---

## 1. Cara Memeriksa Sumber Masalah per Komponen

### 1.1 Melihat Laravel Log
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\dashboard-Retribusi-Kudus"
Get-Content storage\logs\laravel.log -Tail 80
```
Untuk memantau log secara *real-time* saat menekan tombol di aplikasi:
```powershell
Get-Content storage\logs\laravel.log -Wait -Tail 30
```

### 1.2 Menggunakan `flutter run` & Flutter DevTools
- Jalankan `flutter run -v` untuk melihat log verbose, atau amati output terminal `flutter run` (setiap exception Dart, HTTP error, atau overflow widget langsung tercetak di sana).
- Tekan tombol **`d`** pada terminal `flutter run` (atau salin link `Flutter DevTools`) untuk membuka **Network Profiler**, **Widget Inspector**, dan **Logging** di browser.

### 1.3 Memeriksa Request & Response API
- **Postman Console:** `Ctrl + Alt + C` untuk melihat header mentah, URL aktual, body request, dan response lengkap.
- **Browser DevTools (Web Admin):** Tekan `F12` → tab **Network** (centang *Preserve log*) untuk melihat redirect `302`, status `403/422/500`, dan payload form.
- **Cek Daftar Route Laravel Aktual:**
  ```powershell
  php artisan route:list --path=api
  php artisan route:list --path=admin
  ```

### 1.4 Memeriksa Database MySQL atau SQLite Laravel
- **Via Artisan Tinker (berlaku untuk SQLite maupun MySQL):**
  ```powershell
  php artisan tinker --execute="dump(\App\Models\Tagihan::latest()->take(5)->get(['id','nomor_tagihan','status','nominal'])->toArray());"
  ```
- **Via MySQL CLI (jika pakai MySQL):**
  ```powershell
  mysql -u root retribusi_kudus_testing -e "SELECT id, nomor_pembayaran, status_pembayaran, is_setor FROM pembayarans ORDER BY id DESC LIMIT 10;"
  ```

### 1.5 Memeriksa SQLite Offline Flutter (`retribusi_offline.db`)
- **Android Studio:** *View → Tool Windows → App Inspection → Database Inspector → `retribusi_offline.db` → `pembayaran_pending`*.
- **Via `adb`:**
  ```powershell
  adb shell "run-as com.example.retribusikudusapp sqlite3 databases/retribusi_offline.db 'SELECT id, user_id, tagihan_id, status, retry_count, last_error FROM pembayaran_pending;'"
  ```

### 1.6 Memeriksa Status Migration, Scheduler & Queue Worker
```powershell
Set-Location "c:\Users\istimewa\Downloads\retribusi kudus\dashboard-Retribusi-Kudus"
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
```

### 1.7 Memeriksa Webhook Midtrans
1. Pastikan `MIDTRANS_SERVER_KEY` di `.env` cocok dengan Dashboard Sandbox Midtrans (jalankan `php artisan config:clear` setelah mengedit `.env`).
2. Periksa tabel `midtrans_transactions`:
   ```powershell
   php artisan tinker --execute="dump(\App\Models\MidtransTransaction::latest()->take(5)->get(['order_id','transaction_status','signature_verified','pembayaran_id'])->toArray());"
   ```
3. Jika memakai ngrok, buka inspector lokal ngrok di `http://127.0.0.1:4040` untuk melihat request webhook masuk, body JSON, dan status HTTP balasan Laravel!

### 1.8 Memeriksa FCM Token & Preferensi Notifikasi
```powershell
php artisan tinker --execute="dump(\App\Models\DeviceToken::all(['user_id','fcm_token','platform','is_active'])->toArray());"
php artisan tinker --execute="dump(\App\Models\NotificationPreference::all()->toArray());"
```

### 1.9 Memeriksa Role & Permission Akun
```powershell
php artisan tinker --execute="$u = \App\Models\User::where('username','qa_auditor')->with('roleRelation.permissions')->first(); dump(['role'=>$u->role, 'role_id'=>$u->role_id, 'can_admin'=>$u->canAccessAdminPanel(), 'perms'=>$u->roleRelation?->permissions->pluck('name')->toArray()]);"
```

### 1.10 Memeriksa Masalah Jaringan Lokal (HP Fisik ↔ Laravel)
1. Cek Laravel berjalan di `0.0.0.0:8000`, bukan `127.0.0.1:8000`.
2. Cek IP komputer (`ipconfig`) dan uji dari browser Chrome di HP: `http://<IP-KOMPUTER>:8000/api/mobile/master/kecamatan`.
3. Jika terblokir Windows Firewall, gunakan metode paling mudah via kabel USB: `adb reverse tcp:8000 tcp:8000` dan `--dart-define=API_BASE_URL=http://127.0.0.1:8000/api/mobile`.

---

## 2. Tabel Troubleshooting Error Umum

| Gejala | Kemungkinan Penyebab | Cara Memeriksa | Solusi |
|---|---|---|---|
| **Gambar Captcha Login Web Admin rusak / HTTP 500 pada `/captcha-image`** | Ekstensi PHP `gd` belum diaktifkan di `php.ini` | Jalankan `php -m \| Select-String gd` dan cek `storage/logs/laravel.log` (`Call to undefined function imagecreate()`) | Buka `php.ini` (`php --ini`), hapus `;` di depan `;extension=gd`, simpan, dan restart `php artisan serve` |
| **HTTP `401 Unauthorized` di Flutter/Postman** | Header `Authorization: Bearer` hilang, token salah, token sudah dicabut (logout / ganti password), atau `expires_at` lewat | Cek `personal_access_tokens` di DB & cek `SANCTUM_TOKEN_EXPIRATION` di `.env` | Login ulang untuk mendapatkan token baru; pastikan Flutter menyimpan & mengirim token dari `flutter_secure_storage` |
| **HTTP `403 Forbidden` pada API Mobile** | (1) Cross-role (Warga akses `/petugas/*` atau sebaliknya), (2) Petugas mengakses warga/TPS di luar wilayah atau tipe penugasan salah (`penagihan` vs `pengambilan`), (3) IDOR dokumen/tagihan warga lain, (4) Admin coba login via `/api/mobile/login`, (5) Signature webhook Midtrans tidak cocok | Periksa field `message` di JSON response, cek `users.role`, `penugasan_wilayahs.tipe_penugasan`, dan `MIDTRANS_SERVER_KEY` | Ini perilaku keamanan yang benar jika diuji negatif; jika terjadi pada skenario positif, perbaiki penugasan wilayah petugas di `/admin/petugas` atau sesuaikan `MIDTRANS_SERVER_KEY` |
| **HTTP `403 Forbidden` pada Web Admin** | Role user tidak memiliki permission modul terkait, atau non-Super Admin mencoba mengubah akun `super_admin` | Jalankan perintah tinker bagian 1.9 untuk cek daftar permission role | Berikan permission sesuai kebutuhan melalui `/admin/roles` (dengan akun `qa_superadmin`) |
| **HTTP `404 Not Found` pada API atau Asset** | (1) Salah `API_BASE_URL` (kurang `/api/mobile`), (2) QR Code tidak terdaftar, (3) `storage:link` belum dijalankan untuk gambar banner/foto bukti, (4) Akses `/admin/petugas/{id}` dengan ID user bukan petugas | Jalankan `php artisan route:list` dan cek apakah folder `public/storage` ada | Perbaiki `--dart-define=API_BASE_URL`, jalankan `php artisan storage:link`, dan pastikan QR/ID sesuai data di DB |
| **HTTP `409 Conflict` saat Pembayaran / Pengambilan** | (1) Tagihan sudah `lunas` (double payment), (2) Pengambilan sampah untuk WR/TPS tersebut hari ini sudah tercatat | Cek `tagihans.status` dan `pengambilan_sampahs` hari ini | Perilaku proteksi yang benar! Untuk menguji ulang, gunakan tagihan `belum_bayar` lain atau hapus/reset data testing ke snapshot baseline |
| **HTTP `422 Unprocessable Entity`** | Input wajib kosong (`no_hp`, `nik` ≠ 16 digit), `desa_id` bukan milik `kecamatan_id`, tagihan berstatus `dibatalkan`, file upload >5MB atau bukan JPG/PNG/PDF, password lama salah, atau tidak ada transaksi tunai untuk disetor | Baca objek `errors` pada response JSON | Lengkapi / perbaiki payload sesuai aturan validasi pada [API_DOCUMENTATION.md](../../API_DOCUMENTATION.md) |
| **HTTP `429 Too Many Requests`** | Melebihi batas rate limiter (`auth-login`: 10/min, `register`: 5/min, `change-password`: 5/min, `sensitive-api`: 30/min) | Cek header `Retry-After` pada response | Tunggu 60 detik atau jalankan `php artisan cache:clear` pada environment lokal |
| **HTTP `500 Internal Server Error`** | Database belum di-migrate, file SQLite tidak ada/terkunci, kredensial DB `.env` salah, atau `MIDTRANS_SERVER_KEY` kosong saat memanggil live Snap API | Baca 50 baris terakhir `storage/logs/laravel.log` | Jalankan `php artisan migrate`, pastikan file DB bisa ditulisi, cek `.env`, lalu `php artisan config:clear` |
| **Flutter gagal konek: `SocketException` / `Connection refused`** | Server Laravel mati, pakai `127.0.0.1` di Android Emulator (seharusnya `10.0.2.2`), atau Laravel tidak pakai `--host=0.0.0.0` saat diuji di HP fisik | Cek konsol `flutter run` dan uji URL di browser HP | Jalankan `php artisan serve --host=0.0.0.0 --port=8000` dan gunakan `10.0.2.2` (emulator) atau `adb reverse tcp:8000 tcp:8000` (HP fisik) |
| **Flutter error `Cleartext HTTP traffic not permitted`** | Menjalankan build `--release` dengan URL `http://` | Cek command build Flutter & `AndroidManifest.xml` | Gunakan mode debug (`flutter run`) untuk URL `http://` lokal, atau gunakan `https://` untuk build release |
| **Preview KTP 404 saat klik di Web Admin** | Berkas fisik dummy tidak ada di disk `local` (`storage/app/private/private_dokumen_pengajuan/` atau `storage/app/private_dokumen_pengajuan/`) | Cek `dokumen_pengajuans.file_path` dan keberadaan file pada `storage/app` | Jalankan ulang `php artisan db:seed --class=ManualTestingSeeder` untuk membuat ulang dummy PNG |
| **Transaksi Offline Stuck di `requires_attention`** | Server menolak secara permanen (`403` pindah wilayah, `409` sudah lunas oleh kanal lain, `422` tagihan dibatalkan) | Baca kolom `last_error` pada tabel `pembayaran_pending` di Database Inspector | Investigasi status tagihan di Web Admin (`/admin/tagihan`) bersama Bendahara/Admin sesuai penyebab di `last_error` |
| **Push Notification FCM tidak masuk ke HP** | `google-services.json` belum terpasang di Flutter, `FCM_PROJECT_ID`/`FCM_ACCESS_TOKEN` kosong di `.env`, atau toggle preferensi user bernilai `false` | Cek `.env`, `device_tokens`, `notification_preferences`, dan `storage/logs/laravel.log` | Pasang `google-services.json` + credential Firebase HTTP v1, nyalakan toggle di `SettingsPage`, dan jalankan `php artisan config:clear` |
