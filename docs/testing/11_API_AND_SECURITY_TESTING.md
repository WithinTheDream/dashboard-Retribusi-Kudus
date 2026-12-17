# 11 — Pengujian API dan Keamanan (Postman & Security Testing)

Dokumen ini memandu pengujian API REST Laravel serta **17 skenario pengujian keamanan & negatif** pada environment lokal/testing yang terisolasi.

> [!CAUTION]
> Seluruh pengujian keamanan (termasuk rate limiting, concurrency, invalid token, dan percobaan IDOR/privilege escalation) **HANYA** boleh dijalankan pada environment `local` atau `testing` yang terisolasi — **JANGAN PERNAH** dijalankan pada server produksi.

---

## 1. Setup Postman Collection & Environment

1. Buka aplikasi **Postman**.
2. Klik **Import** lalu masukkan kedua file berikut dari root workspace:
   - Collection: [`postman/Retribusi-Kudus.postman_collection.json`](../../postman/Retribusi-Kudus.postman_collection.json)
   - Environment: [`postman/Local-Testing.postman_environment.json`](../../postman/Local-Testing.postman_environment.json)
3. Pilih environment **`Retribusi Kudus - Local Testing`** pada sudut kanan atas Postman.
4. Pastikan server Laravel aktif di `http://127.0.0.1:8000` dan `ManualTestingSeeder` sudah dijalankan.
5. Jalankan dulu request login pada folder **01 - Authentication** (`Login Warga A`, `Login Warga B`, `Login Petugas A`, `Login Petugas B`, `Login Petugas C`) — *Test Script* di Postman otomatis menyimpan `warga_token`, `warga_b_token`, `petugas_a_token`, `petugas_b_token`, dan `petugas_c_token` ke environment!

### Standar Header & Format Respons API
- **Base URL Mobile API:** `{{api_base}}` (`http://127.0.0.1:8000/api/mobile`)
- **Base URL Webhook:** `{{base_url}}/api/midtrans/webhook`
- **Request Headers Wajib:**
  - `Accept: application/json`
  - `Content-Type: application/json` *(atau `multipart/form-data` untuk upload KTP & foto bukti)*
  - `Authorization: Bearer {{token}}` *(untuk endpoint terautentikasi)*
- **Contoh Response Berhasil (`200` / `201`):**
  ```json
  {
    "success": true,
    "message": "Berhasil",
    "data": { "...": "..." }
  }
  ```
- **Contoh Response Gagal (`401` / `403` / `404` / `409` / `422` / `429`):**
  ```json
  {
    "success": false,
    "message": "Pesan ringkas yang aman untuk client",
    "errors": { "field": ["Pesan validasi"] }
  }
  ```

---

## 2. Daftar Test Case API & Security (`TC-SEC-01` – `TC-SEC-17`)

### TC-SEC-01 — Request Endpoint Terproteksi Tanpa Token (`401`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** Guest (tanpa header `Authorization`)
- **Platform:** API (Postman)
- **Precondition:** Server Laravel aktif.
- **Test Data:** `GET {{api_base}}/profile`, `GET {{api_base}}/warga/dashboard`, `GET {{api_base}}/petugas/tagihan`.
- **Lokasi Menu:** Postman → folder Security.

**Langkah pengujian:**
1. Kirim `GET {{api_base}}/profile` tanpa header `Authorization` (pastikan `Accept: application/json`).
2. Ulangi untuk `/warga/dashboard` dan `/petugas/tagihan`.

**Expected Result:**
- Seluruhnya mengembalikan **`401 Unauthorized`** dengan JSON `{ "message": "Unauthenticated." }` (bukan redirect HTML 302 atau error 500).

**Backend Verification:** Middleware `auth:sanctum` menolak request tanpa Bearer token.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-02 — Request dengan Token Tidak Valid / Dimodifikasi (`401`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** Attacker
- **Platform:** API (Postman)
- **Precondition:** Server Laravel aktif.
- **Test Data:** Header `Authorization: Bearer 999|tokenpalsutidakvalidxyz`.
- **Lokasi Menu:** Postman.

**Langkah pengujian:**
1. Kirim `GET {{api_base}}/profile` dengan Bearer token palsu.

**Expected Result:**
- Ditolak dengan **`401 Unauthorized`**.

**Backend Verification:** Sanctum memverifikasi hash SHA-256 token di tabel `personal_access_tokens`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-03 — Request dengan Token Sanctum Kedaluwarsa (`401`)
- **Prioritas:** High
- **Jenis pengujian:** Security
- **Role:** `qa_warga_a`
- **Platform:** API (Postman)
- **Precondition:** Login `qa_warga_a` untuk mendapat token, lalu simulasi kedaluwarsa dengan mengubah `expires_at` baris token tersebut di DB ke masa lalu (misal via tinker: `\Laravel\Sanctum\PersonalAccessToken::latest()->first()->update(['expires_at' => now()->subMinute()]);`), atau ubah `SANCTUM_TOKEN_EXPIRATION=1` di `.env` dan tunggu 65 detik.
- **Test Data:** Token yang sudah melewati `expires_at`.
- **Lokasi Menu:** Postman `GET {{api_base}}/profile`.

**Langkah pengujian:**
1. Pastikan `POST /api/mobile/login` mengembalikan `expires_at` (kebijakan expiry aktif, default 1440 menit — perbaikan audit C5).
2. Kedaluwarsakan token terbaru di DB lalu kirim `GET {{api_base}}/profile` dengan token tersebut.

**Expected Result:**
- Token kedaluwarsa ditolak dengan **`401 Unauthorized`**.

**Backend Verification:** `SELECT id, name, expires_at FROM personal_access_tokens ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Kembalikan `SANCTUM_TOKEN_EXPIRATION=1440` jika sempat diubah, lalu login ulang di Postman.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-04 — Cross-Role Access: Akun Warga Mengakses Endpoint Khusus Petugas (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security (Regression Audit C1)
- **Role:** `qa_warga_a` (`role: user`)
- **Platform:** API (Postman)
- **Precondition:** Variabel `{{warga_token}}` terisi.
- **Test Data:** Endpoint: `GET /petugas/tagihan`, `POST /petugas/pembayaran/tunai`, `GET /petugas/setoran/rekap`, `GET /petugas/tps`, `POST /petugas/scan-qr`.
- **Lokasi Menu:** Postman → folder Security.

**Langkah pengujian:**
1. Kirim request ke seluruh 5 endpoint `/petugas/*` di atas memakai `Authorization: Bearer {{warga_token}}`.

**Expected Result:**
- **Seluruh** endpoint `/petugas/*` menolak akun Warga dengan **`403 Forbidden`**.

**Backend Verification:** Middleware `role:petugas` aktif pada grup route `/api/mobile/petugas/*`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-05 — Cross-Role Access: Akun Petugas Mengakses Endpoint Khusus Warga (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_petugas_a` (`role: petugas`)
- **Platform:** API (Postman)
- **Precondition:** Variabel `{{petugas_a_token}}` terisi.
- **Test Data:** Endpoint `GET /warga/dashboard`, `GET /warga/pengajuan/status`, `POST /warga/pembayaran/midtrans/snap-token`.
- **Lokasi Menu:** Postman.

**Langkah pengujian:**
1. Kirim request ke seluruh endpoint `/warga/*` memakai `Authorization: Bearer {{petugas_a_token}}`.

**Expected Result:**
- Seluruh endpoint `/warga/*` menolak akun Petugas dengan **`403 Forbidden`**.

**Backend Verification:** Middleware `role:user` aktif pada grup route `/api/mobile/warga/*`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-06 — Penolakan Login Akun Web Admin pada Endpoint Mobile API (`403`)
- **Prioritas:** High
- **Jenis pengujian:** Security
- **Role:** `qa_superadmin`, `qa_bendahara`
- **Platform:** API (Postman)
- **Precondition:** Server Laravel aktif.
- **Test Data:** `POST {{api_base}}/login` body `{ "username": "qa_superadmin", "password": "Password123!" }`.
- **Lokasi Menu:** Postman.

**Langkah pengujian:**
1. Kirim `POST {{api_base}}/login` menggunakan kredensial `qa_superadmin` dan `qa_bendahara`.

**Expected Result:**
- Ditolak dengan **`403 Forbidden`** (*Akun admin tidak diizinkan login melalui aplikasi mobile*) dan tidak menerbitkan token Sanctum.

**Backend Verification:** `Api\AuthController@login` membatasi login mobile hanya untuk `user` dan `petugas`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-07 — IDOR: Warga B Mengakses Dokumen KTP & Tagihan Milik Warga A (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security (IDOR — Audit A3 & C1)
- **Role:** `qa_warga_b`
- **Platform:** API (Postman)
- **Precondition:** `{{warga_b_token}}`, `{{dokumen_id_warga_a}}`, dan `{{tagihan_id_bae}}` (milik Warga A) terisi.
- **Test Data:**
  1. `GET {{api_base}}/warga/pengajuan/dokumen/{{dokumen_id_warga_a}}`
  2. `POST {{api_base}}/warga/pembayaran/midtrans/snap-token` `{ "tagihan_id": {{tagihan_id_bae}} }`
- **Lokasi Menu:** Postman → folder Security.

**Langkah pengujian:**
1. Panggil kedua endpoint di atas menggunakan token `{{warga_b_token}}`.
2. Coba juga akses langsung file KTP tanpa token melalui browser `http://127.0.0.1:8000/storage/private_dokumen_pengajuan/qa_ktp_dummy.png`.

**Expected Result:**
- Request dokumen KTP Warga A oleh Warga B ditolak **`403 Forbidden`**.
- Request Snap Token tagihan Warga A oleh Warga B ditolak **`403 Forbidden`**.
- URL publik `/storage/private_dokumen_pengajuan/...` mengembalikan **`404 Not Found`**.

**Backend Verification:** Authorization berbasis kepemilikan `user_id` berlaku pada dokumen & tagihan.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-08 — Akses Lintas Wilayah & Lintas Tipe Penugasan Petugas (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security (IDOR Wilayah)
- **Role:** `qa_petugas_a` (Bae, `keduanya`), `qa_petugas_b` (Dawe, `penagihan`), `qa_petugas_c` (Bae, `pengambilan`)
- **Platform:** API (Postman)
- **Precondition:** Seluruh token petugas terisi.
- **Test Data:**
  1. `qa_petugas_a` → bayar `{{tagihan_id_dawe}}` & scan `{{qr_tps_dawe}}`.
  2. `qa_petugas_b` (`penagihan`) → scan `{{qr_tps_dawe}}` & catat pengambilan di Dawe.
  3. `qa_petugas_c` (`pengambilan`) → bayar `{{tagihan_id_bae}}`.
- **Lokasi Menu:** Postman → folder Security.

**Langkah pengujian:**
1. Eksekusi ketiga skenario lintas wilayah & lintas tanggung jawab di atas.

**Expected Result:**
- Seluruh 3 skenario ditolak **`403 Forbidden`** oleh `WilayahAccessService`. Tidak ada pembayaran maupun pengambilan sampah yang tercatat.

**Backend Verification:** HTTP `403` pada seluruh skenario.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-09 — Privilege Escalation: Modifikasi Akun Super Admin & Eskalasi Role (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_admindinas` / `qa_auditor`
- **Platform:** Web Admin / HTTP Request
- **Precondition:** Login sesi `qa_admindinas` di browser atau Postman cookie.
- **Test Data:** Target `qa_superadmin` pada `/admin/pengguna/{id}` dan `/admin/petugas/{id}/edit`.
- **Lokasi Menu:** Web Admin routes.

**Langkah pengujian:**
1. Coba akses `/admin/pengguna/{id_superadmin}/edit` memakai akun non-Super Admin → harus `403`.
2. Coba akses `/admin/petugas/{id_superadmin}/edit` memakai `qa_admindinas` → harus `404`.
3. Coba akses `/admin/roles` memakai `qa_auditor` → harus `403`.

**Expected Result:**
- Tidak ada satu pun celah privilege escalation untuk mengubah akun Super Admin maupun role sistem.

**Backend Verification:** Role `qa_superadmin` & `qa_auditor` pada tabel `users` tetap utuh.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-10 — Manipulasi Nominal Pembayaran dari Client Diabaikan Backend
- **Prioritas:** Critical
- **Jenis pengujian:** Security (Financial Tampering)
- **Role:** `qa_petugas_a` & `qa_warga_a`
- **Platform:** API (Postman)
- **Precondition:** Tagihan `belum_bayar` senilai Rp 15.000 tersedia.
- **Test Data:**
  - Tunai: `{ "tagihan_id": {{tagihan_id_bae}}, "nominal": 1, "nominal_bayar": 1, "idempotency_key": "sec-tamper-001" }`
  - Midtrans: `{ "tagihan_id": {{tagihan_id_bae_2}}, "gross_amount": 1, "nominal": 1 }`
- **Lokasi Menu:** Postman.

**Langkah pengujian:**
1. Kirim payload dengan field nominal dimanipulasi menjadi `1` (Rp 1) pada endpoint pembayaran tunai dan Snap Token Midtrans.
2. Periksa nominal yang tersimpan di database (`pembayarans.nominal_bayar` dan `midtrans_transactions.gross_amount`).

**Expected Result:**
- Backend mengabaikan angka dari client dan tetap menyimpan nominal asli **`15000`** dari `tagihans.nominal`.

**Backend Verification:** `SELECT nominal_bayar FROM pembayarans WHERE idempotency_key = 'sec-tamper-001';` → `15000`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-11 — Duplicate Request Pembayaran (Idempotency Key Sama vs Berbeda)
- **Prioritas:** Critical
- **Jenis pengujian:** Negative / Idempotency
- **Role:** `qa_petugas_a`
- **Platform:** API (Postman)
- **Precondition:** `TC-SEC-10` baru melunasi tagihan dengan `idempotency_key = "sec-tamper-001"`.
- **Test Data:** Kirim ulang dengan `sec-tamper-001` (sama) lalu dengan `sec-tamper-002` (baru).
- **Lokasi Menu:** Postman `POST {{api_base}}/petugas/pembayaran/tunai`.

**Langkah pengujian:**
1. Kirim ulang payload identik dengan `idempotency_key: "sec-tamper-001"`.
2. Kirim request baru untuk `tagihan_id` sama namun `idempotency_key: "sec-tamper-002"`.

**Expected Result:**
- Key sama → `200 OK` (`"idempotent": true`), tidak menambah baris DB.
- Key berbeda → `409 Conflict` (*Tagihan sudah lunas*), tidak menambah baris DB.

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = {{tagihan_id_bae}} AND status_pembayaran = 'valid';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-12 — Duplicate Webhook & Forged Signature Midtrans
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Idempotency
- **Role:** Attacker / Midtrans Retry
- **Platform:** API (Postman)
- **Precondition:** Terdapat `midtrans_transactions` order ID valid.
- **Test Data:** (1) `signature_key` palsu, (2) webhook valid `settlement` dikirim 2x.
- **Lokasi Menu:** Postman → folder Midtrans.

**Langkah pengujian:**
1. Kirim webhook dengan `signature_key: "invalid_hash"` → cek respons `403`.
2. Kirim webhook valid SHA-512 `settlement` dua kali berturut-turut → cek jumlah pembayaran tetap `1`.

**Expected Result:**
- Forged signature ditolak **`403 Forbidden`**; duplicate valid webhook diproses idempoten (`200 OK`, hanya 1 record pembayaran).

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE midtrans_order_id = '{{midtrans_order_id}}';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-13 — Invalid QR Code & SQL Injection Payload pada `/petugas/scan-qr`
- **Prioritas:** High
- **Jenis pengujian:** Security / Negative
- **Role:** `qa_petugas_a`
- **Platform:** API (Postman)
- **Precondition:** Token `{{petugas_a_token}}` aktif.
- **Test Data:** `{ "qr_code": "' OR 1=1 --" }`, `{ "qr_code": "INVALID-QR-999999" }`, `{ "qr_code": "" }`.
- **Lokasi Menu:** Postman `POST {{api_base}}/petugas/scan-qr`.

**Langkah pengujian:**
1. Kirim ketiga payload di atas satu per satu.

**Expected Result:**
- String kosong → `422 Unprocessable Entity`.
- Payload SQLi & QR palsu → `404 Not Found` (Eloquent parameterized query aman; tidak membocorkan data maupun error SQL 500).

**Backend Verification:** Respons JSON bersih tanpa stack trace.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-14 — Invalid File Upload (MIME Spoofing / Ekstensi PHP / Ukuran > 5MB)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_warga_b` & `qa_petugas_a`
- **Platform:** API (Postman)
- **Precondition:** Siapkan 1 file `shell.php` (isi `<?php echo 1; ?>`) dan 1 file dummy 6MB (`fsutil file createnew bigfile.jpg 6291456`).
- **Test Data:** Upload ke `POST /warga/pengajuan` (`dokumen[KTP]`) dan `POST /petugas/pengambilan-sampah` (`foto_bukti`).
- **Lokasi Menu:** Postman (body `form-data`).

**Langkah pengujian:**
1. Unggah `shell.php` ke `dokumen[KTP]` dan `foto_bukti`.
2. Unggah `bigfile.jpg` (6MB) ke `dokumen[KTP]`.

**Expected Result:**
- Seluruh upload ilegal ditolak dengan **`422 Unprocessable Entity`** dan tidak ada file berbahaya yang tersimpan pada `storage/`.

**Backend Verification:** Validasi `mimes:jpg,jpeg,png,pdf|max:5120` (KTP) dan `mimes:jpg,jpeg,png|max:5120` (foto bukti).

**Postcondition / Cleanup:** Hapus file sementara `shell.php` dan `bigfile.jpg` dari komputer lokal.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-15 — Rate Limiting pada Endpoint Autentikasi & Sensitif (`429`)
- **Prioritas:** High
- **Jenis pengujian:** Security
- **Role:** Guest / `qa_warga_a`
- **Platform:** API (Postman Runner)
- **Precondition:** Server Laravel aktif.
- **Test Data:**
  1. `POST {{api_base}}/register`: 6 kali dalam 1 menit (limit `5/min/IP`).
  2. `POST {{api_base}}/login`: 11 kali dalam 1 menit (limit `10/min/IP+id`).
  3. `POST {{api_base}}/change-password`: 6 kali dalam 1 menit (limit `5/min/user`).
- **Lokasi Menu:** Postman Collection Runner (iterations = 6 atau 11, delay = 0ms).

**Langkah pengujian:**
1. Jalankan 6 iterasi cepat ke `POST {{api_base}}/change-password` dengan password lama salah.
2. Amati kode status pada iterasi ke-6.

**Expected Result:**
- Mulai permintaan ke-6 (untuk limit 5/min) atau ke-11 (untuk limit 10/min), server merespons **`429 Too Many Requests`** dengan header `Retry-After`.

**Backend Verification:** Rate limiter terdaftar di `AppServiceProvider`.

**Postcondition / Cleanup:** Jalankan `php artisan cache:clear` di `dashboard-Retribusi-Kudus` agar limit lokal segera direset untuk tes berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-16 — Validasi Input & Sanitasi Error di Mode Production (`APP_DEBUG=false`)
- **Prioritas:** High
- **Jenis pengujian:** Security / Negative
- **Role:** `qa_warga_a` / `qa_petugas_a`
- **Platform:** API (Postman)
- **Precondition:** Uji dengan payload tidak lengkap/salah tipe pada `/register`, `/pengajuan`, `/pembayaran/tunai`; lalu uji sementara `APP_DEBUG=false` pada `.env` (dan `php artisan config:clear`) untuk memeriksa format error.
- **Test Data:** NIK `abc`, `desa_id` yang bukan milik `kecamatan_id` terpilih (misal `kecamatan_id = Bae`, `desa_id = Colo`), `tagihan_id = 999999`.
- **Lokasi Menu:** Postman.

**Langkah pengujian:**
1. Kirim pengajuan dengan `kecamatan_id` Bae tetapi `desa_id` milik Dawe (Colo) → amati validasi relasi wilayah (`422`).
2. Kirim request error saat `APP_DEBUG=false` → pastikan tidak ada file path, SQL query, atau stack trace PHP yang bocor di response JSON.

**Expected Result:**
- Input tidak valid mengembalikan `422` terstruktur; pada `APP_DEBUG=false` tidak pernah ada kebocoran raw exception (perbaikan audit C5).

**Backend Verification:** `bootstrap/app.php` exception renderer mengembalikan JSON aman.

**Postcondition / Cleanup:** Kembalikan `APP_DEBUG=true` untuk pengembangan lokal jika diperlukan, lalu `php artisan config:clear`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-SEC-17 — Concurrent Payment & Concurrent Setoran Submission (Race Condition)
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Concurrency
- **Role:** `qa_petugas_a`
- **Platform:** PowerShell / API (2–5 request paralel serentak)
- **Precondition:** Disarankan dijalankan pada **MySQL testing** (karena SQLite mengunci seluruh file DB saat write). Siapkan 1 tagihan `belum_bayar` (ID = `$tagihanId`) dan token `$token` milik `qa_petugas_a`.
- **Test Data:** 5 request paralel `POST /api/mobile/petugas/pembayaran/tunai` dengan `idempotency_key` berbeda pada `tagihan_id` sama, diikuti 5 request paralel `POST /api/mobile/petugas/setoran/submit`.
- **Lokasi Menu:** PowerShell script.

**Langkah pengujian:**
1. Jalankan 5 job PowerShell paralel untuk membayar `tagihan_id` yang sama serentak:
   ```powershell
   $token = "ISI_PETUGAS_A_TOKEN"
   $tagihanId = 4
   1..5 | ForEach-Object {
     Start-Job -ScriptBlock {
       param($t, $id, $n)
       $body = @{ tagihan_id = $id; idempotency_key = "race-pay-$n-$([guid]::NewGuid())" } | ConvertTo-Json
       try {
         $r = Invoke-WebRequest -Uri "http://127.0.0.1:8000/api/mobile/petugas/pembayaran/tunai" -Method Post -Headers @{ Authorization="Bearer $t"; Accept="application/json"; "Content-Type"="application/json" } -Body $body
         "$n => $($r.StatusCode)"
       } catch { "$n => $($_.Exception.Response.StatusCode.value__)" }
     } -ArgumentList $token, $tagihanId, $_
   } | Wait-Job | Receive-Job
   ```
2. Jalankan hal yang sama untuk `POST /api/mobile/petugas/setoran/submit` secara paralel (5 job serentak).
3. Periksa jumlah baris di `pembayarans` dan `setorans`.

**Expected Result:**
- **Pembayaran paralel:** Tepat **1 request** mengembalikan `201 Created`, sedangkan 4 lainnya ditolak `409 Conflict` berkat `DB::transaction` + `lockForUpdate()`. Total baris valid untuk tagihan tersebut tepat **1**.
- **Setoran paralel:** Tepat **1 setoran** tercipta (`201 Created`), sisanya ditolak `422` / `409` berkat `active_pembayaran_id` unique constraint. Tidak ada pembayaran masuk ke lebih dari 1 setoran aktif!

**Backend Verification:**
```sql
SELECT tagihan_id, COUNT(*) FROM pembayarans WHERE status_pembayaran = 'valid' GROUP BY tagihan_id HAVING COUNT(*) > 1;
SELECT active_pembayaran_id, COUNT(*) FROM setoran_details WHERE active_pembayaran_id IS NOT NULL GROUP BY active_pembayaran_id HAVING COUNT(*) > 1;
```
Kedua query harus mengembalikan **0 baris**.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
