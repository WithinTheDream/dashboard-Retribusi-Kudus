# 07 — Pengujian Mode Offline & Sinkronisasi SQLite (`retribusi_offline.db`)

Dokumen ini adalah panduan praktis dan sangat terperinci untuk menguji mekanisme pembayaran tunai offline serta sinkronisasi pada aplikasi Flutter Petugas (`lib/core/database_helper.dart`, `lib/core/sync_service.dart`, `lib/screens/petugas/detail_tagihan_petugas_page.dart`).

---

## 1. Struktur Database SQLite Lokal

- **Nama File DB:** `retribusi_offline.db` (**Versi 2**)
- **Tabel:** `pembayaran_pending`
- **Kolom Penting:**
  - `id` — Primary Key auto increment lokal
  - `user_id` — ID Petugas pemilik transaksi (**isolasi ketat antar akun**)
  - `tagihan_id` — ID tagihan pada backend Laravel
  - `idempotency_key` — UUID v4 unik pencegah transaksi ganda
  - `nama_warga`, `nominal` — Info ringkas untuk tampilan offline
  - `original_timestamp` — Timestamp asli saat uang diterima di lapangan (ISO-8601)
  - `synced_at` — Timestamp ketika berhasil disinkronkan ke server
  - `status` — Salah satu dari 5 status resmi: `pending`, `syncing`, `synced`, `failed`, `requires_attention`
  - `retry_count`, `next_retry_at`, `last_error` — Kontrol *exponential backoff* dan pesan error terakhir

---

## 2. Cara Memeriksa Isi SQLite Selama Pengujian

### Metode A — Android Studio Database Inspector (Paling Mudah & Real-Time)
1. Jalankan aplikasi Flutter dalam mode debug (`flutter run`) di Emulator atau HP fisik yang terhubung USB.
2. Buka **Android Studio** → menu **View → Tool Windows → App Inspection**.
3. Pilih perangkat dan proses `com.example.retribusikudusapp`.
4. Klik tab **Database Inspector** → perluas `retribusi_offline.db` → klik tabel `pembayaran_pending`.
5. Centang **Live updates** untuk melihat perubahan `status`, `retry_count`, `synced_at`, dan `user_id` secara langsung saat pengujian berlangsung!

### Metode B — Command Line via `adb` (Tanpa Membuka Android Studio)
Jalankan di PowerShell saat perangkat/emulator debug aktif:
```powershell
adb shell "run-as com.example.retribusikudusapp sqlite3 databases/retribusi_offline.db 'SELECT id, user_id, tagihan_id, idempotency_key, status, retry_count, original_timestamp, synced_at, last_error FROM pembayaran_pending;'"
```
*(Jika `sqlite3` tidak tersedia di image emulator, salin file DB ke komputer lalu buka dengan DB Browser for SQLite:)*
```powershell
adb exec-out run-as com.example.retribusikudusapp cat databases/retribusi_offline.db > retribusi_offline_inspect.db
```

---

## 3. Tutorial Utama & Seluruh Skenario Offline Sync

### TC-OFF-01 — Alur Lengkap Pembayaran Tunai Offline (14 Langkah End-to-End)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + SQLite + Laravel Backend + Web Admin
- **Precondition:** Server Laravel aktif, `INV-202610-000101` (`WR-QA-BAE-0001`, Rp 15.000) berstatus `belum_bayar`.
- **Test Data:** Akun `qa_petugas_a`, Tagihan `INV-202610-000101`.
- **Lokasi Menu:** Dashboard Petugas → Detail Tagihan → Rekap / Sync.

**Langkah pengujian:**
1. Pastikan perangkat Android **terhubung ke internet** dan server Laravel aktif.
2. Login sebagai `qa_petugas_a` (`Password123!`).
3. Muat daftar tagihan wilayah Bae hingga `INV-202610-000101` tampil, lalu buka detailnya.
4. **Matikan koneksi internet** perangkat (aktifkan *Airplane Mode* / matikan Wi-Fi & Data Seluler).
5. Tekan tombol **Bayar Tunai** dan konfirmasi pembayaran Rp 15.000.
6. Periksa pesan UI yang menyatakan pembayaran disimpan ke antrean **Offline / Pending** (bukan pesan seolah sudah terkirim ke server).
7. Buka **Android Studio Database Inspector** (atau `adb`) pada `pembayaran_pending`: periksa 1 baris baru dengan `user_id = ID qa_petugas_a`, `status = 'pending'`, `idempotency_key = UUID`, `original_timestamp` terisi, `synced_at = NULL`.
8. Periksa indikator badge / daftar transaksi pending di UI Petugas menampilkan 1 transaksi pending.
9. **Tutup aplikasi sepenuhnya** (*Force Stop / Swipe away* dari Recent Apps).
10. **Buka kembali aplikasi** dalam kondisi **masih offline**.
11. Periksa bahwa transaksi pending `INV-202610-000101` **masih tersedia** di SQLite dan indikator pending tetap tampil (data tidak hilang).
12. **Aktifkan kembali koneksi internet** perangkat.
13. Tunggu mekanisme sinkronisasi otomatis (atau tekan tombol **Sinkronkan Sekarang** pada halaman/panel Sync).
14. Periksa perubahan status pada UI, SQLite (`status = 'synced'`, `synced_at` terisi), database Laravel (`pembayarans`), dan Web Admin (`/admin/pembayaran`).

**Expected Result:**
- Transaksi tersimpan aman di SQLite saat offline dan bertahan setelah aplikasi ditutup paksa.
- Saat online kembali, sinkronisasi berjalan sukses, `tagihans.status` berubah menjadi `lunas`, `pembayarans.status_sync = true`, `pembayarans.waktu_bayar` menyimpan **`original_timestamp`** (waktu asli di lapangan), sedangkan `pembayarans.synced_at` menyimpan waktu sinkronisasi!
- Hanya tercatat **tepat 1 baris** di tabel `pembayarans` (tidak terduplikasi).

**Backend Verification:**
- Endpoint: `POST /api/mobile/petugas/pembayaran/tunai` → `201 Created`.
- SQL read-only:
  ```sql
  SELECT nomor_pembayaran, idempotency_key, waktu_bayar, status_sync, synced_at, is_setor
  FROM pembayarans
  WHERE tagihan_id = (SELECT id FROM tagihans WHERE nomor_tagihan = 'INV-202610-000101');
  ```

**Postcondition / Cleanup:** Siapkan tagihan `belum_bayar` baru (atau restore baseline) untuk menguji skenario offline berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-02 — Internet Terputus di Tengah Proses Submit Pembayaran
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Terdapat 1 tagihan `belum_bayar` (misal generate baru bulan `11/2026`).
- **Test Data:** Tagihan `belum_bayar`.
- **Lokasi Menu:** `DetailTagihanPetugasPage`.

**Langkah pengujian:**
1. Buka detail tagihan saat online.
2. Putuskan koneksi Wi-Fi/hotspot tepat sebelum atau sesaat setelah menekan **Konfirmasi Bayar** (atau aktifkan simulasi packet drop/offline).
3. Amati penanganan error jaringan dan cek isi tabel `pembayaran_pending`.

**Expected Result:**
- Aplikasi mengenali kegagalan koneksi (*network error / SocketException*) dan otomatis memasukkan transaksi ke antrean SQLite dengan status `pending` beserta `idempotency_key` yang sama.
- Ketika internet kembali, sinkronisasi berhasil tanpa duplikasi (meskipun request pertama sempat sampai server, backend mengembalikan `200 { "idempotent": true }`).

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = {id};` → `1`.

**Postcondition / Cleanup:** Nyalakan kembali internet.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-03 — Server Laravel Mati (`Connection Refused`) Saat Submit Pembayaran
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** HP tetap terhubung ke Wi-Fi, tetapi terminal `php artisan serve` dihentikan (`Ctrl+C`).
- **Test Data:** 1 tagihan `belum_bayar` yang sudah terbuka di UI.
- **Lokasi Menu:** `DetailTagihanPetugasPage`.

**Langkah pengujian:**
1. Hentikan server Laravel (`Ctrl+C`).
2. Lakukan pembayaran tunai di Flutter Petugas.
3. Periksa pesan UI dan tabel `pembayaran_pending`.
4. Nyalakan kembali `php artisan serve --host=0.0.0.0 --port=8000` dan jalankan sinkronisasi.

**Expected Result:**
- Transaksi diamankan ke SQLite (`status = 'pending'`) karena `SocketException` / connection refused, dan berhasil tersinkronkan setelah server hidup kembali.

**Backend Verification:** Setelah server hidup dan sync selesai, transaksi tercatat di `pembayarans`.

**Postcondition / Cleanup:** Pastikan server Laravel tetap menyala.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-04 — Penanganan HTTP 401 (Token Kedaluwarsa/Dicabut) Saat Submit & Sync
- **Prioritas:** Critical
- **Jenis pengujian:** Negative / Security
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Petugas A memiliki 1 transaksi `pending` di SQLite (atau hendak submit online). Cabut token Sanctum `qa_petugas_a` di server via tinker (`User::where('username','qa_petugas_a')->first()->tokens()->delete()`).
- **Test Data:** Transaksi pending milik `qa_petugas_a`.
- **Lokasi Menu:** Panel Sync / `DetailTagihanPetugasPage`.

**Langkah pengujian:**
1. Cabut token `qa_petugas_a` di backend.
2. Coba lakukan submit online → pastikan **TIDAK** dimasukkan ke antrean offline secara membabi-buta, melainkan memicu penanganan sesi berakhir (`401`).
3. Untuk transaksi yang sudah telanjur `pending` di SQLite: coba sync saat token dicabut → periksa status di SQLite tetap aman (tidak terhapus!) dan pengguna diarahkan login ulang.
4. Login ulang sebagai `qa_petugas_a` lalu jalankan sync kembali.

**Expected Result:**
- HTTP 401 dibedakan dari network error (perbaikan audit E2).
- Transaksi pending milik Petugas A **tidak dihapus** saat sesi kedaluwarsa dan dapat disinkronkan setelah Petugas A login ulang.

**Backend Verification:** `POST /api/mobile/petugas/pembayaran/tunai` → `401` sebelum login ulang, `201` setelah login ulang.

**Postcondition / Cleanup:** Login ulang `qa_petugas_a`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-05 — Penanganan HTTP 403 (Akses Ditolak) Tidak Masuk Antrean Retry Tanpa Batas
- **Prioritas:** High
- **Jenis pengujian:** Negative / Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + Web Admin
- **Precondition:** Petugas A membuat 1 transaksi offline untuk warga Kec. Bae, lalu sebelum sync, Admin memindahkan/menghapus penugasan Kec. Bae milik Petugas A di Web Admin (lihat juga `TC-OFF-16`).
- **Test Data:** Transaksi offline yang kini di luar wilayah.
- **Lokasi Menu:** Web Admin `/admin/petugas` + Flutter Petugas Sync.

**Langkah pengujian:**
1. Jalankan sinkronisasi pada Flutter Petugas saat server mengembalikan `403 Forbidden`.
2. Periksa tabel SQLite `pembayaran_pending`.

**Expected Result:**
- Error `403` dikenali sebagai **error permanen** (bukan network error).
- Status baris berubah menjadi **`requires_attention`** (atau `failed`) dengan `last_error` jelas, **tidak** di-retry terus-menerus tanpa batas (perbaikan audit E2).

**Backend Verification:** `POST /api/mobile/petugas/pembayaran/tunai` → `403 Forbidden`.

**Postcondition / Cleanup:** Kembalikan penugasan Kec. Bae milik `qa_petugas_a` di Web Admin.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-06 — Penanganan HTTP 422 (Validation Error — Misal Tagihan Dibatalkan)
- **Prioritas:** High
- **Jenis pengujian:** Negative / Edge Case
- **Role:** `qa_petugas_a` + `qa_admindinas`
- **Platform:** Flutter Petugas + Web Admin
- **Precondition:** Petugas A memuat 1 tagihan `belum_bayar`, matikan internet, lalu bayar offline. Sebelum online kembali, Admin mengubah status tagihan tersebut menjadi **`dibatalkan`** di Web Admin (`/admin/tagihan/{id}/edit`).
- **Test Data:** Tagihan yang dibatalkan sebelum sinkronisasi.
- **Lokasi Menu:** Web Admin `/admin/tagihan` + Flutter Sync.

**Langkah pengujian:**
1. Lakukan pembayaran offline pada tagihan uji.
2. Di Web Admin, ubah status tagihan tersebut menjadi `dibatalkan`.
3. Aktifkan internet pada HP Petugas dan jalankan sinkronisasi.
4. Periksa status pada UI dan SQLite `pembayaran_pending`.

**Expected Result:**
- Server menolak dengan `422 Unprocessable Entity` (tagihan dibatalkan).
- Aplikasi menandai transaksi sebagai **`requires_attention`** dengan pesan `last_error` informatif, **tidak** melunasi tagihan dan **tidak** melakukan infinite retry.

**Backend Verification:** `POST /api/mobile/petugas/pembayaran/tunai` → `422`. `tagihans.status` tetap `dibatalkan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-07 — Penanganan HTTP 500 (Server Error) vs Network Error
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Simulasi server error 500 (misal memutus sementara koneksi MySQL pada environment testing atau memakai mock proxy return 500).
- **Test Data:** 1 transaksi pembayaran.
- **Lokasi Menu:** `DetailTagihanPetugasPage` / Sync.

**Langkah pengujian:**
1. Lakukan submit/sync saat backend merespons HTTP `500`.
2. Periksa tampilan UI dan kolom `status`, `retry_count`, `next_retry_at`, `last_error` di SQLite.

**Expected Result:**
- Pengguna mendapat pesan gangguan server yang ramah (tanpa raw stack trace).
- Pada antrean sync, error `5xx` bersifat *retryable* dengan penambahan `retry_count` dan jadwal `next_retry_at` (*exponential backoff*), lalu beralih ke `failed` jika melewati batas percobaan maksimal.

**Backend Verification:** Log `storage/logs/laravel.log` mencatat error tanpa mengekspos detail ke response saat `APP_DEBUG=false`.

**Postcondition / Cleanup:** Hidupkan kembali layanan DB/backend.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-08 — Penanganan Request Timeout
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Simulasikan koneksi sangat lambat / blackhole (misal ganti `API_BASE_URL` ke IP non-routable lokal seperti `http://10.255.255.1:8000/api/mobile` atau throttle jaringan emulator ke GPRS sangat lambat).
- **Test Data:** 1 tagihan `belum_bayar`.
- **Lokasi Menu:** `DetailTagihanPetugasPage`.

**Langkah pengujian:**
1. Lakukan pembayaran tunai dan tunggu hingga batas timeout (`ApiClient` timeout).
2. Amati pesan UI dan isi SQLite `pembayaran_pending`.

**Expected Result:**
- Aplikasi tidak hang selamanya; setelah timeout, transaksi diamankan ke SQLite (`status = 'pending'`) agar dapat disinkronkan saat koneksi stabil.

**Backend Verification:** Tidak ada crash aplikasi.

**Postcondition / Cleanup:** Kembalikan konfigurasi jaringan normal.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-09 — Retry Sinkronisasi & Exponential Backoff
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + SQLite
- **Precondition:** Ada 1 transaksi `pending` di SQLite saat server Laravel dimatikan.
- **Test Data:** Baris `pembayaran_pending` di SQLite.
- **Lokasi Menu:** Database Inspector + panel Sync Flutter.

**Langkah pengujian:**
1. Dengan server Laravel mati (HP tetap online Wi-Fi), jalankan sync percobaan #1 → cek `retry_count = 1` dan nilai `next_retry_at`.
2. Jalankan lagi setelah jeda backoff → cek `retry_count = 2` dan interval `next_retry_at` membesar (*exponential backoff*).
3. Nyalakan server Laravel lalu tekan tombol **Coba Sinkronkan Ulang (Manual Retry)**.

**Expected Result:**
- `retry_count` bertambah terukur dan interval `next_retry_at` meningkat eksponensial.
- Setelah server hidup, retry berhasil mengubah status menjadi `synced` dan mengisi `synced_at`.

**Backend Verification:** Database Inspector menunjukkan `status = 'synced'` dan `synced_at != NULL`.

**Postcondition / Cleanup:** Pastikan server tetap aktif.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-10 — Sinkronisasi Berulang (Idempotency Key Verification)
- **Prioritas:** Critical
- **Jenis pengujian:** Edge Case / Financial Integrity
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + API / Postman
- **Precondition:** Ambil `idempotency_key` dari transaksi yang baru sukses sinkron di `TC-OFF-01`.
- **Test Data:** Payload identik `{ "tagihan_id": ..., "idempotency_key": "<uuid-sama>", "tanggal_bayar": "<original_timestamp>" }`.
- **Lokasi Menu:** Postman / klik tombol Sync berkali-kali cepat di Flutter.

**Langkah pengujian:**
1. Kirim ulang payload yang sama persis ke `POST /api/mobile/petugas/pembayaran/tunai` sebanyak 3 kali berturut-turut.
2. Periksa tabel `pembayarans` di database Laravel.

**Expected Result:**
- Seluruh pengiriman ulang mengembalikan `200 OK` dengan `"idempotent": true` dan tetap hanya ada **1 baris** pembayaran di database.

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE idempotency_key = '<uuid>';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-11 — Transaksi Offline dari Hari Sebelumnya Tersinkronisasi & Dapat Disetorkan
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (Regression Bug D4)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + Laravel Backend
- **Precondition:** Kirim pembayaran offline dengan `original_timestamp` bertanggal kemarin (atau verifikasi `BYR-QA-KEMARIN-0003` pada baseline).
- **Test Data:** `tanggal_bayar` = kemarin (ISO-8601), `synced_at` = hari ini.
- **Lokasi Menu:** `RekapSetoranPage` Flutter Petugas.

**Langkah pengujian:**
1. Setelah transaksi offline dengan tanggal kemarin tersinkronkan hari ini, buka tab **Rekap Setoran** di Flutter Petugas.
2. Periksa daftar rincian transaksi yang belum disetorkan dan indikator `transaksi_hari_sebelumnya`.
3. Klik **Ajukan Setoran**.

**Expected Result:**
- Transaksi kemarin tampil utuh di rekap setoran dan **berhasil** diajukan setoran hari ini, sambil tetap mempertahankan `waktu_bayar` asli (kemarin) dan `synced_at` (hari ini).

**Backend Verification:** `SELECT waktu_bayar, synced_at, is_setor FROM pembayarans WHERE status_sync = 1 ORDER BY id DESC LIMIT 3;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-12 — Peringatan Logout Saat Masih Ada Transaksi Pending Offline
- **Prioritas:** Critical
- **Jenis pengujian:** Negative / Data Safety
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Petugas A memiliki minimal 1 transaksi `pending` di SQLite (mode offline).
- **Test Data:** 1 baris `status = 'pending'` untuk `qa_petugas_a`.
- **Lokasi Menu:** Tab Profil Petugas → tombol **Keluar / Logout**.

**Langkah pengujian:**
1. Saat masih ada transaksi pending offline, tekan tombol **Keluar / Logout**.
2. Amati dialog peringatan yang muncul.
3. Pilih **Batal** → pastikan tetap login dan transaksi aman.
4. Ulangi tekan **Keluar**, lalu pilih **Tetap Keluar** (bila opsi konfirmasi tersedia) dan cek tabel SQLite `pembayaran_pending`.

**Expected Result:**
- Aplikasi menampilkan peringatan jelas bahwa masih ada transaksi offline yang belum tersinkronisasi (perbaikan audit E2).
- Bahkan jika petugas memaksa logout, baris transaksi pending milik Petugas A **TIDAK dihapus** dari SQLite sehingga tetap bisa dipulihkan saat Petugas A login kembali!

**Backend Verification:** Database Inspector: baris milik `user_id = Petugas A` masih utuh di `pembayaran_pending`.

**Postcondition / Cleanup:** Lanjutkan langsung ke `TC-OFF-13` (Petugas B login di perangkat sama)!
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-13 — Isolasi Data Offline Antar Akun (Petugas B Login di Perangkat Petugas A)
- **Prioritas:** Critical
- **Jenis pengujian:** Security (Cross-Account Data Isolation — Bug E2)
- **Role:** `qa_petugas_a` → `qa_petugas_b` → `qa_petugas_a`
- **Platform:** Flutter Petugas + SQLite
- **Precondition:** `TC-OFF-12` selesai: ada 1 transaksi `pending` milik `qa_petugas_a` tersimpan di SQLite, dan `qa_petugas_a` sudah logout.
- **Test Data:** Login `qa_petugas_b` (`Password123!`) saat perangkat **online**.
- **Lokasi Menu:** Login → Dashboard Petugas & Panel Sync → Logout → Login `qa_petugas_a`.

**Langkah pengujian:**
1. Aktifkan internet.
2. Login sebagai **`qa_petugas_b`** pada perangkat yang sama.
3. Periksa indikator/daftar transaksi pending di UI Petugas B dan coba picu sinkronisasi.
4. Periksa Database Inspector: pastikan baris milik `qa_petugas_a` **TIDAK** ikut terkirim atas nama `qa_petugas_b` (statusnya masih `pending` dan `user_id` masih ID Petugas A).
5. Logout `qa_petugas_b`, lalu login kembali sebagai **`qa_petugas_a`**.
6. Periksa apakah transaksi pending Petugas A muncul kembali dan kini berhasil tersinkronisasi atas nama **Petugas A**.

**Expected Result:**
- **Zero data leak:** Petugas B tidak dapat melihat maupun menyinkronkan transaksi milik Petugas A.
- Saat Petugas A login kembali, transaksi miliknya otomatis terdeteksi dan berhasil disinkronkan dengan `pembayarans.user_id = ID Petugas A`.

**Backend Verification:** `SELECT user_id, tagihan_id, status_sync FROM pembayarans ORDER BY id DESC LIMIT 1;` → `user_id` = ID `qa_petugas_a`.

**Postcondition / Cleanup:** Seluruh antrean pending sudah bersih/synced.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-14 — Pembayaran Offline Ketika Tagihan Sudah Dibayar Lewat Kanal Lain (Midtrans / Admin)
- **Prioritas:** Critical
- **Jenis pengujian:** Edge Case / Conflict Resolution
- **Role:** `qa_petugas_a` + `qa_bendahara` (Web Admin)
- **Platform:** Flutter Petugas + Web Admin
- **Precondition:** Petugas A memuat tagihan `belum_bayar` X, matikan internet, lalu bayar offline tagihan X. Sebelum Petugas A online, Bendahara melunasi tagihan X dari Web Admin (atau Warga melunasinya lewat Midtrans).
- **Test Data:** Tagihan X yang sudah lunas oleh pihak lain.
- **Lokasi Menu:** Web Admin `/admin/pembayaran/create` + Flutter Petugas Sync.

**Langkah pengujian:**
1. Petugas A mencatat pembayaran offline tagihan X.
2. Bendahara mencatat pembayaran tagihan X via Web Admin (`lunas`).
3. Petugas A menyalakan internet dan menjalankan sinkronisasi.
4. Periksa status transaksi di SQLite & UI Petugas, serta tabel `pembayarans` di backend.

**Expected Result:**
- Backend menolak dengan **`409 Conflict`** (*Tagihan sudah lunas*) — mencegah double payment!
- Aplikasi menandai transaksi lokal sebagai **`requires_attention`** dengan pesan konflik jelas agar petugas melakukan pengembalian/klarifikasi dengan warga (bukan retry tanpa batas).
- Tabel `pembayarans` tetap hanya memiliki **1** pembayaran valid untuk tagihan X.

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = {id_X} AND status_pembayaran = 'valid';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-15 — Verifikasi Pemisahan `original_timestamp` vs `synced_at`
- **Prioritas:** High
- **Jenis pengujian:** Positive / Audit
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + SQLite + Laravel DB
- **Precondition:** Lakukan pembayaran offline, tunggu minimal **2 menit**, baru aktifkan internet dan sinkronkan.
- **Test Data:** 1 tagihan `belum_bayar`.
- **Lokasi Menu:** Database Inspector & query DB Laravel.

**Langkah pengujian:**
1. Catat jam saat menekan konfirmasi bayar offline (misal `10:00:00`).
2. Tunggu 2–3 menit (`10:03:00`), nyalakan internet dan sinkronkan.
3. Bandingkan kolom `waktu_bayar` vs `synced_at` di tabel `pembayarans` Laravel.

**Expected Result:**
- `waktu_bayar` menyimpan waktu transaksi asli (`~10:00:00`), sedangkan `synced_at` menyimpan waktu sinkronisasi (`~10:03:00`), dan `status_sync = 1`.

**Backend Verification:** `SELECT waktu_bayar, synced_at, status_sync FROM pembayarans ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-OFF-16 — Perubahan Wilayah Penugasan Petugas Sebelum Sinkronisasi
- **Prioritas:** High
- **Jenis pengujian:** Security / Edge Case
- **Role:** `qa_petugas_a` + `qa_admindinas`
- **Platform:** Flutter Petugas + Web Admin
- **Precondition:** Petugas A membuat transaksi offline untuk warga Kec. Bae. Sebelum online, Admin menghapus penugasan Kec. Bae dari Petugas A (atau mengubah tipe penugasan menjadi `pengambilan` saja).
- **Test Data:** Penugasan `qa_petugas_a`.
- **Lokasi Menu:** Web Admin `/admin/petugas` + Flutter Petugas Sync.

**Langkah pengujian:**
1. Petugas A mencatat pembayaran offline warga Kec. Bae.
2. Admin mengubah penugasan Petugas A di Web Admin menjadi `pengambilan` saja (mencabut hak `penagihan`).
3. Petugas A online dan menjalankan sinkronisasi.

**Expected Result:**
- Backend tetap menjadi *source of truth*: menolak sinkronisasi dengan `403 Forbidden`.
- Aplikasi menandai transaksi menjadi **`requires_attention`** dengan keterangan izin wilayah/penugasan berubah.

**Backend Verification:** `POST /api/mobile/petugas/pembayaran/tunai` → `403 Forbidden`.

**Postcondition / Cleanup:** **Wajib** kembalikan penugasan Petugas A ke Kec. Bae (`desa_id=null`, tipe `keduanya`) di Web Admin!
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
