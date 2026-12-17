# 16 — User Acceptance Testing (UAT) Checklist

Dokumen ini digunakan pada **Phase 16** bersama perwakilan pengguna/pemangku kepentingan Dinas Lingkungan Hidup Kabupaten Kudus untuk memastikan sistem telah memenuhi kebutuhan operasional nyata sebelum rilis ke production.

---

## 1. Informasi Pelaksanaan UAT

| Item | Keterangan |
|---|---|
| **Tanggal Pelaksanaan** | `____ / ____ / 2026` |
| **Versi / Commit Backend (`dashboard-Retribusi-Kudus`)** | `____________________` |
| **Versi / Commit Mobile (`retribusikudusapp`)** | `____________________` |
| **Environment UAT** | `Local / Staging (Terisolasi)` |
| **Koordinator Pengujian** | `____________________` |

---

## 2. Checklist Penerimaan per Pemangku Kepentingan

### A. Super Admin / Tim IT Dinas
- [ ] Login Web Admin berjalan stabil dengan captcha, rate limit, dan session database.
- [ ] Seluruh role sistem (`super_admin`, `admin_dinas`, `bendahara`, `pimpinan`) dan custom role dapat login dan hanya melihat menu sesuai hak aksesnya.
- [ ] Manajemen Pengguna, Role, dan Permission berjalan lancar; `role` dan `role_id` selalu sinkron.
- [ ] Akun Super Admin tidak dapat diubah, dihapus, atau dieskalasi oleh role lain.
- [ ] Audit Log mencatat aktivitas penting tanpa menyimpan password, token, atau data KTP mentah.
- [ ] Mode `APP_DEBUG=false` tidak membocorkan error teknis/stack trace kepada pengguna.

### B. Admin Dinas (Operasional & Master Data)
- [ ] Pengelolaan Master Wilayah (Kecamatan), Jenis Retribusi, Tarif (nominal, satuan, periode, aktif/nonaktif), dan Banner berjalan normal.
- [ ] Pengajuan Wajib Retribusi dari aplikasi Warga masuk ke daftar Pengajuan lengkap dengan preview dokumen KTP yang aman (tidak terbuka ke publik).
- [ ] Persetujuan pengajuan secara otomatis dan atomik membuat data Wajib Retribusi aktif beserta QR Code unik tanpa duplikasi.
- [ ] Generate tagihan bulanan (manual, massal, dan scheduler) menggunakan tarif aktif sesuai periode, bebas duplikat, dan tidak membuat nominal dummy bagi kategori tanpa tarif.
- [ ] Penugasan Petugas mendukung cakupan tingkat Kecamatan (`desa_id` kosong), Desa, dan RW (format 3 digit), serta memisahkan penugasan `penagihan` dan `pengambilan`.
- [ ] Master TPS, koordinat, jadwal, dan Monitoring Pengambilan Sampah sesuai kebutuhan operasional lapangan.

### C. Bendahara (Keuangan & Rekonsiliasi)
- [ ] Seluruh pembayaran tunai lapangan dan pembayaran online Midtrans tercatat akurat dengan status tagihan sinkron (`lunas`).
- [ ] Tidak mungkin terjadi pembayaran ganda (double payment) maupun pembayaran pada tagihan yang dibatalkan.
- [ ] Pembatalan transaksi pembayaran tercatat sebagai reversal beraudit (bukan hilang terhapus) dan otomatis mengembalikan status tagihan.
- [ ] Setoran masuk dari Petugas menampilkan rincian transaksi secara transparan termasuk transaksi offline dari hari sebelumnya.
- [ ] Penolakan setoran mengembalikan transaksi terkait agar dapat diajukan ulang oleh Petugas tanpa menghilangkan riwayat penolakan sebelumnya.
- [ ] Pembayaran online Midtrans tidak pernah bercampur dengan kewajiban setoran uang tunai Petugas.
- [ ] Laporan keuangan bulanan/tahunan serta fitur Export CSV cocok 100% dengan transaksi valid dan mengecualikan tagihan yang dibatalkan.

### D. Pimpinan (Monitoring & Pengawasan)
- [ ] Dapat login ke dashboard monitoring dan melihat ringkasan indikator utama (`Pengajuan Menunggu`, `WR Aktif`, `Tagihan Belum Bayar`, `Total Pendapatan`).
- [ ] Dapat melihat Laporan Keuangan, Export CSV, Monitoring Pengambilan Sampah, dan Audit Log dalam mode *read-only* tanpa risiko perubahan data tidak sengaja.
- [ ] Memahami dan menyetujui catatan fitur belum tersedia di UI saat ini (Grafik Pendapatan Dashboard & CRUD Desa terpisah) atau menjadwalkannya untuk rilis berikutnya.

### E. Petugas Lapangan (Aplikasi Mobile Petugas)
- [ ] Hanya melihat daftar tagihan dan rute TPS/Warga sesuai wilayah serta jenis penugasan masing-masing.
- [ ] Penerimaan pembayaran tunai saat online cepat, jelas, dan langsung menyinkronkan status tagihan.
- [ ] Penerimaan pembayaran tunai saat **offline** (tanpa sinyal) tersimpan aman di perangkat, tetap ada setelah aplikasi ditutup, tidak bocor ke petugas lain di perangkat yang sama, dan tersinkronkan tanpa duplikasi saat sinyal kembali.
- [ ] Rekap Setoran menampilkan rincian uang tunai yang harus disetorkan (termasuk transaksi kemarin) serta status pengajuan setoran (`Menunggu`, `Diterima`, `Ditolak`).
- [ ] Scan QR Code TPS & Warga cepat, akurat, menolak QR palsu/wilayah lain, dan mencegah pencatatan pengambilan ganda di hari yang sama.
- [ ] Navigasi lokasi ke rumah warga dan TPS melalui peta berjalan baik.

### F. Warga (Aplikasi Mobile Warga)
- [ ] Registrasi akun baru mudah dengan nomor HP wajib terisi dan validasi yang jelas.
- [ ] Form Pengajuan Wajib Retribusi ringkas (tanpa NPWP/NIB), dropdown Kecamatan/Desa stabil tanpa crash, peta mudah dipilih, dan upload KTP berjalan lancar.
- [ ] Beranda menampilkan banner aktif, ringkasan tagihan akurat, status pengajuan, informasi TPS, jadwal, dan riwayat pengambilan sampah nyata.
- [ ] Pembayaran tagihan via Midtrans (Sandbox/Production) berjalan lancar tanpa ada tombol simulasi palsu.
- [ ] QR Code Wajib Retribusi tampil jelas langsung di aplikasi tanpa mengekspos NIK.
- [ ] Pengaturan Ganti Kata Sandi dan preferensi notifikasi benar-benar berfungsi, serta informasi Pusat Bantuan valid.

---

## 3. Catatan & Persetujuan UAT (Sign-Off)

| Peran / Stakeholder | Nama | Keputusan (`Disetujui` / `Disetujui dgn Catatan` / `Ditolak`) | Tanggal | Tanda Tangan |
|---|---|---|---|---|
| Super Admin / IT | | | | |
| Admin Dinas | | | | |
| Bendahara | | | | |
| Pimpinan | | | | |
| Perwakilan Petugas | | | | |
| Perwakilan Warga / QA | | | | |

**Catatan Tambahan / Tindak Lanjut:**
1. __________________________________________________________________
2. __________________________________________________________________
