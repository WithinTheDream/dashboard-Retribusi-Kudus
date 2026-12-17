# 08 — Pengujian Pembayaran Online (Midtrans Sandbox & Webhook)

Dokumen ini memandu pengujian lengkap integrasi Midtrans pada backend Laravel (`MidtransService`, `MidtransPaymentController`) dan aplikasi Flutter Warga.

---

## 1. Prasyarat Konfigurasi

1. **Untuk Pengujian Live Midtrans Sandbox (Snap UI nyata):**
   - Isi `MIDTRANS_SERVER_KEY=SB-Mid-server-...`, `MIDTRANS_CLIENT_KEY=SB-Mid-client-...`, dan `MIDTRANS_IS_PRODUCTION=false` di `dashboard-Retribusi-Kudus/.env`, lalu jalankan `php artisan config:clear`.
   - Untuk menerima webhook live dari Midtrans ke komputer lokal, jalankan `ngrok http 8000` dan atur *Payment Notification URL* pada Midtrans Sandbox Dashboard ke `https://<subdomain>.ngrok-free.app/api/midtrans/webhook`.
   - Gunakan [Midtrans Sandbox Payment Simulator](https://simulator.sandbox.midtrans.com/) untuk mensimulasikan pembayaran QRIS / Virtual Account (BCA, BRI, BNI) / GoPay.
2. **Untuk Pengujian Tanpa Kunci Live (Simulasi Webhook Lokal via Postman):**
   - Jika belum memiliki akun Sandbox, Anda tetap dapat menguji **verifikasi signature SHA-512**, **pelunasan webhook**, **pencegahan duplikasi webhook**, **status cancel/expire/deny/refund**, dan **anti-manipulasi nominal** dengan mengisi sementara `MIDTRANS_SERVER_KEY=SB-Mid-server-TESTKEY` di `.env` lokal dan mengirim payload webhook dari Postman (`postman/Retribusi-Kudus.postman_collection.json`).
   - Rumus resmi `signature_key` Midtrans:
     `SHA512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)`

---

## 2. Daftar Test Case Midtrans

### TC-MID-01 — Pembuatan Snap Token & Nominal Ditentukan Murni oleh Backend
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga + Laravel API
- **Precondition:** `MIDTRANS_SERVER_KEY` Sandbox terisi di `.env`. Tagihan `INV-202609-000101` (`belum_bayar`, Rp 15.000) tersedia.
- **Test Data:** `tagihan_id` milik `INV-202609-000101` (uji juga via Postman menyisipkan `"nominal": 100` pada body request).
- **Lokasi Menu:** Flutter Warga → Tab **Tagihan** → **Bayar Online (Midtrans)** & Postman `POST /api/mobile/warga/pembayaran/midtrans/snap-token`.

**Langkah pengujian:**
1. Di Flutter Warga, buka `INV-202609-000101` dan tekan **Bayar Online**.
2. Amati WebView / halaman Snap Midtrans Sandbox terbuka dengan nominal tepat **Rp 15.000** (mode Sandbox).
3. Di Postman, kirim request dengan tambahan field ilegal `"nominal": 100` dan `"gross_amount": 100`.

**Expected Result:**
- Backend mengabaikan segala nominal dari client dan selalu memakai `tagihan.nominal` (`15000`).
- Tercipta 1 baris baru di tabel `midtrans_transactions` dengan `order_id = RET-...`, `gross_amount = 15000`, `transaction_status = 'pending'`.
- **Tidak ada tombol Demo / Simulasi Lunas** di UI Flutter (perbaikan audit E4).

**Backend Verification:**
- Endpoint: `POST /api/mobile/warga/pembayaran/midtrans/snap-token` → `201 Created`.
- SQL read-only: `SELECT order_id, tagihan_id, gross_amount, transaction_status, snap_token FROM midtrans_transactions ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Catat `order_id` yang terbentuk untuk `TC-MID-02`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-02 — Pembayaran Berhasil (Settlement) via Midtrans Sandbox & Webhook
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga + Midtrans Sandbox + Web Admin
- **Precondition:** `TC-MID-01` berhasil membuka Snap Sandbox; webhook ngrok aktif (atau lanjut verifikasi via `/midtrans/finish`).
- **Test Data:** Nomor Virtual Account BCA / QRIS Sandbox pada simulator Midtrans.
- **Lokasi Menu:** Snap WebView Flutter → Simulator Midtrans → Beranda Warga → Web Admin.

**Langkah pengujian:**
1. Pada Snap Sandbox, pilih metode pembayaran **BCA Virtual Account** (atau QRIS).
2. Salin Nomor VA yang muncul, buka `https://simulator.sandbox.midtrans.com/bca/va/index`, tempel Nomor VA, lalu klik **Inquire → Pay**.
3. Kembali ke aplikasi Flutter (atau tunggu webhook masuk ke `/api/midtrans/webhook`).
4. Refresh Beranda/Tagihan Warga dan buka Web Admin `/admin/pembayaran` & `/admin/dashboard`.

**Expected Result:**
- Webhook Midtrans diterima (`200 OK`) dengan `signature_verified = true`.
- `midtrans_transactions.transaction_status` berubah menjadi `settlement`, `paid_at` terisi.
- Tercipta 1 record `pembayarans` (`metode_pembayaran = 'midtrans_bank_transfer'` / `'midtrans_qris'`, `status_pembayaran = 'valid'`, `is_setor = true`).
- Status tagihan `INV-202609-000101` berubah menjadi **`lunas`**.
- Riwayat pembayaran di Flutter Warga dan Total Pendapatan di Dashboard Web Admin langsung terbarui.

**Backend Verification:**
- SQL read-only:
  ```sql
  SELECT m.order_id, m.transaction_status, m.signature_verified, p.nomor_pembayaran, t.status
  FROM midtrans_transactions m
  LEFT JOIN pembayarans p ON p.id = m.pembayaran_id
  JOIN tagihans t ON t.id = m.tagihan_id
  ORDER BY m.id DESC LIMIT 1;
  ```

**Postcondition / Cleanup:** Siapkan tagihan `belum_bayar` lain (`INV-202610-000101`) untuk TC berikutnya.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-03 — Status Pembayaran Pending (Belum Dibayar di Bank/VA)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga + Midtrans Sandbox
- **Precondition:** Tagihan `belum_bayar` tersedia.
- **Test Data:** Pilih Virtual Account di Snap Sandbox tetapi **JANGAN** tekan Pay di simulator.
- **Lokasi Menu:** Snap WebView Flutter → kembali ke halaman Tagihan.

**Langkah pengujian:**
1. Buat Snap Token dan pilih metode **BNI Virtual Account** di Snap Sandbox (tanpa membayarnya di simulator).
2. Tutup halaman Snap dan biarkan aplikasi memanggil `/midtrans/finish` atau kirim webhook status `pending`.
3. Periksa status tagihan di Flutter dan database.

**Expected Result:**
- `midtrans_transactions.transaction_status = 'pending'`.
- Status tagihan **TETAP `belum_bayar`** dan **TIDAK** tercipta baris `pembayarans`! (Backend tidak pernah melunasi transaksi `pending`.)

**Backend Verification:** `SELECT status FROM tagihans WHERE id = {id};` → `belum_bayar`.

**Postcondition / Cleanup:** Simpan `order_id` pending ini untuk `TC-MID-07`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-04 — Status Pembayaran Gagal / Ditolak (`deny`)
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_warga_a` / Postman
- **Platform:** Flutter Warga / API Webhook
- **Precondition:** Ada `midtrans_transactions` berstatus `pending`.
- **Test Data:** Kartu kredit Sandbox gagal (`4000000000000002` di Snap) atau webhook payload `"transaction_status": "deny"` dengan SHA-512 valid.
- **Lokasi Menu:** Snap Credit Card Sandbox atau Postman `POST /api/midtrans/webhook`.

**Langkah pengujian:**
1. Kirim transaksi kartu ditolak di Sandbox atau kirim webhook `deny` bertanda tangan SHA-512 valid.
2. Periksa status transaksi dan tagihan.

**Expected Result:**
- `midtrans_transactions.transaction_status = 'deny'`.
- Tagihan tetap `belum_bayar` sehingga warga dapat mencoba membayar kembali.

**Backend Verification:** `SELECT transaction_status, pembayaran_id FROM midtrans_transactions WHERE order_id = '{order_id}';` → `deny`, `NULL`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-05 — Status Pembayaran Dibatalkan (`cancel`)
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** Postman / Midtrans Sandbox
- **Platform:** API Webhook + Flutter Warga
- **Precondition:** Ada `midtrans_transactions` berstatus `pending`.
- **Test Data:** Webhook payload `"transaction_status": "cancel"` dengan SHA-512 valid.
- **Lokasi Menu:** Postman `POST /api/midtrans/webhook`.

**Langkah pengujian:**
1. Kirim webhook `cancel` untuk `order_id` pending.
2. Periksa status pada DB dan UI Warga.

**Expected Result:**
- `transaction_status` diperbarui ke `cancel`, tagihan tetap `belum_bayar`, warga tetap dapat membuat Snap Token baru.

**Backend Verification:** `POST /api/midtrans/webhook` → `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-06 — Status Pembayaran Kedaluwarsa (`expire`)
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** Postman / Midtrans Sandbox
- **Platform:** API Webhook + Flutter Warga
- **Precondition:** Ada `midtrans_transactions` berstatus `pending`.
- **Test Data:** Webhook payload `"transaction_status": "expire"` dengan SHA-512 valid.
- **Lokasi Menu:** Postman `POST /api/midtrans/webhook`.

**Langkah pengujian:**
1. Kirim webhook `expire` untuk `order_id` pending.
2. Cek Flutter Warga bahwa tagihan masih `belum_bayar` dan bisa dibayar ulang dengan membuat order baru.

**Expected Result:**
- `transaction_status` menjadi `expire`, tagihan tetap `belum_bayar`.

**Backend Verification:** `SELECT transaction_status FROM midtrans_transactions WHERE order_id = '{order_id}';` → `expire`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-07 — Menutup Halaman Snap Sebelum Selesai & Membuka Ulang Aplikasi (`/finish`)
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga + Midtrans Sandbox
- **Precondition:** Warga membuat VA pending pada `TC-MID-03`, lalu menutup aplikasi Flutter sebelum membayar. Kemudian Warga membayar VA tersebut melalui simulator Midtrans di luar aplikasi.
- **Test Data:** `order_id` dari `TC-MID-03`.
- **Lokasi Menu:** Flutter Warga → tutup paksa → bayar VA di simulator → buka kembali Flutter.

**Langkah pengujian:**
1. Tutup aplikasi Flutter saat transaksi masih pending.
2. Bayar VA tersebut di Simulator Midtrans.
3. Buka kembali aplikasi Flutter Warga dan refresh halaman Tagihan (atau panggil `POST /api/mobile/warga/pembayaran/midtrans/finish`).

**Expected Result:**
- Backend memverifikasi status resmi langsung ke Midtrans Status API (`/v2/{order_id}/status`), mendeteksi `settlement`, dan memperbarui status tagihan menjadi **`lunas`**.
- **Catatan Keamanan:** Jika client memanggil `/midtrans/finish` padahal di Midtrans masih `pending`, backend **tidak** melunasi tagihan!

**Backend Verification:** `POST /api/mobile/warga/pembayaran/midtrans/finish` → `200 OK` (`paid: true` hanya jika Midtrans API mengonfirmasi `settlement`/`capture`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-08 — Verifikasi Webhook Resmi Midtrans (SHA-512 Valid)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security
- **Role:** Midtrans Server (simulasi via Postman)
- **Platform:** API
- **Precondition:** Buat `midtrans_transactions` pending baru, catat `order_id`, `gross_amount` (`"15000.00"`), `status_code` (`"200"`), dan `MIDTRANS_SERVER_KEY`.
- **Test Data:** `signature_key = SHA512(order_id + "200" + "15000.00" + MIDTRANS_SERVER_KEY)`. (Pre-request script di koleksi Postman sudah menghitung hash ini otomatis!)
- **Lokasi Menu:** Postman → folder **Midtrans** → `Webhook Midtrans (Valid SHA-512)`.

**Langkah pengujian:**
1. Set variabel `midtrans_order_id` dan `midtrans_server_key` pada Environment Postman agar cocok dengan `.env` Laravel.
2. Kirim request `POST /api/midtrans/webhook` dengan `transaction_status: "settlement"`.

**Expected Result:**
- Mengembalikan `200 OK`, `signature_verified = true`, tagihan berubah `lunas`, dan 1 pembayaran valid tercipta.

**Backend Verification:** SQL cek `midtrans_transactions.signature_verified = 1` dan `pembayarans.midtrans_order_id = order_id`.

**Postcondition / Cleanup:** Biarkan untuk uji duplikat webhook `TC-MID-10`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-09 — Penolakan Webhook dengan Signature Palsu / Dimodifikasi (`403`)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** Attacker (simulasi Postman)
- **Platform:** API
- **Precondition:** Ada `midtrans_transactions` berstatus `pending`.
- **Test Data:** Payload `transaction_status: "settlement"` dengan `signature_key: "deadbeef123456"` (palsu) atau nominal dimodifikasi.
- **Lokasi Menu:** Postman → `Webhook Midtrans (Invalid Signature)`.

**Langkah pengujian:**
1. Kirim `POST /api/midtrans/webhook` dengan `signature_key` palsu.

**Expected Result:**
- Ditolak dengan **`403 Forbidden`**!
- Status tagihan tetap `belum_bayar` dan tidak ada pembayaran tercatat.

**Backend Verification:** `POST /api/midtrans/webhook` → `403 Forbidden`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-10 — Idempotensi Pemrosesan Webhook Berulang (Duplicate Webhook)
- **Prioritas:** Critical
- **Jenis pengujian:** Edge Case / Financial Integrity
- **Role:** Midtrans Server (retry simulasi Postman)
- **Platform:** API
- **Precondition:** `TC-MID-08` baru saja berhasil memproses `settlement` untuk `order_id`.
- **Test Data:** Kirim payload webhook `settlement` yang **sama persis** sebanyak 3 kali berturut-turut.
- **Lokasi Menu:** Postman → `Webhook Midtrans (Valid SHA-512)`.

**Langkah pengujian:**
1. Kirim ulang request webhook yang sama 3 kali.
2. Hitung jumlah baris di tabel `pembayarans` untuk `midtrans_order_id` tersebut.

**Expected Result:**
- Backend merespons `200 OK` secara idempoten, namun hanya ada **1 baris** pembayaran di database (tidak pernah terjadi double payment).

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE midtrans_order_id = '{order_id}';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-11 — Penanganan Webhook Refund (`refund` / `chargeback`)
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** Midtrans Server (simulasi Postman)
- **Platform:** API
- **Precondition:** Transaksi `order_id` dari `TC-MID-08` sudah `settlement` dan memiliki `pembayaran_id`.
- **Test Data:** Webhook payload `"transaction_status": "refund"` dengan `signature_key` SHA-512 valid.
- **Lokasi Menu:** Postman → `POST /api/midtrans/webhook`.

**Langkah pengujian:**
1. Kirim webhook dengan `transaction_status: "refund"` dan SHA-512 valid.
2. Periksa status pada `midtrans_transactions`, `pembayarans`, dan `tagihans`.

**Expected Result:**
- `midtrans_transactions.transaction_status = 'refund'`.
- Pembayaran terkait ditandai `status_pembayaran = 'dibatalkan'` (reversal beraudit) dan status tagihan kembali ke `belum_bayar` (apabila tidak ada pembayaran valid lainnya).

**Backend Verification:**
- SQL read-only: `SELECT status_pembayaran FROM pembayarans WHERE midtrans_order_id = '{order_id}';` → `dibatalkan`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-MID-12 — Pencegahan Tabrakan Pembayaran Tunai vs Midtrans & IDOR Tagihan Warga Lain
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Concurrency
- **Role:** `qa_warga_b` (IDOR) & `qa_warga_a` + `qa_petugas_a` (tabrakan)
- **Platform:** API / Postman
- **Precondition:** Tagihan `INV-202609-000101` milik `qa_warga_a` sudah lunas via tunai (atau masih belum bayar).
- **Test Data:** (1) `qa_warga_b` meminta Snap Token untuk `tagihan_id` milik `qa_warga_a`. (2) `qa_warga_a` meminta Snap Token untuk tagihan yang baru saja dibayar tunai oleh Petugas A.
- **Lokasi Menu:** Postman → `POST /api/mobile/warga/pembayaran/midtrans/snap-token`.

**Langkah pengujian:**
1. Pakai token `qa_warga_b`, kirim `tagihan_id` milik `qa_warga_a` → amati status HTTP.
2. Pakai token `qa_warga_a`, kirim `tagihan_id` yang sudah lunas tunai → amati status HTTP.

**Expected Result:**
- Skenario 1 (IDOR): Ditolak **`403 Forbidden`**.
- Skenario 2 (Sudah lunas tunai): Ditolak **`409 Conflict`**. Pembayaran tunai dan Midtrans tidak pernah saling bertabrakan.

**Backend Verification:** Tidak tercipta `midtrans_transactions` baru pada kedua skenario negatif.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
