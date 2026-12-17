# 06 â€” Pengujian Aplikasi Mobile â€” Petugas (`retribusikudusapp`)

Dokumen ini mencakup seluruh test case manual untuk aplikasi Flutter pada sisi **Role Petugas (`petugas`)**.
Untuk tutorial pengujian **Pembayaran Tunai Offline & SQLite Sync** secara mendalam, lihat **[07_OFFLINE_SYNC_TESTING.md](./07_OFFLINE_SYNC_TESTING.md)**.

---

## A. Dashboard & Tagihan Wilayah Petugas

### TC-PTG-DASH-01 â€” Melihat Daftar Tagihan Sesuai Wilayah Penugasan (Petugas A â€” Kec. Bae)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a` (Kec. Bae, `desa_id = NULL`, tipe `keduanya`)
- **Platform:** Flutter Petugas
- **Precondition:** Login sebagai `qa_petugas_a` (`Password123!`).
- **Test Data:** Tagihan `belum_bayar` wilayah Bae (`INV-202609-000101`, `INV-202610-000101`).
- **Lokasi Menu:** Tab **Tagihan / Beranda Petugas** (`PetugasMainLayout`).

**Langkah pengujian:**
1. Login sebagai `qa_petugas_a`.
2. Amati daftar tagihan yang muncul pada Dashboard Petugas.
3. Pastikan tagihan `Warga A (WR Aktif Bae)` tampil, sedangkan `Warga Dawe (WR Aktif Dawe)` **tidak** tampil.

**Expected Result:**
- Hanya tagihan `belum_bayar` di Kecamatan Bae yang muncul (penugasan `desa_id = NULL` mencakup seluruh desa di Kec. Bae).
- Tagihan berstatus `lunas` dan `dibatalkan` (`INV-202605-000101`) tidak muncul pada daftar penagihan aktif.

**Backend Verification:**
- Endpoint: `GET /api/mobile/petugas/tagihan` â†’ `200 OK`.

**Postcondition / Cleanup:** Tetap login sebagai `qa_petugas_a`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-DASH-02 â€” Pencarian Warga pada Daftar Tagihan Petugas
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Daftar tagihan termuat.
- **Test Data:** Kata kunci `Warga A` dan kata kunci tidak ada `ZZZTidakAda`.
- **Lokasi Menu:** Kotak pencarian pada halaman daftar tagihan Petugas.

**Langkah pengujian:**
1. Ketik `Warga A` pada kolom pencarian â†’ amati hasil terfilter.
2. Ketik `ZZZTidakAda` â†’ amati empty state yang ramah.
3. Hapus kata kunci â†’ daftar penuh muncul kembali.

**Expected Result:**
- Pencarian responsif, tidak crash, dan menampilkan empty state saat tidak ada hasil.

**Backend Verification:** Filter lokal/API bekerja konsisten.

**Postcondition / Cleanup:** Kosongkan pencarian.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-DASH-03 â€” Filter Desa dan RW pada Daftar Tagihan Petugas
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Daftar tagihan wilayah Bae termuat.
- **Test Data:** Filter Desa `Dersalam` / RW `002`.
- **Lokasi Menu:** Filter chip / dropdown Desa & RW pada halaman Tagihan Petugas.

**Langkah pengujian:**
1. Pilih filter Desa `Dersalam` (dan RW `002` bila tersedia di UI).
2. Amati apakah daftar tagihan hanya menampilkan warga yang cocok.
3. Reset filter ke **Semua**.

**Expected Result:**
- Filter menampilkan hanya tagihan pada desa/RW terpilih dengan format RW 3 digit (`002`).

**Backend Verification:** Field `desa` dan `rw` dari API konsisten 3 digit.

**Postcondition / Cleanup:** Reset filter.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-DASH-04 â€” Detail Tagihan Petugas
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Daftar tagihan termuat.
- **Test Data:** Tagihan `INV-202609-000101` (`Warga A`, Rp 15.000).
- **Lokasi Menu:** Daftar Tagihan â†’ ketuk `INV-202609-000101` (`DetailTagihanPetugasPage`).

**Langkah pengujian:**
1. Ketuk tagihan `INV-202609-000101`.
2. Periksa Nama Warga, Alamat (`Jl. Kampus UMK No. 10, Dersalam`), RT/RW (`001/002`), Nomor Tagihan, Periode, Nominal Rp 15.000, dan tombol aksi (**Terima Pembayaran Tunai** & **Navigasi Peta**).

**Expected Result:**
- Seluruh detail akurat sesuai database.

**Backend Verification:** Data sesuai `tagihans` & `wajib_retribusis`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-DASH-05 â€” Navigasi Peta Menuju Lokasi Warga
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `WR-QA-BAE-0001` memiliki `latitude = -6.7862`, `longitude = 110.8591`.
- **Test Data:** Tombol navigasi / buka Google Maps pada detail tagihan.
- **Lokasi Menu:** `DetailTagihanPetugasPage` â†’ tombol **Buka Lokasi / Navigasi**.

**Langkah pengujian:**
1. Tekan tombol navigasi menuju lokasi warga.
2. Amati apakah Google Maps / browser peta terbuka ke koordinat `-6.7862, 110.8591`.

**Expected Result:**
- Aplikasi peta terbuka mengarah ke koordinat warga yang benar (tidak kosong/null akibat migrasi kolom koordinat `latitude`/`longitude` â€” perbaikan audit A6).

**Backend Verification:** `GET /api/mobile/petugas/tagihan` menyertakan `latitude` & `longitude`.

**Postcondition / Cleanup:** Kembali ke aplikasi Flutter.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-DASH-06 â€” Pembatasan Akses Lintas Wilayah & Tipe Penugasan (Petugas B & Petugas C)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_petugas_b` (Dawe/Colo/RW `001`, `penagihan`) & `qa_petugas_c` (Bae/Dersalam, `pengambilan`)
- **Platform:** Flutter Petugas
- **Precondition:** Logout dari `qa_petugas_a`.
- **Test Data:** Akun `qa_petugas_b` dan `qa_petugas_c`.
- **Lokasi Menu:** Dashboard Tagihan Petugas.

**Langkah pengujian:**
1. Login sebagai `qa_petugas_b` â†’ pastikan hanya muncul tagihan `Warga Dawe` (`INV-202609-000201`), **tidak** muncul tagihan Bae.
2. Logout, login sebagai `qa_petugas_c` (tipe `pengambilan` saja) â†’ buka tab Tagihan.

**Expected Result:**
- `qa_petugas_b` hanya melihat wilayah Dawe / Colo / RW `001`.
- `qa_petugas_c` tidak menerima daftar tagihan penagihan karena penugasannya khusus `pengambilan` (tidak otomatis dianggap petugas penagihan).

**Backend Verification:** `GET /api/mobile/petugas/tagihan` memfilter berdasarkan `WilayahAccessService` untuk tipe `penagihan`/`keduanya`.

**Postcondition / Cleanup:** Login kembali sebagai `qa_petugas_a`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## B. Pembayaran Tunai Online

### TC-PTG-BYR-01 â€” Menerima Pembayaran Tunai Online & Konfirmasi Nominal
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Perangkat **online**, `INV-202609-000101` (`Warga A`, Rp 15.000) berstatus `belum_bayar`.
- **Test Data:** `INV-202609-000101`.
- **Lokasi Menu:** `DetailTagihanPetugasPage` â†’ tombol **Bayar Tunai / Terima Pembayaran**.

**Langkah pengujian:**
1. Buka detail `INV-202609-000101`.
2. Tekan **Bayar Tunai**, periksa dialog konfirmasi menampilkan nama warga dan nominal Rp 15.000.
3. Tekan **Konfirmasi / Ya, Bayar**.

**Expected Result:**
- Muncul pesan pembayaran tunai berhasil dicatat secara online.
- Tagihan langsung hilang dari daftar `belum_bayar` Petugas.
- **Tidak** masuk ke antrean pending SQLite offline.

**Backend Verification:**
- Endpoint: `POST /api/mobile/petugas/pembayaran/tunai` â†’ `201 Created`.
- Tabel `pembayarans`: 1 baris baru `metode_pembayaran='tunai'`, `status_pembayaran='valid'`, `is_setor=0`, `idempotency_key` terisi UUID.
- Tabel `tagihans`: `INV-202609-000101` berubah `status = 'lunas'`.
- SQL read-only: `SELECT nomor_pembayaran, nominal_bayar, idempotency_key, is_setor FROM pembayarans ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Lanjutkan verifikasi lintas platform pada `TC-PTG-BYR-02` & `TC-PTG-BYR-03`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-BYR-02 â€” Verifikasi Perubahan Status Tagihan pada Aplikasi Warga
- **Prioritas:** High
- **Jenis pengujian:** Positive (Integrasi)
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga
- **Precondition:** `TC-PTG-BYR-01` baru saja selesai.
- **Test Data:** `INV-202609-000101`.
- **Lokasi Menu:** Flutter Warga â†’ Tab **Tagihan** & **Riwayat Pembayaran**.

**Langkah pengujian:**
1. Buka aplikasi Warga (`qa_warga_a`) dan pull-to-refresh.
2. Cek daftar tagihan belum bayar dan riwayat pembayaran.

**Expected Result:**
- `INV-202609-000101` sudah tidak ada di daftar belum bayar dan muncul pada Riwayat Pembayaran dengan metode `tunai` Rp 15.000.

**Backend Verification:** `GET /api/mobile/warga/dashboard` mengembalikan data terbaru.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-BYR-03 â€” Verifikasi Transaksi Pembayaran Tunai Tampil pada Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive (Integrasi)
- **Role:** `qa_bendahara`
- **Platform:** Web Admin
- **Precondition:** `TC-PTG-BYR-01` baru saja selesai.
- **Test Data:** Pembayaran untuk `INV-202609-000101`.
- **Lokasi Menu:** Web Admin â†’ `/admin/pembayaran` & `/admin/tagihan`.

**Langkah pengujian:**
1. Buka `/admin/pembayaran` dan periksa baris paling atas.
2. Buka `/admin/tagihan` dan periksa status `INV-202609-000101`.

**Expected Result:**
- Pembayaran tampil atas nama `Petugas A`, metode `tunai`, nominal Rp 15.000, status `valid`, `Belum Disetor`.
- Status `INV-202609-000101` adalah `lunas`.

**Backend Verification:** Tabel `pembayarans` & `tagihans` sinkron.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-BYR-04 â€” Percobaan Pembayaran Ganda (Double Tap & API Repeat)
- **Prioritas:** Critical
- **Jenis pengujian:** Negative / Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas / API
- **Precondition:** `INV-202609-000101` sudah lunas pada `TC-PTG-BYR-01`.
- **Test Data:** Kirim ulang `POST /api/mobile/petugas/pembayaran/tunai` untuk `tagihan_id` yang sama dengan `idempotency_key` baru vs sama.
- **Lokasi Menu:** Postman / UI (uji klik cepat tombol konfirmasi saat bayar tagihan berikutnya).

**Langkah pengujian:**
1. Kirim request bayar tunai untuk `INV-202609-000101` dengan `idempotency_key` **berbeda** (simulasi petugas lain / transaksi ganda).
2. Kirim request bayar tunai dengan `idempotency_key` **sama** dengan transaksi yang sukses (simulasi retry jaringan).

**Expected Result:**
- Dengan `idempotency_key` berbeda: ditolak **`409 Conflict`** (tagihan sudah lunas).
- Dengan `idempotency_key` sama: mengembalikan **`200 OK { "idempotent": true }`** tanpa membuat baris pembayaran kedua.

**Backend Verification:** `SELECT COUNT(*) FROM pembayarans WHERE tagihan_id = {id} AND status_pembayaran = 'valid';` â†’ tetap `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-BYR-05 â€” Penolakan Pembayaran Tunai untuk Tagihan di Luar Wilayah Petugas
- **Prioritas:** Critical
- **Jenis pengujian:** Security (IDOR / Lintas Wilayah)
- **Role:** `qa_petugas_a` (wilayah Bae)
- **Platform:** API / Postman (verifikasi backend yang melindungi Flutter)
- **Precondition:** Token `qa_petugas_a` aktif; ketahui `tagihan_id` milik `WR-QA-DAWE-0001` (`INV-202609-000201`).
- **Test Data:** `{ "tagihan_id": {{tagihan_id_dawe}} }`.
- **Lokasi Menu:** Postman â†’ `POST /api/mobile/petugas/pembayaran/tunai`.

**Langkah pengujian:**
1. Kirim `POST /api/mobile/petugas/pembayaran/tunai` memakai token `qa_petugas_a` dengan `tagihan_id` milik warga Dawe.

**Expected Result:**
- Ditolak dengan **`403 Forbidden`** (wilayah penugasan tidak sesuai). Status tagihan warga Dawe tetap `belum_bayar`.

**Backend Verification:** `SELECT status FROM tagihans WHERE nomor_tagihan = 'INV-202609-000201';` â†’ `belum_bayar`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## C. Rute TPS dan Rute Warga

### TC-PTG-RUTE-01 â€” Melihat Daftar TPS Sesuai Wilayah Pengambilan
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a` (Bae, `keduanya`) & `qa_petugas_c` (Bae/Dersalam, `pengambilan`)
- **Platform:** Flutter Petugas
- **Precondition:** Login sebagai `qa_petugas_a`.
- **Test Data:** `TPS-BAE-001` (`TPS 3R Dersalam Bae`).
- **Lokasi Menu:** Tab **Rute / TPS** (`RuteTpsPage`).

**Langkah pengujian:**
1. Buka tab **Rute / TPS**.
2. Periksa daftar TPS menampilkan `TPS 3R Dersalam Bae` lengkap dengan alamat, kapasitas (`15 m3`), jadwal (`Senin, Rabu, Jumat`), jumlah WR, dan status pengambilan hari ini.
3. Pastikan `TPS Colo Dawe` (`TPS-DAWE-001`) **tidak** tampil.

**Expected Result:**
- Hanya TPS aktif dalam wilayah penugasan pengambilan petugas yang tampil (perbaikan audit B3).

**Backend Verification:** `GET /api/mobile/petugas/tps` â†’ `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-02 â€” Melihat Lokasi TPS pada Peta & Navigasi Eksternal
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Berada di daftar TPS.
- **Test Data:** `TPS-BAE-001` (`-6.78512, 110.85841`).
- **Lokasi Menu:** Tab **Rute / TPS** â†’ tombol **Lihat Peta / Navigasi**.

**Langkah pengujian:**
1. Tekan tombol lokasi/navigasi pada `TPS 3R Dersalam Bae`.

**Expected Result:**
- Peta/Google Maps terbuka menunjuk koordinat TPS dengan akurat.

**Backend Verification:** `latitude` dan `longitude` TPS tersedia di response `GET /api/mobile/petugas/tps`.

**Postcondition / Cleanup:** Kembali ke aplikasi.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-03 â€” Membuka Rute Warga pada TPS & Melihat Jadwal Pengambilan
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `WR-QA-BAE-0001` terhubung ke `TPS-BAE-001`.
- **Test Data:** `TPS-BAE-001` â†’ Rute Warga.
- **Lokasi Menu:** Tab **Rute / TPS** â†’ ketuk `TPS 3R Dersalam Bae` (`RuteWargaPage`).

**Langkah pengujian:**
1. Ketuk `TPS 3R Dersalam Bae` untuk membuka daftar rute rumah warga.
2. Periksa daftar menampilkan `Warga A (WR Aktif Bae)` dengan alamat, RT/RW, status pengambilan hari ini, dan tanggal pengambilan terakhir (3 hari lalu).
3. Pastikan **tidak ada** data warga dummy hardcoded (perbaikan audit E4).

**Expected Result:**
- Data rute warga 100% real dari backend dan terfilter sesuai `tps_id`.

**Backend Verification:** `GET /api/mobile/petugas/rute-warga?tps_id={id}` â†’ `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-04 â€” Navigasi ke Lokasi Rumah Warga dari Rute Pengambilan
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Berada di halaman Rute Warga (`RuteWargaPage`).
- **Test Data:** Baris `Warga A (WR Aktif Bae)`.
- **Lokasi Menu:** `RuteWargaPage` â†’ tombol **Arahkan / Peta**.

**Langkah pengujian:**
1. Ketuk tombol navigasi pada baris `Warga A`.

**Expected Result:**
- Membuka Google Maps menuju `-6.7862, 110.8591` tanpa error.

**Backend Verification:** Response menyertakan koordinat `latitude`/`longitude`.

**Postcondition / Cleanup:** Kembali ke aplikasi.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-05 â€” Pembatasan Rute TPS/Warga untuk Petugas Khusus `penagihan` (Petugas B)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_petugas_b` (Dawe, tipe `penagihan` saja)
- **Platform:** Flutter Petugas / API
- **Precondition:** Login sebagai `qa_petugas_b`.
- **Test Data:** Tab Rute TPS & endpoint `GET /api/mobile/petugas/tps`, `GET /api/mobile/petugas/rute-warga`.
- **Lokasi Menu:** Tab **Rute / TPS** pada `qa_petugas_b`.

**Langkah pengujian:**
1. Login sebagai `qa_petugas_b`.
2. Buka tab Rute TPS / panggil endpoint `/petugas/tps` dan `/petugas/rute-warga`.

**Expected Result:**
- Petugas dengan tipe penugasan `penagihan` saja tidak mendapat akses TPS/rute pengambilan (kosong / `403` saat coba scan atau catat pengambilan).

**Backend Verification:** `WilayahAccessService` memisahkan scope `penagihan` vs `pengambilan`.

**Postcondition / Cleanup:** Login kembali sebagai `qa_petugas_a`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-06 â€” Mode Split / Peta / Daftar, Polyline, Marker Bernomor & Interactive Card
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (Tahap 1 Integration)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Login sebagai `qa_petugas_a`, buka `RuteWargaPage` dari `TPS 3R Dersalam Bae`.
- **Test Data:** Zona `TPS-BAE-001` dengan minimal 2 warga berkoordinat.
- **Lokasi Menu:** Tab **Rute & Ambil** â†’ ketuk `TPS 3R Dersalam Bae` (`RuteWargaPage`).

**Langkah pengujian:**
1. Amati mode default **Split** (peta di atas, daftar warga di bawah).
2. Periksa marker TPS (`TITIK TPS`), marker rumah warga bernomor urut (`1, 2, ...`) berwarna sesuai status 4 tingkat (`terlambat` merah, `belum_pernah` abu, `menunggu` kuning, `sudah_diambil` hijau), garis polyline penghubung urutan prioritas, dan label jujur *"Garis = urutan prioritas kunjungan (bukan jalur jalan)"*.
3. Ketuk salah satu marker warga di peta â†’ pastikan **Interactive Marker Card** muncul dengan tombol **Maps**, **QR**, dan **Catat**.
4. Tekan tombol **Fit Camera**, lalu ganti mode ke **Peta Rute** (fullscreen) dan **Daftar** (list-only).

**Expected Result:**
- Ketiga mode tampil mulus tanpa overflow, urutan nomor marker cocok dengan urutan kartu daftar (`terlambat â†’ belum_pernah â†’ menunggu â†’ sudah_diambil`), dan interactive card berfungsi penuh.

**Backend Verification:** `GET /api/mobile/petugas/rute-warga?tps_id={id}` â†’ `200 OK` (`status`, `prioritas`, `urutan_kunjungan`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-07 â€” Navigasi Google Maps Single-Stop & Multi-Stop (Termasuk Pembagian Batch > 9 Titik)
- **Prioritas:** High
- **Jenis pengujian:** Positive / Edge Case (Tahap 1 Integration)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Berada di `RuteWargaPage`.
- **Test Data:** Tombol **Maps** pada kartu warga (single-stop) dan tombol **Navigasi Multi-Titik** pada AppBar/Peta.
- **Lokasi Menu:** `RuteWargaPage`.

**Langkah pengujian:**
1. Ketuk tombol **Maps** pada 1 kartu warga â†’ verifikasi Google Maps terbuka menuju koordinat warga tersebut.
2. Ketuk tombol **Navigasi Rute di Google Maps** (ikon panah arah di AppBar atau tombol hijau di peta) â†’ verifikasi Google Maps terbuka dengan `origin = TPS` dan `waypoints` sesuai urutan prioritas warga belum diambil.
3. *(Apabila terdapat > 9 warga berkoordinat dalam satu zona)* verifikasi muncul bottom sheet **Navigasi Multi-Titik Google Maps** yang membagi rute menjadi beberapa bagian (`Bagian 1: #1â€“#9`, `Bagian 2: #10â€“#18`, dst.) tanpa menghilangkan warga.

**Expected Result:**
- Navigasi single-stop & multi-stop berjalan lancar sesuai urutan prioritas kunjungan dan seluruh warga terakomodasi.

**Backend Verification:** Tidak ada (client launcher + terverifikasi unit test `test/rute_helper_test.dart`).

**Postcondition / Cleanup:** Kembali ke aplikasi.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-RUTE-08 â€” Dashboard Zona TPS Progres Warga & Pencatatan Langsung TPS
- **Prioritas:** High
- **Jenis pengujian:** Positive (Tahap 1 Integration)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Login sebagai `qa_petugas_a`.
- **Test Data:** `TPS-BAE-001`.
- **Lokasi Menu:** Tab **Rute & Ambil** (`RuteTpsPage`).

**Langkah pengujian:**
1. Periksa header menampilkan ringkasan **Zona TPS**, **Warga Belum**, dan **Warga Selesai**.
2. Periksa kartu `TPS 3R Dersalam Bae` menampilkan progress bar (`warga_selesai / total_warga`), badge terlambat/belum, tombol **Rute X Warga**, tombol **Catat TPS**, dan tombol **Navigasi TPS**.
3. Uji tombol **Catat TPS** untuk memastikan pencatatan pengambilan langsung pada TPS tetap berfungsi (selain pencatatan rumah warga).

**Expected Result:**
- Progres warga per TPS akurat sesuai database, TPS dengan warga belum diambil diprioritaskan di atas, dan pencatatan langsung TPS tetap berjalan normal.

**Backend Verification:** `GET /api/mobile/petugas/tps` â†’ `200 OK` (`total_warga`, `warga_selesai`, `warga_belum`, `warga_terlambat`, `tps_sudah_diambil_hari_ini`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-07 â€” Fallback Pemilihan Warga Secara Manual (Searchable) & Validasi Keamanan
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Security (Tahap 1 Integration)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas + API
- **Precondition:** Buka **Scan QR** dari dalam `RuteWargaPage` zona `TPS-BAE-001`.
- **Test Data:** Tombol **PILIH WARGA MANUAL (TANPA SCAN)**, kata kunci pencarian `Warga A`.
- **Lokasi Menu:** `ScanTpsPage` (dengan konteks `Zona: TPS 3R Dersalam Bae`).

**Langkah pengujian:**
1. Periksa subtitle AppBar menampilkan `Zona: TPS 3R Dersalam Bae`.
2. Tekan tombol **PILIH WARGA MANUAL (TANPA SCAN)**.
3. Ketik `Warga A` pada kotak pencarian bottom sheet â†’ pastikan hanya warga cocok dari wilayah tugas (data nyata API) yang muncul, lengkap dengan badge status.
4. Pilih `Warga A` â†’ pastikan membuka `CatatPengambilanPage` dan saat disimpan mengirim `metode_verifikasi = 'manual'`.
5. *(Negatif via Postman)* Coba kirim `metode_verifikasi = 'manual'` untuk warga di luar wilayah (`qa_petugas_b` coba catat `WR-QA-BAE-0001`) â†’ pastikan tetap ditolak **`403 Forbidden`**.

**Expected Result:**
- Pemilihan manual memudahkan petugas saat stiker QR rusak, tercatat sebagai `metode_verifikasi = 'manual'` di DB & Audit Log, dan tetap memiliki validasi wilayah + anti-duplikasi harian yang 100% sama ketatnya dengan Scan QR.

**Backend Verification:** `POST /api/mobile/petugas/pengambilan-sampah` (`metode_verifikasi: "manual"`) â†’ `201` (sah), `403` (lintas wilayah), `409` (duplikat hari sama).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-AMB-06 â€” Melihat Riwayat Pengambilan Sampah Petugas & Filter
- **Prioritas:** High
- **Jenis pengujian:** Positive (Tahap 1 Integration)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Petugas A sudah mencatat minimal 1 pengambilan (warga atau TPS).
- **Test Data:** Filter `Hari Ini`, `Semua Target`, `Rumah Warga`, `TPS`.
- **Lokasi Menu:** AppBar `RuteTpsPage` / `RuteWargaPage` â†’ ikon **Riwayat** (`RiwayatPengambilanPetugasPage`).

**Langkah pengujian:**
1. Ketuk ikon **Riwayat** di pojok kanan atas AppBar.
2. Periksa daftar menampilkan tanggal, jam WIB, target (Warga/TPS), badge `QR Scan` atau `Manual`, volume, catatan, dan foto bukti (bila ada).
3. Uji filter chip **Hari Ini**, **Rumah Warga**, dan **TPS**.

**Expected Result:**
- Riwayat pengambilan milik petugas aktif tampil akurat dan filter bekerja mulus; petugas khusus `penagihan` (`qa_petugas_b`) ditolak `403` pada endpoint ini.

**Backend Verification:** `GET /api/mobile/petugas/pengambilan-sampah?hari_ini=1&tipe_target=warga` â†’ `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## D. Scan QR Code

> [!TIP]
> Buka file **[qr-test-sheet.html](./qr-assets/qr-test-sheet.html)** pada layar laptop/monitor atau cetak di kertas A4 untuk menguji seluruh skenario scanner kamera di bawah ini!

### TC-PTG-QR-01 â€” Scan QR Code TPS Valid dalam Wilayah
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a` (Bae, `keduanya`)
- **Platform:** Flutter Petugas
- **Precondition:** Permission kamera diizinkan; buka `qr-test-sheet.html` tampilkan kartu **QR #3 (`TPSQR-TEST-BAE-001`)**.
- **Test Data:** QR Code `TPSQR-TEST-BAE-001`.
- **Lokasi Menu:** Tombol **Scan QR** (`ScanQrPage`).

**Langkah pengujian:**
1. Buka halaman **Scan QR** di aplikasi Petugas A.
2. Arahkan kamera ke QR Code `TPSQR-TEST-BAE-001`.

**Expected Result:**
- Scanner mengenali QR, memvalidasi ke backend (`200 OK`), dan menampilkan detail target `TPS 3R Dersalam Bae` siap dicatat pengambilannya.

**Backend Verification:** `POST /api/mobile/petugas/scan-qr` `{ "qr_code": "TPSQR-TEST-BAE-001" }` â†’ `200 OK` (`tipe_target: "tps"`).

**Postcondition / Cleanup:** Belum submit pengambilan (atau lanjutkan di bagian E).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-02 â€” Scan QR Code Wajib Retribusi Valid dalam Wilayah
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Tampilkan **QR #1 (`WRQR-TEST-WARGA-A01`)** dari `qr-test-sheet.html` atau langsung dari layar HP Warga A (`TC-WRG-QR-01`).
- **Test Data:** QR Code `WRQR-TEST-WARGA-A01`.
- **Lokasi Menu:** `ScanQrPage`.

**Langkah pengujian:**
1. Arahkan kamera scanner Petugas A ke QR Code `WRQR-TEST-WARGA-A01`.

**Expected Result:**
- Backend memvalidasi QR (`200 OK`) dan menampilkan detail `Warga A (WR Aktif Bae)` (kode WR, alamat, status pengambilan hari ini) tanpa mengekspos NIK.

**Backend Verification:** `POST /api/mobile/petugas/scan-qr` `{ "qr_code": "WRQR-TEST-WARGA-A01" }` â†’ `200 OK` (`tipe_target: "warga"`).

**Postcondition / Cleanup:** Lanjutkan langsung ke `TC-PTG-AMB-01` untuk mencatat pengambilan.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-03 â€” Scan QR Code Tidak Valid / Palsu
- **Prioritas:** High
- **Jenis pengujian:** Negative
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Tampilkan **QR #5 (`INVALID-QR-999999`)** pada `qr-test-sheet.html`.
- **Test Data:** `INVALID-QR-999999`.
- **Lokasi Menu:** `ScanQrPage`.

**Langkah pengujian:**
1. Arahkan kamera ke QR Code `INVALID-QR-999999`.

**Expected Result:**
- Aplikasi menampilkan pesan error yang jelas (*QR Code tidak dikenali / tidak ditemukan*) dan memungkinkan petugas memindai ulang tanpa crash.

**Backend Verification:** `POST /api/mobile/petugas/scan-qr` â†’ `404 Not Found`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-04 â€” Scan QR Code Milik Wilayah Lain (Cross-Wilayah)
- **Prioritas:** Critical
- **Jenis pengujian:** Security
- **Role:** `qa_petugas_a` (Bae)
- **Platform:** Flutter Petugas
- **Precondition:** Tampilkan **QR #2 (`WRQR-TEST-DAWE-0001`)** dan **QR #4 (`TPSQR-TEST-DAWE-01`)** (keduanya di Kec. Dawe).
- **Test Data:** `WRQR-TEST-DAWE-0001`, `TPSQR-TEST-DAWE-01`.
- **Lokasi Menu:** `ScanQrPage`.

**Langkah pengujian:**
1. Sebagai Petugas A (Bae), scan QR `WRQR-TEST-DAWE-0001`.
2. Ulangi dengan scan QR `TPSQR-TEST-DAWE-01`.

**Expected Result:**
- Keduanya ditolak oleh backend dengan pesan bahwa target berada di luar wilayah penugasan (`403 Forbidden`).

**Backend Verification:** `POST /api/mobile/petugas/scan-qr` â†’ `403 Forbidden`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-05 â€” Scan QR Berulang Setelah Pengambilan Hari Ini Tercatat
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Jalankan setelah `TC-PTG-AMB-01` mencatat pengambilan `WR-QA-BAE-0001` untuk hari ini.
- **Test Data:** QR Code `WRQR-TEST-WARGA-A01`.
- **Lokasi Menu:** `ScanQrPage`.

**Langkah pengujian:**
1. Scan kembali `WRQR-TEST-WARGA-A01` pada hari yang sama.

**Expected Result:**
- Aplikasi menginformasikan bahwa pengambilan untuk warga ini pada hari ini **sudah tercatat** (`sudah_diambil_hari_ini: true`), mencegah duplikasi.

**Backend Verification:** `POST /api/mobile/petugas/scan-qr` mengembalikan status sudah diambil; jika tetap submit `POST /petugas/pengambilan-sampah` ditolak `409 Conflict`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-QR-06 â€” Penolakan Permission Kamera & Kondisi Kamera Tidak Tersedia
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Cabut izin kamera aplikasi di Pengaturan Android (atau pilih *Deny* saat prompt pertama kali).
- **Test Data:** Permission kamera = Denied.
- **Lokasi Menu:** `ScanQrPage`.

**Langkah pengujian:**
1. Tolak permission kamera saat membuka halaman Scan QR.
2. Amati tampilan UI (pesan panduan izin kamera / tombol buka pengaturan).
3. Berikan izin kembali dan pastikan kamera langsung aktif tanpa crash.

**Expected Result:**
- Aplikasi menangani penolakan kamera secara elegan (tidak black screen permanen atau force close).

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Aktifkan kembali izin kamera.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## E. Pencatatan Pengambilan Sampah

### TC-PTG-AMB-01 â€” Catat Pengambilan Sampah Berhasil (Via QR Scan)
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `WR-QA-BAE-0001` belum diambil hari ini; hasil scan `TC-PTG-QR-02` tampil.
- **Test Data:** Target `WR-QA-BAE-0001`, Volume `normal`, Catatan `Sampah rumah tangga terpilah rapi`, Metode `qr_scan`.
- **Lokasi Menu:** Form Catat Pengambilan Sampah (setelah scan QR atau dari `RuteWargaPage`).

**Langkah pengujian:**
1. Pilih Volume Sampah `Normal`.
2. Isi catatan `Sampah rumah tangga terpilah rapi`.
3. Klik **Simpan Pengambilan**.

**Expected Result:**
- Pengambilan berhasil dicatat (`201 Created`) dengan pesan konfirmasi.
- Status `Warga A` pada `RuteWargaPage` langsung berubah menjadi **Sudah Diambil Hari Ini**.

**Backend Verification:**
- Endpoint: `POST /api/mobile/petugas/pengambilan-sampah` â†’ `201 Created`.
- SQL read-only: `SELECT target_key, tanggal_pengambilan, volume_sampah, metode_verifikasi, status_pengambilan FROM pengambilan_sampahs ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Lanjutkan cek sinkronisasi di `TC-PTG-AMB-05`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-AMB-02 â€” Validasi Data Pengambilan Sampah (Volume Tidak Valid / Tanpa Target)
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas / API
- **Precondition:** Token `qa_petugas_a` aktif.
- **Test Data:** Kirim tanpa `wajib_retribusi_id` & tanpa `tps_id`, atau `volume_sampah: "tidak_valid"`.
- **Lokasi Menu:** Postman / form pengambilan.

**Langkah pengujian:**
1. Kirim `POST /api/mobile/petugas/pengambilan-sampah` dengan `volume_sampah = "tidak_valid"`.
2. Kirim tanpa target ID.

**Expected Result:**
- Ditolak dengan `422 Unprocessable Entity` beserta pesan validasi field.

**Backend Verification:** Validasi `volume_sampah` (`in:sedikit,normal,penuh,sangat_penuh`) dan wajib salah satu `wajib_retribusi_id` / `tps_id`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-AMB-03 â€” Upload Bukti Foto Pengambilan Sampah (TPS)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `TPS-BAE-001` belum dicatat pengambilannya hari ini. Siapkan 1 foto `.jpg`/`.png` < 5MB.
- **Test Data:** Target `TPS-BAE-001`, Volume `penuh`, Catatan `Bak TPS penuh, sudah diangkut armada`, Foto bukti valid.
- **Lokasi Menu:** Scan QR `TPSQR-TEST-BAE-001` â†’ Form Catat Pengambilan.

**Langkah pengujian:**
1. Pilih target `TPS 3R Dersalam Bae` (via Scan QR atau Rute TPS).
2. Pilih Volume `Penuh`, isi catatan, dan lampirkan 1 foto bukti valid.
3. Klik **Simpan Pengambilan**.

**Expected Result:**
- Pengambilan TPS tersimpan (`201 Created`) beserta `foto_bukti` pada `storage/app/public/pengambilan_sampah/`.
- Foto bukti dapat dilihat pada halaman Web Admin `/admin/pengambilan`.

**Backend Verification:** `SELECT tipe_target, foto_bukti FROM pengambilan_sampahs WHERE tipe_target = 'tps' ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-AMB-04 â€” Pencegahan Pencatatan Pengambilan Ganda pada Hari yang Sama
- **Prioritas:** Critical
- **Jenis pengujian:** Negative
- **Role:** `qa_petugas_a` (atau `qa_petugas_c` di wilayah sama)
- **Platform:** Flutter Petugas / API
- **Precondition:** `WR-QA-BAE-0001` sudah dicatat hari ini pada `TC-PTG-AMB-01`.
- **Test Data:** Target `WR-QA-BAE-0001` pada tanggal hari yang sama.
- **Lokasi Menu:** `RuteWargaPage` / Postman `POST /api/mobile/petugas/pengambilan-sampah`.

**Langkah pengujian:**
1. Coba catat ulang pengambilan untuk `WR-QA-BAE-0001` di hari yang sama (baik memakai Petugas A maupun Petugas C).

**Expected Result:**
- Backend menolak dengan **`409 Conflict`** (*Pengambilan sampah untuk target ini hari ini sudah tercatat*) berkat unique constraint `(target_key, tanggal_pengambilan)`.

**Backend Verification:** `SELECT COUNT(*) FROM pengambilan_sampahs WHERE target_key = 'warga:1' AND date(tanggal_pengambilan) = date('now');` â†’ `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-AMB-05 â€” Sinkronisasi Riwayat Pengambilan ke Aplikasi Warga & Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Positive (Integrasi)
- **Role:** `qa_warga_a` + `qa_admindinas`
- **Platform:** Flutter Warga + Web Admin
- **Precondition:** `TC-PTG-AMB-01` (WR) dan `TC-PTG-AMB-03` (TPS) baru selesai.
- **Test Data:** Riwayat hari ini.
- **Lokasi Menu:** Flutter Warga Beranda & Web Admin `/admin/pengambilan`.

**Langkah pengujian:**
1. Di Flutter Warga (`qa_warga_a`), refresh Beranda â†’ pastikan status hari ini sudah terambil dan catatan `Sampah rumah tangga terpilah rapi` muncul di riwayat.
2. Di Web Admin (`/admin/pengambilan`), pastikan entri WR dan entri TPS (beserta link foto bukti) tampil lengkap.

**Expected Result:**
- Data sinkron 100% di ketiga platform (Petugas, Warga, Admin).

**Backend Verification:** Tabel `pengambilan_sampahs` memiliki 2 entri hari ini (1 `warga`, 1 `tps`).

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

## F. Rekap dan Setoran Petugas

### TC-PTG-STR-01 â€” Melihat Total Pembayaran Tunai & Rincian Transaksi Belum Disetor
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Petugas A memiliki minimal 2 transaksi tunai belum setor (`BYR-QA-KEMARIN-0003` kemarin Rp 15.000 + transaksi tunai hari ini dari `TC-PTG-BYR-01` Rp 15.000 = total Rp 30.000).
- **Test Data:** Halaman Rekap Setoran `qa_petugas_a`.
- **Lokasi Menu:** Tab **Setoran / Rekap** (`RekapSetoranPage`).

**Langkah pengujian:**
1. Buka tab **Setoran / Rekap**.
2. Periksa total nominal yang harus disetorkan (`Rp 30.000`), jumlah transaksi (`2`), dan daftar rincian setiap pembayaran (perbaikan audit A7 & D4).

**Expected Result:**
- Total nominal dan daftar rincian tampil lengkap, termasuk penanda untuk transaksi dari hari sebelumnya (`transaksi_hari_sebelumnya`).

**Backend Verification:** `GET /api/mobile/petugas/setoran/rekap` â†’ `200 OK`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-02 â€” Memastikan Transaksi Offline Kemarin Tetap Muncul di Rekap Setoran
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (Regression Bug D4)
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `BYR-QA-KEMARIN-0003` memiliki `waktu_bayar` kemarin dan `is_setor = false`.
- **Test Data:** `BYR-QA-KEMARIN-0003`.
- **Lokasi Menu:** `RekapSetoranPage`.

**Langkah pengujian:**
1. Pastikan tanpa memilih filter khusus, `BYR-QA-KEMARIN-0003` tetap tampil di daftar rincian belum disetor (tidak terpotong filter `Carbon::today()`).

**Expected Result:**
- Transaksi dari hari sebelumnya tetap dapat dilihat dan diajukan setoran oleh petugas.

**Backend Verification:** `GET /api/mobile/petugas/setoran/rekap` mengembalikan `BYR-QA-KEMARIN-0003` dalam `rincian`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-03 â€” Filter Tanggal pada Halaman Rekap Setoran
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Ada transaksi tunai kemarin dan hari ini.
- **Test Data:** Filter rentang tanggal **Hari Ini saja**, lalu reset ke **Semua**.
- **Lokasi Menu:** `RekapSetoranPage` â†’ filter tanggal.

**Langkah pengujian:**
1. Pilih filter tanggal `tanggal_dari = hari ini` & `tanggal_sampai = hari ini`.
2. Amati daftar rincian hanya menampilkan transaksi hari ini (Rp 15.000).
3. Reset filter agar seluruh transaksi belum setor kembali terlihat (Rp 30.000).

**Expected Result:**
- Filter tanggal bekerja akurat dan total nominal diperbarui sesuai rentang tanggal.

**Backend Verification:** `GET /api/mobile/petugas/setoran/rekap?tanggal_dari=YYYY-MM-DD&tanggal_sampai=YYYY-MM-DD` â†’ `200 OK`.

**Postcondition / Cleanup:** Reset filter ke semua.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-04 â€” Submit Setoran & Melihat Status Menunggu
- **Prioritas:** Critical
- **Jenis pengujian:** Positive
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** Terdapat minimal 1 pembayaran tunai belum setor.
- **Test Data:** Total nominal belum setor.
- **Lokasi Menu:** `RekapSetoranPage` â†’ tombol **Ajukan Setoran**.

**Langkah pengujian:**
1. Klik **Ajukan Setoran** dan konfirmasi.
2. Amati pesan sukses, total belum setor menjadi `Rp 0`, dan 1 baris baru muncul di **Riwayat Setoran** dengan status **Menunggu**.

**Expected Result:**
- Setoran baru tercipta (`status_setoran = 'menunggu'`), seluruh transaksi terkait terkunci (`is_setor = true`, `active_pembayaran_id = pembayaran_id`).

**Backend Verification:**
- Endpoint: `POST /api/mobile/petugas/setoran/submit` â†’ `201 Created`.
- SQL read-only: `SELECT nomor_setoran, total_setoran, status_setoran FROM setorans ORDER BY id DESC LIMIT 1;`

**Postcondition / Cleanup:** Lanjutkan pengujian tolak â†’ setor ulang pada `TC-STR-03` & `TC-PTG-STR-05`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-05 â€” Setoran Ditolak Bendahara & Pengajuan Ulang dari Flutter Petugas
- **Prioritas:** Critical
- **Jenis pengujian:** Positive (Regression Bug D4)
- **Role:** `qa_bendahara` (Web Admin) + `qa_petugas_a` (Flutter)
- **Platform:** Web Admin + Flutter Petugas
- **Precondition:** Setoran dari `TC-PTG-STR-04` telah **ditolak** oleh Bendahara (`TC-STR-03`).
- **Test Data:** Setoran yang ditolak.
- **Lokasi Menu:** `RekapSetoranPage`.

**Langkah pengujian:**
1. Di aplikasi Petugas A, pull-to-refresh halaman **Rekap Setoran**.
2. Periksa **Riwayat Setoran**: setoran sebelumnya tampil berstatus **Ditolak** beserta catatan bendahara.
3. Periksa bagian **Belum Disetor**: transaksi-transaksi tersebut **kembali muncul** dengan total nominal utuh.
4. Klik **Ajukan Setoran** ulang.

**Expected Result:**
- Pengajuan ulang berhasil (`201 Created`) tanpa error duplikasi; setoran baru berstatus **Menunggu**, sementara histori setoran ditolak tetap tersimpan.

**Backend Verification:** `POST /api/mobile/petugas/setoran/submit` â†’ `201 Created`.

**Postcondition / Cleanup:** Dapat disetujui oleh Bendahara (`TC-STR-04`).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-06 â€” Penolakan Submit Setoran Saat Tidak Ada Transaksi Belum Disetor
- **Prioritas:** Medium
- **Jenis pengujian:** Negative
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas / API
- **Precondition:** Total belum disetor = `Rp 0`.
- **Test Data:** Submit setoran kosong.
- **Lokasi Menu:** `RekapSetoranPage` / Postman `POST /api/mobile/petugas/setoran/submit`.

**Langkah pengujian:**
1. Pastikan tombol Ajukan Setoran nonaktif atau bila dipanggil via API saat total Rp 0, amati responsnya.

**Expected Result:**
- Backend menolak dengan `422 Unprocessable Entity` (*Tidak ada transaksi tunai yang perlu disetorkan*). Tidak terbentuk setoran Rp 0.

**Backend Verification:** `POST /api/mobile/petugas/setoran/submit` â†’ `422 Unprocessable Entity`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-PTG-STR-07 â€” Memastikan Pembayaran Online Midtrans Tidak Masuk Rekap Setoran Petugas
- **Prioritas:** Critical
- **Jenis pengujian:** Positive / Financial Integrity
- **Role:** `qa_petugas_a`
- **Platform:** Flutter Petugas
- **Precondition:** `WR-QA-BAE-0001` (wilayah Bae milik Petugas A) memiliki pembayaran online Midtrans `BYR-QA-202607-0002` (`midtrans_qris`).
- **Test Data:** Rekap Setoran `qa_petugas_a`.
- **Lokasi Menu:** `RekapSetoranPage`.

**Langkah pengujian:**
1. Periksa seluruh daftar rincian pembayaran belum setor dan riwayat setoran Petugas A.

**Expected Result:**
- `BYR-QA-202607-0002` (`midtrans_qris`) **tidak pernah muncul** dalam total uang tunai maupun rincian setoran Petugas A.

**Backend Verification:** Query rekap setoran memfilter ketat `metode_pembayaran = 'tunai'`, `user_id = petugas_id`, `status_pembayaran = 'valid'`, `is_setor = false`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
