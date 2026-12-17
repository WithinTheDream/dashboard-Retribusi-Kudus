# 17 — Master Checklist Progres Pengujian (`Testing Progress`)

Gunakan dokumen ini untuk melacak progres eksekusi seluruh **254 Test Case** manual secara terpusat.
Tandai `[x]` setelah test case selesai diuji dan catat status akhirnya (`Passed` / `Failed` / `Blocked`).

---

## Ringkasan Progres per Modul

| Modul / Dokumen | Jumlah TC | Critical | High | Medium | Low | Passed | Failed | Blocked |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| [04_WEB_ADMIN_TESTING.md](./04_WEB_ADMIN_TESTING.md) | 96 | 20 | 46 | 27 | 3 | 0 | 0 | 0 |
| [05_MOBILE_WARGA_TESTING.md](./05_MOBILE_WARGA_TESTING.md) | 43 | 10 | 23 | 10 | 0 | 0 | 0 | 0 |
| [06_MOBILE_PETUGAS_TESTING.md](./06_MOBILE_PETUGAS_TESTING.md) | 39 | 18 | 12 | 9 | 0 | 0 | 0 | 0 |
| [07_OFFLINE_SYNC_TESTING.md](./07_OFFLINE_SYNC_TESTING.md) | 16 | 7 | 7 | 2 | 0 | 0 | 0 | 0 |
| [08_MIDTRANS_TESTING.md](./08_MIDTRANS_TESTING.md) | 12 | 6 | 4 | 2 | 0 | 0 | 0 | 0 |
| [09_FCM_TESTING.md](./09_FCM_TESTING.md) | 9 | 2 | 2 | 5 | 0 | 0 | 0 | 0 |
| [10_END_TO_END_SCENARIOS.md](./10_END_TO_END_SCENARIOS.md) | 9 | 8 | 1 | 0 | 0 | 0 | 0 | 0 |
| [11_API_AND_SECURITY_TESTING.md](./11_API_AND_SECURITY_TESTING.md) | 17 | 12 | 5 | 0 | 0 | 0 | 0 | 0 |
| [12_UI_UX_TESTING.md](./12_UI_UX_TESTING.md) | 13 | 0 | 5 | 8 | 0 | 0 | 0 | 0 |
| **TOTAL KESELURUHAN** | **254** | **83** | **105** | **63** | **3** | **0** | **0** | **0** |

---

## 1. Web Admin (`04_WEB_ADMIN_TESTING.md` — 90 TC)

### A. Authentication (10 TC)
- [ ] `TC-AUTH-01` — Login Berhasil sebagai Super Admin *(Critical)*
- [ ] `TC-AUTH-02` — Login Gagal dengan Password Salah *(High)*
- [ ] `TC-AUTH-03` — Login Gagal dengan Akun Tidak Terdaftar *(Medium)*
- [ ] `TC-AUTH-04` — Validasi Captcha Salah atau Kosong *(High)*
- [ ] `TC-AUTH-05` — Rate Limiting Login Web Admin *(High)*
- [ ] `TC-AUTH-06` — Logout Web Admin & Invalidate Session *(High)*
- [ ] `TC-AUTH-07` — Session Expiry pada Web Admin *(Medium)*
- [ ] `TC-AUTH-08` — Login Setiap Role Web Admin *(Critical)*
- [ ] `TC-AUTH-09` — Percobaan Akses Dashboard & Modul Admin Tanpa Autentikasi *(Critical)*
- [ ] `TC-AUTH-10` — Percobaan Akses Halaman Tanpa Permission (Direct URL) *(Critical)*

### B. Dashboard (5 TC)
- [ ] `TC-DASH-01` — Statistik Wajib Retribusi Aktif & Pengajuan Menunggu *(High)*
- [ ] `TC-DASH-02` — Statistik Tagihan Belum Bayar *(High)*
- [ ] `TC-DASH-03` — Total Pendapatan (Hanya Pembayaran Valid) *(High)*
- [ ] `TC-DASH-04` — Cek Grafik Pendapatan & Pembayaran Terbaru *(Low — Gap UI)*
- [ ] `TC-DASH-05` — Akses Dashboard oleh Role Terbatas *(Medium)*

### C. Master Wilayah (7 TC)
- [ ] `TC-WIL-01` — Tambah Kecamatan Baru *(High)*
- [ ] `TC-WIL-02` — Edit Nama Kecamatan *(Medium)*
- [ ] `TC-WIL-03` — Hapus Kecamatan Tanpa Relasi *(Medium)*
- [ ] `TC-WIL-04` — Pengelolaan Desa *(Low — Gap UI)*
- [ ] `TC-WIL-05` — Validasi Kecamatan Duplikat & Kosong *(Medium)*
- [ ] `TC-WIL-06` — Proteksi Hapus Kecamatan yang Masih Digunakan *(High)*
- [ ] `TC-WIL-07` — Verifikasi Route `/admin/wilayah/{id}` Tanpa Crash 500 *(Medium)*

### D. Jenis Retribusi & Tarif (7 TC)
- [ ] `TC-TARIF-01` — Tambah, Edit, dan Hapus Jenis Retribusi *(High)*
- [ ] `TC-TARIF-02` — Tambah Tarif Baru (`satuan`, `periode`, `is_aktif`) *(Critical)*
- [ ] `TC-TARIF-03` — Edit Tarif & Aktivasi/Penonaktifan *(High)*
- [ ] `TC-TARIF-04` — Validasi Nominal Tarif Negatif/Nol/Non-Numerik *(Medium)*
- [ ] `TC-TARIF-05` — Pagination & Pencarian Jenis Retribusi dan Tarif *(Low)*
- [ ] `TC-TARIF-06` — Proteksi Hapus Jenis Retribusi yang Masih Dipakai *(Medium)*
- [ ] `TC-TARIF-07` — Tarif Aktif & Periode Dipakai Saat Generate Tagihan *(Critical)*

### E. Wajib Retribusi & Pengajuan (10 TC)
- [ ] `TC-WR-01` — Melihat Daftar & Filter Wajib Retribusi *(High)*
- [ ] `TC-WR-02` — Tambah & Ubah WR Manual (Normalisasi RW) *(High)*
- [ ] `TC-WR-03` — Detail WR & Cek Riwayat Tagihan/Pembayaran *(Medium)*
- [ ] `TC-WR-04` — Nonaktifkan Status WR *(Medium)*
- [ ] `TC-WR-05` — Melihat Daftar Pengajuan dari Mobile *(High)*
- [ ] `TC-WR-06` — Preview Dokumen KTP Privat *(Critical)*
- [ ] `TC-WR-07` — Menyetujui Pengajuan & Pembuatan WR Atomik *(Critical)*
- [ ] `TC-WR-08` — Menolak Pengajuan & Histori Pengajuan *(High)*
- [ ] `TC-WR-09` — Pencegahan Duplikasi WR Saat Pengajuan Disetujui Ulang *(High)*
- [ ] `TC-WR-10` — Histori Pengajuan Tampil di Halaman Review Admin *(Medium)*

### F. Tagihan (8 TC)
- [ ] `TC-TAG-01` — Generate Tagihan Manual 1 WR *(Critical)*
- [ ] `TC-TAG-02` — Generate Tagihan Massal dari Web Admin *(Critical)*
- [ ] `TC-TAG-03` — Generate Tagihan Otomatis Melalui Scheduler *(High)*
- [ ] `TC-TAG-04` — Cegah Duplikasi Tagihan Manual Periode Sama *(Critical)*
- [ ] `TC-TAG-05` — Generate Massal Berulang Periode Sama *(High)*
- [ ] `TC-TAG-06` — Edit & Pembatalan Tagihan (`dibatalkan`) *(High)*
- [ ] `TC-TAG-07` — Penanganan WR Tanpa Tarif Aktif Saat Generate Manual *(High)*
- [ ] `TC-TAG-08` — Proteksi Hapus Tagihan Tanpa `tagihan.delete` *(Medium)*

### G. Pembayaran (8 TC)
- [ ] `TC-BYR-01` — Pencatatan Pembayaran Manual Web Admin *(Critical)*
- [ ] `TC-BYR-02` — Pembayaran Tunai Mobile Tampil di Web Admin *(High)*
- [ ] `TC-BYR-03` — Pembayaran Online Midtrans Tampil di Web Admin *(High)*
- [ ] `TC-BYR-04` — Percobaan Bayar Tagihan Sudah Lunas *(Critical)*
- [ ] `TC-BYR-05` — Percobaan Bayar Tagihan Dibatalkan *(Critical)*
- [ ] `TC-BYR-06` — Detail Pembayaran & Konsistensi Nominal *(Medium)*
- [ ] `TC-BYR-07` — Pembatalan / Reversal Pembayaran Beraudit *(Critical)*
- [ ] `TC-BYR-08` — Verifikasi Audit Trail Pembayaran & Pembatalan *(High)*

### H. Setoran Petugas (7 TC)
- [ ] `TC-STR-01` — Melihat Daftar Setoran Masuk & Riwayat *(High)*
- [ ] `TC-STR-02` — Melihat Rincian Pembayaran Setoran *(High)*
- [ ] `TC-STR-03` — Menolak Setoran & Pelepasan Kunci Transaksi *(Critical)*
- [ ] `TC-STR-04` — Pengajuan Ulang & Penyetujuan Setoran *(Critical)*
- [ ] `TC-STR-05` — Verifikasi Transaksi Offline Kemarin di Setoran *(High)*
- [ ] `TC-STR-06` — Pencegahan Verifikasi Ulang Setoran Final *(High)*
- [ ] `TC-STR-07` — Konsistensi Total Uang Setoran vs Pembayaran Tunai Valid *(High)*

### I. Petugas & Penugasan Wilayah (8 TC)
- [ ] `TC-PTG-01` — Membuat Akun Petugas Baru *(High)*
- [ ] `TC-PTG-02` — Mengubah Data Akun Petugas *(Medium)*
- [ ] `TC-PTG-03` — Proteksi Controller Petugas untuk Non-Petugas *(Critical)*
- [ ] `TC-PTG-04` — Penugasan Tingkat Kecamatan (`desa_id = NULL`) *(Critical)*
- [ ] `TC-PTG-05` — Penugasan Desa/RW & Normalisasi RW (`1`, `01`, `001`) *(High)*
- [ ] `TC-PTG-06` — Perubahan Wilayah & Tipe Penugasan Petugas *(High)*
- [ ] `TC-PTG-07` — Hapus Akun Petugas Uji *(Medium)*
- [ ] `TC-PTG-08` — Dropdown Dinamis Kecamatan → Desa Form Penugasan *(Medium)*

### J. TPS, Rute & Pengambilan Sampah (8 TC)
- [ ] `TC-TPS-01` — CRUD Master TPS & Koordinat *(High)*
- [ ] `TC-TPS-02` — Format QR Code TPS & Non-Duplikasi Kode *(Medium)*
- [ ] `TC-TPS-03` — Penugasan Pengambilan vs Penagihan *(High)*
- [ ] `TC-TPS-04` — Pengelolaan Jadwal & Relasi TPS ke Wilayah/WR *(Medium)*
- [ ] `TC-TPS-05` — Monitoring & Filter Riwayat Pengambilan Sampah *(High)*
- [ ] `TC-TPS-06` — Nonaktifkan TPS & Efek pada API Petugas *(Medium)*
- [ ] `TC-TPS-07` — Pengaturan Siklus Global vs Override TPS & RBAC *(High)*
- [ ] `TC-TPS-08` — Verifikasi TPS Auto-Clustering Haversine *(High)*

### K. Pengguna, Role & Permission (7 TC)
- [ ] `TC-USR-01` — Tambah & Edit Pengguna + Sinkronisasi `role`/`role_id` *(High)*
- [ ] `TC-USR-02` — Membuat Custom Role & Mengatur Permission *(High)*
- [ ] `TC-USR-03` — Mengubah Permission Role & Efek Langsung *(High)*
- [ ] `TC-USR-04` — Hapus Custom Role & Proteksi Role Sistem *(High)*
- [ ] `TC-USR-05` — Proteksi Akun Super Admin *(Critical)*
- [ ] `TC-USR-06` — Pencegahan Super Admin Hapus Akun Sendiri *(Medium)*
- [ ] `TC-USR-07` — Matriks Pembatasan Akses per Modul *(High)*

### L. Laporan, Audit Log & Banner (7 TC)
- [ ] `TC-LAP-01` — Filter Laporan Bulanan/Tahunan & Pengecualian Tagihan Batal *(High)*
- [ ] `TC-LAP-02` — Export Laporan CSV *(Medium)*
- [ ] `TC-LAP-03` — Melihat & Memfilter Audit Log *(High)*
- [ ] `TC-LAP-04` — Proteksi Akses Audit Log Tanpa Permission *(Medium)*
- [ ] `TC-LAP-05` — Tambah & Edit Banner Slideshow *(Medium)*
- [ ] `TC-LAP-06` — Aktivasi/Penonaktifan & Sinkronisasi Banner Flutter *(Medium)*
- [ ] `TC-LAP-07` — Hapus Banner & Validasi File Non-Gambar *(Medium)*
- [ ] `TC-WIL-08` — CRUD Desa Lengkap & Proteksi FK Relasi Wilayah *(High)*
- [ ] `TC-LAP-08` — Export Laporan PDF & Konsistensi Nominal CSV/Web *(High)*
- [ ] `TC-SET-01` — Pengaturan Kontak Resmi Help Center & `/app-config` *(Medium)*
- [ ] `TC-BRD-01` — Broadcast FCM Massal: Pratinjau, Pengiriman, Audit Log & RBAC *(High)*

---

## 2. Mobile Warga (`05_MOBILE_WARGA_TESTING.md` — 40 TC)
- [ ] `TC-WRG-AUTH-01` *(Critical)* | [ ] `TC-WRG-AUTH-02` *(High)* | [ ] `TC-WRG-AUTH-03` *(High)* | [ ] `TC-WRG-AUTH-04` *(Critical)*
- [ ] `TC-WRG-AUTH-05` *(High)* | [ ] `TC-WRG-AUTH-06` *(Critical)* | [ ] `TC-WRG-AUTH-07` *(High)* | [ ] `TC-WRG-AUTH-08` *(High)*
- [ ] `TC-WRG-HOME-01` *(Medium)* | [ ] `TC-WRG-HOME-02` *(High)* | [ ] `TC-WRG-HOME-03` *(Medium)* | [ ] `TC-WRG-HOME-04` *(High)* | [ ] `TC-WRG-HOME-05` *(Medium)*
- [ ] `TC-WRG-AJU-01` *(High)* | [ ] `TC-WRG-AJU-02` *(High)* | [ ] `TC-WRG-AJU-03` *(Medium)* | [ ] `TC-WRG-AJU-04` *(Critical)* | [ ] `TC-WRG-AJU-05` *(High)*
- [ ] `TC-WRG-AJU-06` *(Critical)* | [ ] `TC-WRG-AJU-07` *(High)* | [ ] `TC-WRG-AJU-08` *(Critical)* | [ ] `TC-WRG-AJU-09` *(High)* | [ ] `TC-WRG-AJU-10` *(High)*
- [ ] `TC-WRG-TAG-01` *(High)* | [ ] `TC-WRG-TAG-02` *(Medium)* | [ ] `TC-WRG-TAG-03` *(High)* | [ ] `TC-WRG-TAG-04` *(Critical)* | [ ] `TC-WRG-TAG-05` *(High)*
- [ ] `TC-WRG-QR-01` *(Critical)* | [ ] `TC-WRG-QR-02` *(High)* | [ ] `TC-WRG-QR-03` *(High)* | [ ] `TC-WRG-QR-04` *(Medium)* | [ ] `TC-WRG-QR-05` *(High)*
- [ ] `TC-WRG-PROF-01` *(Medium)* | [ ] `TC-WRG-PROF-02` *(High)* | [ ] `TC-WRG-PROF-03` *(Critical)* | [ ] `TC-WRG-PROF-04` *(High)* | [ ] `TC-WRG-PROF-05` *(Medium)* | [ ] `TC-WRG-PROF-06` *(Medium)* | [ ] `TC-WRG-PROF-07` *(High)*
- [ ] `TC-WRG-PROF-08` *(High — Edit Profil)* | [ ] `TC-WRG-AJU-11` *(Critical — Perbaiki Pengajuan)* | [ ] `TC-WRG-PROF-09` *(Medium — Help Center Dinamis)*

---

## 3. Mobile Petugas (`06_MOBILE_PETUGAS_TESTING.md` — 39 TC)
- [ ] `TC-PTG-DASH-01` *(Critical)* | [ ] `TC-PTG-DASH-02` *(Medium)* | [ ] `TC-PTG-DASH-03` *(Medium)* | [ ] `TC-PTG-DASH-04` *(High)* | [ ] `TC-PTG-DASH-05` *(Medium)* | [ ] `TC-PTG-DASH-06` *(Critical)*
- [ ] `TC-PTG-BYR-01` *(Critical)* | [ ] `TC-PTG-BYR-02` *(High)* | [ ] `TC-PTG-BYR-03` *(High)* | [ ] `TC-PTG-BYR-04` *(Critical)* | [ ] `TC-PTG-BYR-05` *(Critical)*
- [ ] `TC-PTG-RUTE-01` *(High)* | [ ] `TC-PTG-RUTE-02` *(Medium)* | [ ] `TC-PTG-RUTE-03` *(High)* | [ ] `TC-PTG-RUTE-04` *(Medium)* | [ ] `TC-PTG-RUTE-05` *(Critical)* | [ ] `TC-PTG-RUTE-06` *(Critical)* | [ ] `TC-PTG-RUTE-07` *(High)* | [ ] `TC-PTG-RUTE-08` *(High)*
- [ ] `TC-PTG-QR-01` *(Critical)* | [ ] `TC-PTG-QR-02` *(Critical)* | [ ] `TC-PTG-QR-03` *(High)* | [ ] `TC-PTG-QR-04` *(Critical)* | [ ] `TC-PTG-QR-05` *(High)* | [ ] `TC-PTG-QR-06` *(Medium)* | [ ] `TC-PTG-QR-07` *(Critical)*
- [ ] `TC-PTG-AMB-01` *(Critical)* | [ ] `TC-PTG-AMB-02` *(Medium)* | [ ] `TC-PTG-AMB-03` *(High)* | [ ] `TC-PTG-AMB-04` *(Critical)* | [ ] `TC-PTG-AMB-05` *(High)* | [ ] `TC-PTG-AMB-06` *(High)*
- [ ] `TC-PTG-STR-01` *(Critical)* | [ ] `TC-PTG-STR-02` *(Critical)* | [ ] `TC-PTG-STR-03` *(Medium)* | [ ] `TC-PTG-STR-04` *(Critical)* | [ ] `TC-PTG-STR-05` *(Critical)* | [ ] `TC-PTG-STR-06` *(Medium)* | [ ] `TC-PTG-STR-07` *(Critical)*

---

## 4. Offline & Sinkronisasi (`07_OFFLINE_SYNC_TESTING.md` — 16 TC)
- [ ] `TC-OFF-01` *(Critical)* | [ ] `TC-OFF-02` *(High)* | [ ] `TC-OFF-03` *(High)* | [ ] `TC-OFF-04` *(Critical)*
- [ ] `TC-OFF-05` *(High)* | [ ] `TC-OFF-06` *(High)* | [ ] `TC-OFF-07` *(Medium)* | [ ] `TC-OFF-08` *(Medium)*
- [ ] `TC-OFF-09` *(High)* | [ ] `TC-OFF-10` *(Critical)* | [ ] `TC-OFF-11` *(Critical)* | [ ] `TC-OFF-12` *(Critical)*
- [ ] `TC-OFF-13` *(Critical)* | [ ] `TC-OFF-14` *(Critical)* | [ ] `TC-OFF-15` *(High)* | [ ] `TC-OFF-16` *(High)*

---

## 5. Midtrans Sandbox (`08_MIDTRANS_TESTING.md` — 12 TC)
- [ ] `TC-MID-01` *(Critical)* | [ ] `TC-MID-02` *(Critical)* | [ ] `TC-MID-03` *(High)* | [ ] `TC-MID-04` *(High)*
- [ ] `TC-MID-05` *(Medium)* | [ ] `TC-MID-06` *(Medium)* | [ ] `TC-MID-07` *(High)* | [ ] `TC-MID-08` *(Critical)*
- [ ] `TC-MID-09` *(Critical)* | [ ] `TC-MID-10` *(Critical)* | [ ] `TC-MID-11` *(High)* | [ ] `TC-MID-12` *(Critical)*

---

## 6. FCM & Notifikasi (`09_FCM_TESTING.md` — 8 TC)
- [ ] `TC-FCM-01` *(High)* | [ ] `TC-FCM-02` *(Medium)* | [ ] `TC-FCM-03` *(Critical)* | [ ] `TC-FCM-04` *(Critical)*
- [ ] `TC-FCM-05` *(High)* | [ ] `TC-FCM-06` *(Medium)* | [ ] `TC-FCM-07` *(Medium)* | [ ] `TC-FCM-08` *(Medium)* | [ ] `TC-FCM-09` *(Medium — Foreground Local Notification)*

---

## 7. End-to-End Lintas Platform (`10_END_TO_END_SCENARIOS.md` — 9 TC)
- [ ] `TC-E2E-01` *(Critical)* | [ ] `TC-E2E-02` *(Critical)* | [ ] `TC-E2E-03` *(Critical)* | [ ] `TC-E2E-04` *(Critical)* | [ ] `TC-E2E-05` *(Critical)*
- [ ] `TC-E2E-06` *(Critical)* | [ ] `TC-E2E-07` *(High)* | [ ] `TC-E2E-08` *(Critical)* | [ ] `TC-E2E-09` *(Critical)*

---

## 8. API & Security (`11_API_AND_SECURITY_TESTING.md` — 17 TC)
- [ ] `TC-SEC-01` *(Critical)* | [ ] `TC-SEC-02` *(Critical)* | [ ] `TC-SEC-03` *(High)* | [ ] `TC-SEC-04` *(Critical)* | [ ] `TC-SEC-05` *(Critical)*
- [ ] `TC-SEC-06` *(High)* | [ ] `TC-SEC-07` *(Critical)* | [ ] `TC-SEC-08` *(Critical)* | [ ] `TC-SEC-09` *(Critical)* | [ ] `TC-SEC-10` *(Critical)*
- [ ] `TC-SEC-11` *(Critical)* | [ ] `TC-SEC-12` *(Critical)* | [ ] `TC-SEC-13` *(High)* | [ ] `TC-SEC-14` *(Critical)* | [ ] `TC-SEC-15` *(High)*
- [ ] `TC-SEC-16` *(High)* | [ ] `TC-SEC-17` *(Critical)*

---

## 9. UI/UX & Edge Cases (`12_UI_UX_TESTING.md` — 12 TC)
- [ ] `TC-UIX-01` *(High)* | [ ] `TC-UIX-02` *(Medium)* | [ ] `TC-UIX-03` *(Medium)* | [ ] `TC-UIX-04` *(Medium)*
- [ ] `TC-UIX-05` *(High)* | [ ] `TC-UIX-06` *(Medium)* | [ ] `TC-UIX-07` *(High)* | [ ] `TC-UIX-08` *(Medium)*
- [ ] `TC-UIX-09` *(Medium)* | [ ] `TC-UIX-10` *(Medium)* | [ ] `TC-UIX-11` *(High)* | [ ] `TC-UIX-12` *(Medium)* | [ ] `TC-UIX-13` *(High — OBS-006 Overflow Regression)*
