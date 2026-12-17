# 12 — Pengujian UI, UX, dan Edge Cases

Dokumen ini mencakup **12 test case terstruktur** yang memverifikasi seluruh **25+ kondisi UI/UX, ketahanan jaringan, izin perangkat, responsivitas, dan kejujuran tampilan** pada Web Admin dan Flutter Mobile (`Warga` & `Petugas`).

---

### TC-UIX-01 — Ketahanan Kondisi Jaringan (Lambat, Offline, Backend Down, DB Down)
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a`, `qa_petugas_a`, `qa_superadmin`
- **Platform:** Flutter Mobile + Web Admin
- **Precondition:** Gunakan Network Throttling Emulator (*EDGE/3G*), Airplane Mode, matikan `php artisan serve`, dan (khusus testing DB) hentikan sementara service MySQL / ubah sementara nama file DB testing.
- **Test Data:** Halaman Beranda Warga, Daftar Tagihan Petugas, Login Web Admin.
- **Lokasi Menu:** Seluruh halaman utama.

**Langkah pengujian:**
1. **Internet Lambat:** Aktifkan throttle lambat di Emulator → muat Beranda Warga & Tagihan Petugas → pastikan loading indicator tampil dan tidak freeze/ANR.
2. **Tidak Ada Internet:** Aktifkan Airplane Mode → refresh Beranda Warga → pastikan muncul pesan khusus kondisi offline (bukan pesan "Server Error 500") disertai tombol **Coba Lagi**.
3. **Backend Tidak Tersedia:** Matikan `php artisan serve` saat Wi-Fi tetap nyala → refresh aplikasi → pastikan tampil pesan tidak dapat terhubung ke server tanpa crash.
4. **Database Tidak Tersedia (Testing Only):** Saat `APP_DEBUG=false`, hentikan sementara koneksi DB testing lalu akses API/Web → pastikan merespons `500` aman tanpa mengekspos password/path DB.

**Expected Result:**
- Pengguna selalu dapat membedakan kondisi **offline** vs **kegagalan server**, aplikasi tidak pernah crash, dan tidak membocorkan pesan teknis internal.

**Backend Verification:** Tidak ada raw stack trace saat `APP_DEBUG=false`.

**Postcondition / Cleanup:** Nyalakan kembali seluruh layanan (Wi-Fi, Laravel, DB).
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-02 — Kondisi Data Kosong (Empty State) & Data Jumlah Banyak (Scroll / Pagination)
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_baru01` (belum ada tagihan/riwayat) & `qa_superadmin`
- **Platform:** Flutter Mobile + Web Admin
- **Precondition:** Akun baru tanpa tagihan/riwayat, serta halaman Web Admin yang memakai pagination (misal `Jenis Retribusi`, `Tagihan`, `Audit Log`).
- **Test Data:** Empty state tab Tagihan/Riwayat & pagination Web Admin.
- **Lokasi Menu:** Flutter Tab Tagihan/Riwayat/Pengambilan + Web Admin tabel dengan pagination.

**Langkah pengujian:**
1. Login `qa_warga_baru01` (belum WR aktif / 0 tagihan / 0 riwayat) → buka tab Tagihan & Riwayat → periksa tampilan **Empty State** (ikon + teks jelas, bukan layar putih kosong atau spinner abadi).
2. Di Flutter Petugas, gunakan pencarian yang tidak cocok (`ZZZZ`) → periksa empty state.
3. Di Web Admin, tambahkan/periksa daftar dengan >15 baris (misal Audit Log atau Desa/Tagihan) → pastikan pagination berjalan mulus dan halaman tetap responsif saat scroll cepat.

**Expected Result:**
- Empty state informatif tampil di semua daftar kosong; daftar data banyak tetap mulus tanpa lag/overflow.

**Backend Verification:** Pagination query tidak memicu error N+1 fatal.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-03 — Input Sangat Panjang & Karakter Khusus (Nama, Alamat, Catatan)
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case / Security (XSS Check)
- **Role:** `qa_admindinas`, `qa_warga_a`, `qa_petugas_a`
- **Platform:** Web Admin + Flutter Mobile
- **Precondition:** Login di Web Admin & Flutter.
- **Test Data:**
  - Nama/Alamat karakter khusus: `Budi O'Connor & Putra "Kudus" — Jl. S. Parman No. 10/A (RT 01)`
  - Payload XSS uji: `<script>alert('xss')</script>` pada catatan/alamat.
  - String sangat panjang: 300 karakter pada input nama/catatan.
- **Lokasi Menu:** Form Wilayah/TPS/WR Web Admin & Form Pengajuan/Catatan Pengambilan Flutter.

**Langkah pengujian:**
1. Masukkan string dengan tanda kutip tunggal `'`, ganda `"`, `&`, dan strip `—` pada alamat/catatan → simpan dan tampilkan kembali di Web Admin & Flutter.
2. Masukkan `<script>alert('xss')</script>` pada catatan pengambilan atau nama usaha → simpan dan buka kembali halaman di Web Admin.
3. Masukkan 300+ karakter pada kolom nama/judul → periksa batas validasi (`max:255`) dan tampilan tabel/kartu.

**Expected Result:**
- Karakter khusus tersimpan dan tampil normal tanpa merusak JSON atau SQL.
- Tag `<script>` dirender sebagai teks biasa (Blade auto-escape `{{ }}`), **tidak** mengeksekusi alert JavaScript!
- Input melebihi batas ditolak validasi (`422`) dan teks panjang tidak merusak layout (memakai ellipsis/wrap).

**Backend Verification:** Validasi `max:...` aktif; Blade tidak memakai `{!! !!}` pada input user.

**Postcondition / Cleanup:** Hapus/kembalikan data uji karakter khusus bila perlu.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-04 — Loading State, Error State, Empty State & Retry Action di Seluruh Halaman Utama
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`, `qa_petugas_a`
- **Platform:** Flutter Warga & Petugas
- **Precondition:** Aplikasi berjalan di Emulator/HP.
- **Test Data:** Halaman: Beranda Warga, Tagihan Warga, Riwayat Pembayaran, Pengajuan, Dashboard Petugas, Rute TPS, Rute Warga, Rekap Setoran.
- **Lokasi Menu:** Seluruh tab utama Warga & Petugas.

**Langkah pengujian:**
1. Buka setiap halaman di atas pada kondisi normal → amati transisi Loading → Konten.
2. Buka setiap halaman di atas saat server mati → amati Error State + tombol **Coba Lagi**.
3. Nyalakan server lalu tekan **Coba Lagi** → pastikan langsung pulih.

**Expected Result:**
- Tidak ada halaman yang macet di loading spinner selamanya maupun menampilkan layar merah (*Red Screen of Death*).

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Pastikan server tetap menyala.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-05 — Pencegahan Double-Tap / Tombol Ditekan Berulang Kali
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a`, `qa_petugas_a`, `qa_admindinas`
- **Platform:** Flutter Mobile + Web Admin
- **Precondition:** Siapkan aksi submit: Login, Bayar Tunai, Ajukan Setoran, Simpan Pengambilan, Simpan Form Web Admin.
- **Test Data:** Ketuk cepat tombol submit 3–5 kali dalam 1 detik.
- **Lokasi Menu:** Tombol aksi utama di Flutter & Web Admin.

**Langkah pengujian:**
1. Ketuk tombol **Login** 3x cepat.
2. Ketuk tombol **Konfirmasi Bayar Tunai** 3x cepat pada tagihan baru.
3. Ketuk tombol **Ajukan Setoran** 3x cepat.
4. Ketuk tombol **Simpan Pengambilan** 3x cepat.

**Expected Result:**
- Tombol menonaktifkan diri / menampilkan loading indicator selama proses berlangsung (`isLoading = true`).
- Bahkan jika request sempat terkirim lebih dari sekali, backend mencegah transaksi/setoran/pengambilan ganda (idempotency & DB lock).

**Backend Verification:** Tidak ada baris duplikat pada `pembayarans`, `setorans`, maupun `pengambilan_sampahs`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-06 — Pull-to-Refresh, Navigasi Back & Perpindahan Tab (`IndexedStack`)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a` & `qa_petugas_a`
- **Platform:** Flutter Mobile
- **Precondition:** Login sebagai Warga lalu Petugas.
- **Test Data:** Seluruh tab Bottom Navigation Bar & alur Login ↔ Register.
- **Lokasi Menu:** `WargaMainLayout`, `PetugasMainLayout`, `LoginScreen`, `RegisterScreen`.

**Langkah pengujian:**
1. Di halaman Login, buka Register lalu tekan Back / tombol "Sudah punya akun" berulang 5 kali → pastikan stack navigasi bersih (tekan Back di Login keluar aplikasi, bukan membuka Register/Login bertumpuk — perbaikan audit E5).
2. Setelah login, scroll ke bawah pada tab Tagihan, pindah ke tab Profil, lalu kembali ke tab Tagihan → pastikan state/posisi tab terjaga dengan `IndexedStack` tanpa reload penuh berkedip.
3. Lakukan pull-to-refresh pada Beranda, Tagihan, Rute TPS, dan Rekap Setoran → data terbarui mulus.

**Expected Result:**
- Navigasi back konsisten, tidak ada memory leak stack ganda, dan pull-to-refresh bekerja di semua layar daftar.

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-07 — Aplikasi Ditutup Paksa (*Force Close*) & Dibuka Kembali
- **Prioritas:** High
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a` & `qa_petugas_a`
- **Platform:** Flutter Mobile
- **Precondition:** Sedang login pada halaman tengah aplikasi (misal Tagihan atau setelah mencatat transaksi offline).
- **Test Data:** Force Stop dari App Info Android atau swipe away dari Recent Apps.
- **Lokasi Menu:** Android System → Buka ulang app.

**Langkah pengujian:**
1. Tutup paksa aplikasi saat login sebagai Warga → buka kembali → pastikan auto-login lancar ke Beranda Warga.
2. Tutup paksa aplikasi saat login sebagai Petugas dengan 1 transaksi offline pending → buka kembali → pastikan auto-login (atau sesi lokal aman) dan transaksi pending SQLite masih utuh.

**Expected Result:**
- Aplikasi pulih bersih tanpa crash dan tanpa kehilangan token secure storage maupun data SQLite.

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-08 — Penolakan Permission Perangkat (Kamera, Lokasi, Notifikasi)
- **Prioritas:** Medium
- **Jenis pengujian:** Edge Case
- **Role:** `qa_warga_a`, `qa_petugas_a`
- **Platform:** Flutter Mobile (Android)
- **Precondition:** Cabut seluruh izin (*Camera*, *Location*, *Notifications*) lewat Settings → Apps → Retribusi Kudus → Permissions.
- **Test Data:** Tolak setiap dialog izin (*Don't allow*).
- **Lokasi Menu:** `ScanQrPage` (Kamera), `PengajuanScreen` Peta (Lokasi), Awal aplikasi (Notifikasi).

**Langkah pengujian:**
1. **Kamera ditolak:** Buka `ScanQrPage` → pastikan muncul panduan/pesan izin kamera yang jelas tanpa crash.
2. **Lokasi ditolak:** Buka `PengajuanScreen` step peta → pastikan peta tetap dapat dipilih manual (default koordinat Kudus) atau tampil pesan meminta izin lokasi tanpa crash.
3. **Notifikasi ditolak:** Tolak izin notifikasi Android 13+ → pastikan seluruh fitur inti aplikasi tetap berjalan 100% normal.

**Expected Result:**
- Penolakan izin perangkat tidak pernah menyebabkan crash maupun memblokir fitur lain.

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Aktifkan kembali izin kamera & lokasi untuk penggunaan normal.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-09 — Responsivitas Ukuran Layar, Keyboard Menutupi Form & Text Overflow
- **Prioritas:** Medium
- **Jenis pengujian:** Visual / UX
- **Role:** `qa_warga_a`, `qa_petugas_a`, `qa_superadmin`
- **Platform:** Flutter Mobile + Web Admin
- **Precondition:** Uji pada layar kecil (~5.0" / 360x640, font scale 1.2x) dan layar besar (~6.7" / 412x915) di Flutter, serta viewport desktop (`1366x768`) & tablet/mobile (`390x844`) di Web Admin.
- **Test Data:** Halaman Login, Register, Pengajuan WR, Beranda, Detail Tagihan, Settings, dan seluruh tabel Web Admin.
- **Lokasi Menu:** Seluruh halaman form dan daftar.

**Langkah pengujian:**
1. Buka form Login, Register, Pengajuan WR, dan Ganti Password lalu fokus ke input terbawah sehingga keyboard virtual muncul → pastikan layar dapat di-scroll dan tombol Submit tetap dapat dijangkau (tidak tertutup keyboard).
2. Periksa setiap layar pada ukuran kecil & font diperbesar: cari garis kuning-hitam **`BOTTOM OVERFLOWED` / `RIGHT OVERFLOWED`** di debug build Flutter.
3. Di Web Admin, kecilkan lebar jendela browser → pastikan tabel dapat di-scroll horizontal (`table-responsive`) dan sidebar tidak merusak layout.

**Expected Result:**
- Nol *RenderFlex overflow* di Flutter, keyboard tidak menutupi tombol submit, dan tampilan Web Admin tetap rapi di berbagai resolusi.

**Backend Verification:** Tidak ada.

**Postcondition / Cleanup:** Kembalikan ukuran font ke default.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-10 — Konsistensi Pesan Validasi Bahasa Indonesia & Bebas Error Teknis
- **Prioritas:** Medium
- **Jenis pengujian:** UX
- **Role:** Semua role
- **Platform:** Web Admin + Flutter Mobile
- **Precondition:** Uji input tidak valid pada Login, Register, Pengajuan, Ganti Password, Form Master Admin.
- **Test Data:** Field wajib dikosongkan / format salah.
- **Lokasi Menu:** Seluruh form input.

**Langkah pengujian:**
1. Picu error validasi pada 5 form berbeda (Register, Pengajuan, Ganti Password, Tambah Tarif, Tambah Wilayah).
2. Periksa keterbacaan pesan error pada UI.

**Expected Result:**
- Pesan validasi konsisten, jelas menunjukkan kolom bermasalah, dalam Bahasa Indonesia yang mudah dipahami, tanpa memunculkan JSON mentah atau nama class Exception.

**Backend Verification:** Error response mengikuti struktur `{ success: false, message, errors }`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-11 — Audit Visual: Nol Placeholder, Nol Data Dummy & Nol Tombol Mati
- **Prioritas:** High
- **Jenis pengujian:** Positive (Regression Audit E4)
- **Role:** `qa_warga_a`, `qa_petugas_a`
- **Platform:** Flutter Warga & Petugas
- **Precondition:** Login sebagai Warga A lalu Petugas A.
- **Test Data:** Seluruh layar pada aplikasi Flutter.
- **Lokasi Menu:** Beranda, Tagihan, Detail Tagihan, QR Code, Rute TPS, Rute Warga, Rekap Setoran, Profil, Pengaturan, Help Center.

**Langkah pengujian:**
1. Periksa halaman pembayaran Tagihan Warga: pastikan **tidak ada** tombol "Simulasi Bayar / Demo PKL".
2. Periksa halaman Rute Warga / Scan QR Petugas: pastikan **tidak ada** daftar warga dummy hardcoded ("Budi Santoso", dll.).
3. Periksa Beranda & Profil: pastikan **tidak ada** foto sampel Unsplash maupun `Map.toString()` (`{id: 1, desa: ...}`).
4. Periksa Help Center: pastikan **tidak ada** nomor WA dummy `081234567890`.
5. Tekan setiap tombol aktif yang terlihat di UI untuk memastikan semuanya memiliki fungsi nyata.

**Expected Result:**
- 100% bebas data dummy, placeholder menyesatkan, dan tombol tanpa fungsi.

**Backend Verification:** Terkonfirmasi juga oleh unit test `retribusikudusapp/test/app_logic_test.dart`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-UIX-12 — Pemeriksaan Console JavaScript & Broken Asset pada Seluruh Halaman Web Admin
- **Prioritas:** Medium
- **Jenis pengujian:** Visual / Frontend
- **Role:** `qa_superadmin`
- **Platform:** Web Admin
- **Precondition:** Buka Browser DevTools tab **Console** dan **Network**.
- **Test Data:** Kunjungi seluruh 15 halaman menu sidebar Web Admin.
- **Lokasi Menu:** Dashboard, Wilayah, Jenis Retribusi, Tarif, Master TPS, Wajib Retribusi, Pengajuan (+ halaman Edit/Review), Tagihan, Pembayaran, Setoran, Kelola Petugas (+ Edit), Monitoring Pengambilan, Laporan, Audit Log, Pengguna, Role & Hak Akses, Banner.

**Langkah pengujian:**
1. Kunjungi setiap menu satu per satu sambil memantau tab **Console** dan **Network** DevTools.
2. Pastikan tidak ada error merah JavaScript (`Uncaught SyntaxError` / `ReferenceError` — perbaikan audit D8) dan tidak ada request CSS/JS/gambar yang mengembalikan `404` atau `500`.

**Expected Result:**
- Seluruh halaman Web Admin termuat bersih (`200 OK`), 0 error JS console, dan 0 broken assets.

**Backend Verification:** Tidak ada error baru di `storage/logs/laravel.log`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked


---

### TC-UIX-13 — Regression Test OBS-006: Bebas Horizontal Overflow pada Halaman Laporan & Layout Web Admin
- **Prioritas:** High
- **Jenis pengujian:** Visual / Regression
- **Role:** `qa_superadmin` / `qa_bendahara`
- **Platform:** Web Admin (Desktop `1280x720`, `1366x768`, `1920x1080` & Mobile `390x844`)
- **Precondition:** Login ke Web Admin.
- **Test Data:** Halaman `/admin/laporan`, `/admin/dashboard`, `/admin/pengajuan`, `/admin/tagihan`, `/admin/broadcast`.
- **Lokasi Menu:** Seluruh halaman Web Admin khususnya **Laporan Keuangan** (`/admin/laporan`).

**Langkah pengujian:**
1. Buka `/admin/laporan` pada desktop (`1280px` dan `1366px`) dan buka DevTools Console, jalankan `document.documentElement.scrollWidth <= window.innerWidth`.
2. Pastikan sidebar kiri tampil utuh (tidak terpotong) dan tidak muncul scrollbar horizontal pada `body` / halaman utama.
3. Perkecil viewport ke mobile (`390px`) → pastikan hanya container `.table-wrap` yang dapat di-scroll horizontal, sedangkan header, filter, dan summary tiles tersusun rapi tanpa melebihi lebar layar.

**Expected Result:**
- `scrollWidth <= innerWidth` bernilai `true` pada seluruh viewport; sidebar tidak terpotong; horizontal scroll terbatas hanya di dalam `.table-wrap`.

**Backend Verification:** Cek `public/css/admin-ui.css` memuat `box-sizing: inherit`, `overflow-x: clip`, `.app-main { flex: 1 1 0%; }`, dan `.table-wrap { max-inline-size: 100%; overflow-x: auto; }`.
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
