# Panduan Pengujian Manual — Sistem Retribusi Sampah Kabupaten Kudus

Dokumentasi ini adalah panduan pengujian manual (*end-to-end*) untuk memverifikasi seluruh fitur, keamanan, integrasi API, sinkronisasi offline, pembayaran online, notifikasi, serta perbaikan seluruh temuan audit pada dua repository berikut:

1. **`dashboard-Retribusi-Kudus`** — Backend Laravel 13, Web Admin Dashboard (Blade + Sanctum), dan Mobile REST API.
2. **`retribusikudusapp`** — Aplikasi Mobile Flutter (Role **Warga** dan Role **Petugas**).

> [!IMPORTANT]
> Panduan ini disusun berdasarkan kondisi **source code terbaru** setelah implementasi perbaikan Phase 1–7. Seluruh kolom *Actual Result* dan *Testing Status* sengaja dibiarkan kosong (`Not Tested`) agar diisi langsung oleh developer/tester saat eksekusi aktual.

---

## Navigasi Dokumentasi

### A. Persiapan & Perencanaan
| No | Dokumen | Deskripsi |
|---|---|---|
| 01 | [01_ENVIRONMENT_SETUP.md](./01_ENVIRONMENT_SETUP.md) | Instalasi, konfigurasi `.env`, database testing, Laravel server, scheduler, storage, Midtrans Sandbox, Firebase, dan menjalankan Flutter di Emulator & HP fisik |
| 02 | [02_TEST_ACCOUNTS_AND_DATA.md](./02_TEST_ACCOUNTS_AND_DATA.md) | Daftar 11 akun testing (`ManualTestingSeeder`), inventaris data fiktif saling terhubung, dan cara reset database testing secara aman |
| 03 | [03_TESTING_ROADMAP.md](./03_TESTING_ROADMAP.md) | Urutan eksekusi Phase 0–16, ketergantungan antar-phase, serta pemisahan tes wajib pra-deployment vs tes tambahan |

### B. Test Case per Platform & Fitur
| No | Dokumen | Cakupan |
|---|---|---|
| 04 | [04_WEB_ADMIN_TESTING.md](./04_WEB_ADMIN_TESTING.md) | Pengujian seluruh menu Web Admin (Auth, Dashboard, Wilayah, Jenis & Tarif, WR & Pengajuan, Tagihan, Pembayaran, Setoran, Petugas, TPS & Pengambilan, Pengguna/Role, Laporan, Audit Log, Banner) |
| 05 | [05_MOBILE_WARGA_TESTING.md](./05_MOBILE_WARGA_TESTING.md) | Pengujian aplikasi Flutter Warga (Registrasi, Beranda, Pengajuan WR, Tagihan, QR Code & Pengambilan, Profil & Pengaturan) |
| 06 | [06_MOBILE_PETUGAS_TESTING.md](./06_MOBILE_PETUGAS_TESTING.md) | Pengujian aplikasi Flutter Petugas (Dashboard Wilayah, Pembayaran Tunai Online, Rute TPS & Warga, Scan QR, Catat Pengambilan, Rekap & Setoran) |
| 07 | [07_OFFLINE_SYNC_TESTING.md](./07_OFFLINE_SYNC_TESTING.md) | Tutorial lengkap pembayaran offline SQLite (`retribusi_offline.db`), Database Inspector, retry/backoff, dan isolasi antar akun |
| 08 | [08_MIDTRANS_TESTING.md](./08_MIDTRANS_TESTING.md) | Pengujian Midtrans Sandbox (Snap Token, Settlement/Pending/Cancel/Expire, Webhook SHA-512, anti-duplikasi) |
| 09 | [09_FCM_TESTING.md](./09_FCM_TESTING.md) | Pengujian pendaftaran/pencabutan FCM token, preferensi notifikasi, dan pemicu notifikasi |

### C. Integrasi, Keamanan & Kualitas
| No | Dokumen | Cakupan |
|---|---|---|
| 10 | [10_END_TO_END_SCENARIOS.md](./10_END_TO_END_SCENARIOS.md) | 9 skenario bisnis lintas platform (Web Admin ↔ Flutter Warga ↔ Flutter Petugas) secara berurutan |
| 11 | [11_API_AND_SECURITY_TESTING.md](./11_API_AND_SECURITY_TESTING.md) | Pengujian API & Security via Postman (401/403/404/422/429, IDOR, lintas wilayah, privilege escalation, concurrency) |
| 12 | [12_UI_UX_TESTING.md](./12_UI_UX_TESTING.md) | Checklist pengujian UI/UX, responsivitas, permission perangkat, dan edge cases |
| 13 | [13_TROUBLESHOOTING.md](./13_TROUBLESHOOTING.md) | Panduan memeriksa log Laravel, DevTools Flutter, SQLite, MySQL, webhook, RBAC, dan tabel solusi error HTTP 401–500 |

### D. Traceability, Pencatatan & Kesiapan Rilis
| No | Dokumen | Cakupan |
|---|---|---|
| 14 | [14_AUDIT_TRACEABILITY.md](./14_AUDIT_TRACEABILITY.md) | Matriks pemetaan seluruh temuan audit awal (`audit_aplikasi_retribusi_kudus.md`) ke Test Case ID |
| 15 | [15_BUG_REPORT_TEMPLATE.md](./15_BUG_REPORT_TEMPLATE.md) | Template laporan bug terstandar beserta 1 contoh pengisian (sampel) |
| 16 | [16_UAT_CHECKLIST.md](./16_UAT_CHECKLIST.md) | Checklist User Acceptance Testing (UAT) berdasarkan peran pemangku kepentingan |
| 17 | [17_TESTING_PROGRESS.md](./17_TESTING_PROGRESS.md) | Master checklist pelacakan progres seluruh test case |
| 18 | [18_RELEASE_READINESS_CHECKLIST.md](./18_RELEASE_READINESS_CHECKLIST.md) | Kriteria Go/No-Go sebelum deployment ke production |

### E. Aset Pendukung Pengujian
- **Postman Collection:** [Retribusi-Kudus.postman_collection.json](../../postman/Retribusi-Kudus.postman_collection.json)
- **Postman Environment:** [Local-Testing.postman_environment.json](../../postman/Local-Testing.postman_environment.json)
- **Lembar QR Code Testing (Siap Cetak / Scan Layar):** [qr-test-sheet.html](./qr-assets/qr-test-sheet.html)
- **Seeder Khusus Testing:** `dashboard-Retribusi-Kudus/database/seeders/ManualTestingSeeder.php`

---

## Cara Menggunakan Panduan Ini

1. Mulai dari **[01_ENVIRONMENT_SETUP.md](./01_ENVIRONMENT_SETUP.md)** untuk menyiapkan server lokal Laravel dan aplikasi Flutter.
2. Jalankan `ManualTestingSeeder` sesuai petunjuk di **[02_TEST_ACCOUNTS_AND_DATA.md](./02_TEST_ACCOUNTS_AND_DATA.md)** agar seluruh akun dan data uji siap digunakan tanpa menyentuh database produksi.
3. Ikuti urutan pengujian di **[03_TESTING_ROADMAP.md](./03_TESTING_ROADMAP.md)** mulai dari Phase 0 hingga Phase 16.
4. Catat setiap hasil eksekusi pada masing-masing Test Case (bagian *Actual Result* dan *Testing Status*) serta tandai progresnya di **[17_TESTING_PROGRESS.md](./17_TESTING_PROGRESS.md)**.
5. Jika menemukan kegagalan, rujuk **[13_TROUBLESHOOTING.md](./13_TROUBLESHOOTING.md)** untuk diagnosis, lalu laporkan menggunakan format pada **[15_BUG_REPORT_TEMPLATE.md](./15_BUG_REPORT_TEMPLATE.md)**.
6. Sebelum merilis ke production, pastikan seluruh kriteria pada **[18_RELEASE_READINESS_CHECKLIST.md](./18_RELEASE_READINESS_CHECKLIST.md)** terpenuhi.
