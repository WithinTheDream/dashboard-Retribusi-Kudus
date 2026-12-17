# 03 — Urutan Pelaksanaan Testing (Testing Roadmap)

Dokumen ini menyusun urutan pelaksanaan pengujian dari **Phase 0 sampai Phase 16** agar data yang dibuat pada satu fase langsung bermanfaat bagi fase berikutnya, meminimalkan pengulangan setup, dan memastikan cacat keamanan/kritis terdeteksi paling awal.

---

## 1. Peta Phase 0 – Phase 16 & Ketergantungan (Dependencies)

| Phase | Nama Tahap | Dokumen & Test Case | Prasyarat / Dependency | Kategori |
|---|---|---|---|---|
| **Phase 0** | Environment Setup | [01_ENVIRONMENT_SETUP.md](./01_ENVIRONMENT_SETUP.md), [02_TEST_ACCOUNTS_AND_DATA.md](./02_TEST_ACCOUNTS_AND_DATA.md) | Mesin lokal dengan PHP + `ext-gd`, Flutter SDK, DB testing | **Wajib** |
| **Phase 1** | Smoke Testing | Login Super Admin (`TC-AUTH-01`), Dashboard (`TC-DASH-01`), Login Warga (`TC-WRG-AUTH-04`), Login Petugas (`TC-PTG-DASH-01`) | Phase 0 selesai | **Wajib** |
| **Phase 2** | Authentication & RBAC | `TC-AUTH-01..10`, `TC-USR-01..07`, `TC-WRG-AUTH-01..08` | Phase 1 lulus | **Wajib** |
| **Phase 3** | Master Data | `TC-WIL-01..07`, `TC-TARIF-01..07`, `TC-PTG-01..08`, `TC-LAP-05..07` (Banner) | Phase 2 lulus | **Wajib** |
| **Phase 4** | Registrasi & Pengajuan Warga | `TC-WRG-AUTH-01..03`, `TC-WRG-AJU-01..10`, `TC-WR-05..10` | Phase 3 (Kecamatan, Desa, Jenis Retribusi aktif) | **Wajib** |
| **Phase 5** | Wajib Retribusi & Tagihan | `TC-WR-01..04`, `TC-TAG-01..08`, `TC-WRG-TAG-01..05` | Phase 3 (Tarif aktif) & Phase 4 (WR aktif) | **Wajib** |
| **Phase 6** | Pembayaran Tunai Online | `TC-PTG-DASH-01..06`, `TC-PTG-BYR-01..05`, `TC-BYR-01..08` | Phase 5 (Tagihan `belum_bayar`) | **Wajib** |
| **Phase 7** | Pembayaran Tunai Offline & Sync | `TC-OFF-01..16` ([07_OFFLINE_SYNC_TESTING.md](./07_OFFLINE_SYNC_TESTING.md)) | Phase 6 (konektivitas API Petugas teruji) | **Wajib** |
| **Phase 8** | Pembayaran Online Midtrans | `TC-MID-01..12` ([08_MIDTRANS_TESTING.md](./08_MIDTRANS_TESTING.md)) | Phase 5 + Midtrans Sandbox keys (untuk live) / Postman (untuk simulasi webhook) | **Wajib** *(live butuh key Sandbox)* |
| **Phase 9** | Setoran & Rekonsiliasi | `TC-PTG-STR-01..07`, `TC-STR-01..07` | Phase 6 & Phase 7 (ada pembayaran tunai belum setor) | **Wajib** |
| **Phase 10** | TPS, QR Code & Pengambilan Sampah | `TC-TPS-01..06`, `TC-PTG-RUTE-01..05`, `TC-PTG-QR-01..06`, `TC-PTG-AMB-01..05`, `TC-WRG-QR-01..05` | Phase 3 (Petugas penugasan `pengambilan`/`keduanya`) + `qr-test-sheet.html` | **Wajib** |
| **Phase 11** | Notification (FCM) & Settings | `TC-FCM-01..08`, `TC-WRG-PROF-01..07`, `TC-WRG-HOME-01..05` | Phase 2 + (opsional Firebase credentials untuk live push) | **Wajib** *(live push butuh Firebase)* |
| **Phase 12** | Dashboard, Laporan & Audit Log | `TC-DASH-01..05`, `TC-LAP-01..04` | Phase 6–10 (sudah ada transaksi, setoran, dan audit log nyata) | **Wajib** |
| **Phase 13** | Security & Negative Testing | `TC-SEC-01..17` ([11_API_AND_SECURITY_TESTING.md](./11_API_AND_SECURITY_TESTING.md)) | Phase 2–10 + Postman collection | **Wajib** |
| **Phase 14** | UI/UX & Edge Cases | `TC-UIX-01..12` ([12_UI_UX_TESTING.md](./12_UI_UX_TESTING.md)) | Phase 4–11 | **Tambahan / Pra-UAT** |
| **Phase 15** | Regression & E2E Lintas Platform | `TC-E2E-01..09` ([10_END_TO_END_SCENARIOS.md](./10_END_TO_END_SCENARIOS.md)) + ulangi `php artisan test` & `flutter test` | Seluruh bug Critical/High dari Phase 1–14 sudah diperbaiki | **Wajib** |
| **Phase 16** | User Acceptance Testing (UAT) | [16_UAT_CHECKLIST.md](./16_UAT_CHECKLIST.md) & [18_RELEASE_READINESS_CHECKLIST.md](./18_RELEASE_READINESS_CHECKLIST.md) | Phase 15 lulus 100% | **Wajib Sign-off** |

---

## 2. Alur Ketergantungan Antar-Phase

```text
Phase 0 (Setup & Seed)
   └── Phase 1 (Smoke)
          └── Phase 2 (Auth & RBAC)
                 └── Phase 3 (Master Data: Wilayah, Tarif, Petugas, Banner)
                        ├── Phase 4 (Registrasi & Pengajuan Warga)
                        │      └── Phase 5 (WR & Generate Tagihan)
                        │             ├── Phase 6 (Tunai Online) ──┐
                        │             ├── Phase 7 (Tunai Offline) ─┼── Phase 9 (Setoran & Rekonsiliasi)
                        │             └── Phase 8 (Midtrans)       │
                        └── Phase 10 (TPS, QR & Pengambilan) ──────┴── Phase 12 (Dashboard, Laporan & Audit)
                                                                          └── Phase 13 (Security & Negative)
                                                                                 └── Phase 14 (UI/UX & Edge Cases)
                                                                                        └── Phase 15 (E2E & Regression)
                                                                                               └── Phase 16 (UAT & Go/No-Go)
```

---

## 3. Pengujian Wajib Sebelum Deployment vs Pengujian Tambahan

### Pengujian Wajib (Release-Blocking)
Semua test case berprioritas **Critical** dan **High** pada fase-fase berikut **wajib berstatus Passed** sebelum aplikasi boleh di-deploy ke production:
1. **Keamanan & RBAC (Phase 2 & 13):** Tidak boleh ada celah akses lintas role, IDOR, akses lintas wilayah, kebocoran dokumen KTP, manipulasi nominal, atau akses tanpa autentikasi.
2. **Alur Inti Keuangan (Phase 5, 6, 7, 8, 9):** Generate tagihan akurat (bebas duplikat), pembayaran tunai online & offline idempoten, Midtrans terverifikasi server-side/SHA-512, siklus setoran (terima/tolak/setor ulang) konsisten tanpa transaksi terkunci.
3. **Alur Inti Operasional (Phase 4 & 10):** Pengajuan WR + KTP privat, persetujuan atomik menjadi WR, rute TPS/Warga, scan QR valid, pencatatan pengambilan sampah bebas duplikasi harian.
4. **End-to-End & Automated Regression (Phase 15):** Semua 9 skenario lintas platform lulus + seluruh PHPUnit & Flutter tests lulus.

### Pengujian Tambahan (Disarankan / Non-Blocking Jika Minor)
- Variasi ukuran layar ekstrem, orientasi perangkat, serta karakter Unicode panjang di luar batas wajar (`TC-UIX-03`, `TC-UIX-09`).
- Pengiriman push notification FCM real-time ke perangkat fisik (jika credential Firebase produksi disiapkan menjelang rilis — pastikan endpoint token & preferensi tetap lulus di Phase 11).
- Pengujian performa data massal ratusan baris (`TC-UIX-02`).

---

## 4. Strategi Reset Data Selama Pengujian
- Jalankan **Phase 1–6** menggunakan snapshot baseline pertama.
- Sebelum masuk ke **Phase 7 (Offline Sync)** dan **Phase 8 (Midtrans)**, pastikan minimal ada 2 tagihan `belum_bayar` untuk `WR-QA-BAE-0001` (atau kembalikan snapshot `database.testing.baseline.sqlite` jika seluruh tagihan sudah lunas).
- Sebelum menjalankan **Phase 15 (9 Skenario E2E)**, **kembalikan snapshot baseline** terlebih dahulu agar seluruh skenario E2E berjalan bersih dari kondisi deterministik.
