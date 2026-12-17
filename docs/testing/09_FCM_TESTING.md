# 09 — Pengujian Firebase Cloud Messaging (FCM) & Preferensi Notifikasi

Dokumen ini mencakup pengujian manajemen token perangkat FCM (`device_tokens`), preferensi notifikasi (`notification_preferences`), serta pengiriman push notification pada peristiwa bisnis utama.

> [!NOTE]
> **Pemisahan Pengujian Tanpa vs Dengan Credential Firebase:**
> - **Tanpa `google-services.json` / `FCM_PROJECT_ID`:** Test case **`TC-FCM-01` s/d `TC-FCM-05`** tetap dapat diuji 100% langsung pada lingkungan lokal (melalui Flutter & Postman + pengecekan tabel database).
> - **Live Push Notification ke HP (`TC-FCM-06` s/d `TC-FCM-08`):** Memerlukan file `google-services.json` di `retribusikudusapp/android/app/` dan `FCM_PROJECT_ID` + `FCM_ACCESS_TOKEN` (atau `FCM_SERVER_KEY`) pada `dashboard-Retribusi-Kudus/.env`. Jika credential belum tersedia, tandai TC live push sebagai **Blocked** beserta alasannya.

---

### TC-FCM-01 — Registrasi Token Perangkat FCM (`POST /api/mobile/fcm-token`)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga / Postman
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** `{ "fcm_token": "qa-fcm-token-device-001", "device_name": "Pixel 7 Emulator", "platform": "android" }`.
- **Lokasi Menu:** Otomatis saat login Flutter (jika Firebase aktif) atau Postman → folder **FCM**.

**Langkah pengujian:**
1. Kirim `POST /api/mobile/fcm-token` dengan payload di atas menggunakan token Bearer `qa_warga_a`.
2. Periksa tabel `device_tokens`.

**Expected Result:**
- Mengembalikan `200 OK` (perbaikan audit B1 — tidak lagi 404).
- Tersimpan 1 baris pada `device_tokens` terikat ke `user_id` milik `qa_warga_a` dengan `is_active = 1`.

**Backend Verification:**
- Endpoint: `POST /api/mobile/fcm-token` → `200 OK`.
- SQL read-only: `SELECT user_id, fcm_token, device_name, platform, is_active FROM device_tokens WHERE fcm_token = 'qa-fcm-token-device-001';`

**Postcondition / Cleanup:** Biarkan token ini untuk `TC-FCM-02` dan `TC-FCM-03`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-02 — Pembaruan Metadata / Refresh Token Perangkat
- **Prioritas:** Medium
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** API / Flutter
- **Precondition:** `qa-fcm-token-device-001` sudah terdaftar pada `TC-FCM-01`.
- **Test Data:** `{ "fcm_token": "qa-fcm-token-device-001", "device_name": "Pixel 7 Pro Updated", "platform": "android" }`.
- **Lokasi Menu:** Postman `POST /api/mobile/fcm-token`.

**Langkah pengujian:**
1. Kirim ulang `POST /api/mobile/fcm-token` dengan `fcm_token` sama namun `device_name` baru.
2. Periksa jumlah baris untuk token tersebut di database.

**Expected Result:**
- Tidak menduplikasi baris; `device_name` dan `last_used_at` diperbarui secara idempoten.

**Backend Verification:** `SELECT COUNT(*) FROM device_tokens WHERE fcm_token = 'qa-fcm-token-device-001';` → `1`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-03 — Pemindahan Kepemilikan Token Saat Pergantian Akun di Perangkat Sama
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Privacy
- **Role:** `qa_warga_a` → `qa_warga_b`
- **Platform:** Flutter / Postman
- **Precondition:** `qa-fcm-token-device-001` saat ini terikat ke `qa_warga_a`.
- **Test Data:** Login sebagai `qa_warga_b` dan kirim `POST /api/mobile/fcm-token` dengan `fcm_token` perangkat yang **sama** (`qa-fcm-token-device-001`).
- **Lokasi Menu:** Postman / Flutter login ganti akun.

**Langkah pengujian:**
1. Kirim `POST /api/mobile/fcm-token` dengan token Bearer `qa_warga_b` dan `fcm_token: "qa-fcm-token-device-001"`.
2. Periksa `user_id` pemilik token tersebut di database.

**Expected Result:**
- Kepemilikan `qa-fcm-token-device-001` otomatis berpindah ke `qa_warga_b` (`user_id` = ID `qa_warga_b`).
- Notifikasi pribadi milik `qa_warga_a` **tidak akan pernah terkirim** lagi ke perangkat tersebut!

**Backend Verification:** `SELECT user_id, is_active FROM device_tokens WHERE fcm_token = 'qa-fcm-token-device-001';` → `user_id` = ID `qa_warga_b`.

**Postcondition / Cleanup:** Lanjutkan ke `TC-FCM-04`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-04 — Pencabutan Token FCM Saat Logout & Endpoint `DELETE /api/mobile/fcm-token`
- **Prioritas:** Critical
- **Jenis pengujian:** Security / Positive
- **Role:** `qa_warga_b`
- **Platform:** Flutter / Postman
- **Precondition:** `qa-fcm-token-device-001` aktif untuk `qa_warga_b`.
- **Test Data:** `{ "fcm_token": "qa-fcm-token-device-001" }`.
- **Lokasi Menu:** Postman `DELETE /api/mobile/fcm-token` & `POST /api/mobile/logout`.

**Langkah pengujian:**
1. Kirim `DELETE /api/mobile/fcm-token` dengan body `{ "fcm_token": "qa-fcm-token-device-001" }` memakai token `qa_warga_b`.
2. Daftarkan kembali token tersebut lalu panggil `POST /api/mobile/logout` dengan body `{ "fcm_token": "qa-fcm-token-device-001" }`.
3. Periksa database `device_tokens`.

**Expected Result:**
- Kedua mekanisme mencabut/menonaktifkan token perangkat sehingga setelah logout tidak ada notifikasi akun lama yang diterima perangkat.

**Backend Verification:** `SELECT * FROM device_tokens WHERE fcm_token = 'qa-fcm-token-device-001' AND is_active = 1;` → 0 baris.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-05 — Membaca & Mengubah Preferensi Notifikasi (`GET/PUT /api/mobile/notification-preferences`)
- **Prioritas:** High
- **Jenis pengujian:** Positive
- **Role:** `qa_warga_a`
- **Platform:** Flutter Warga (`SettingsPage`) + Postman
- **Precondition:** Login sebagai `qa_warga_a`.
- **Test Data:** `{ "notif_tagihan": false, "notif_status": true, "notif_pembayaran": true, "notif_pengambilan": false }`.
- **Lokasi Menu:** Flutter Profil → Pengaturan, atau Postman `GET`/`PUT /api/mobile/notification-preferences`.

**Langkah pengujian:**
1. Panggil `GET /api/mobile/notification-preferences` → verifikasi default seluruhnya `true`.
2. Panggil `PUT /api/mobile/notification-preferences` dengan `notif_tagihan: false` dan `notif_pengambilan: false`.
3. Panggil kembali `GET /api/mobile/notification-preferences` dan cek UI `SettingsPage` Flutter.

**Expected Result:**
- Preferensi tersimpan permanen di tabel `notification_preferences` dan dibaca oleh `FcmNotificationService` sebelum mengirim notifikasi (perbaikan audit A5).

**Backend Verification:** `SELECT notif_tagihan, notif_status, notif_pembayaran, notif_pengambilan FROM notification_preferences WHERE user_id = (SELECT id FROM users WHERE username = 'qa_warga_a');`

**Postcondition / Cleanup:** Kembalikan seluruh preferensi ke `true` sebelum menguji live push `TC-FCM-06..08`.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-06 — Pemicu Notifikasi Tagihan Baru *(Memerlukan Credential Firebase)*
- **Prioritas:** Medium
- **Jenis pengujian:** Positive (Integrasi Eksternal)
- **Role:** `qa_admindinas` (trigger) → `qa_warga_a` (penerima)
- **Platform:** Web Admin + Flutter Warga + Firebase
- **Precondition:** `google-services.json` + `FCM_PROJECT_ID` & `FCM_ACCESS_TOKEN` aktif; `qa_warga_a` login di HP Android dengan `notif_tagihan = true`.
- **Test Data:** Generate tagihan baru periode belum ada (misal bulan `3` tahun `2027`) untuk `WR-QA-BAE-0001`.
- **Lokasi Menu:** Web Admin `/admin/tagihan/create` → HP Warga A.

**Langkah pengujian:**
1. Pastikan `qa_warga_a` memiliki baris aktif di `device_tokens`.
2. Dari Web Admin, buat tagihan baru untuk `WR-QA-BAE-0001`.
3. Amati notifikasi masuk di HP Warga A (dan coba ulangi saat `notif_tagihan = false` untuk memastikan notifikasi **tidak** dikirim).

**Expected Result:**
- Saat `notif_tagihan = true`: push notification tagihan baru diterima setelah transaksi DB commit.
- Saat `notif_tagihan = false`: backend melewati pengiriman notifikasi.
- *(Tandai **Blocked** apabila credential Firebase belum dikonfigurasi.)*

**Backend Verification:** Cek `storage/logs/laravel.log` tidak ada error credential FCM.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-07 — Pemicu Notifikasi Perubahan Status Pengajuan *(Memerlukan Credential Firebase)*
- **Prioritas:** Medium
- **Jenis pengujian:** Positive (Integrasi Eksternal)
- **Role:** `qa_admindinas` (trigger) → `qa_warga_b` (penerima)
- **Platform:** Web Admin + Flutter Warga + Firebase
- **Precondition:** Credential Firebase aktif; `qa_warga_b` login dengan `notif_status = true` dan memiliki pengajuan `menunggu`.
- **Test Data:** Setujui atau tolak pengajuan `qa_warga_b` di `/admin/pengajuan`.
- **Lokasi Menu:** Web Admin `/admin/pengajuan/{id}/edit` → HP Warga B.

**Langkah pengujian:**
1. Admin menyetujui/menolak pengajuan `qa_warga_b`.
2. Amati push notification pada perangkat `qa_warga_b`.

**Expected Result:**
- Notifikasi status pengajuan diterima perangkat warga setelah commit DB berhasil.
- *(Tandai **Blocked** jika credential Firebase belum tersedia.)*

**Backend Verification:** Pengiriman dipanggil melalui `DB::afterCommit` pada `Admin\PengajuanController`.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked

---

### TC-FCM-08 — Pemicu Notifikasi Pembayaran Berhasil & Pengambilan Sampah *(Memerlukan Credential Firebase)*
- **Prioritas:** Medium
- **Jenis pengujian:** Positive (Integrasi Eksternal)
- **Role:** `qa_petugas_a` (trigger) → `qa_warga_a` (penerima)
- **Platform:** Flutter Petugas + Flutter Warga + Firebase
- **Precondition:** Credential Firebase aktif; `qa_warga_a` memiliki `notif_pembayaran = true` dan `notif_pengambilan = true`.
- **Test Data:** Pembayaran tunai/Midtrans dan pencatatan pengambilan sampah untuk `WR-QA-BAE-0001`.
- **Lokasi Menu:** Flutter Petugas → HP Warga A.

**Langkah pengujian:**
1. Petugas A mencatat pembayaran tunai untuk tagihan `WR-QA-BAE-0001` → amati notifikasi pembayaran masuk di HP Warga A.
2. Petugas A mencatat pengambilan sampah untuk `WR-QA-BAE-0001` → amati notifikasi pengambilan sampah masuk di HP Warga A.

**Expected Result:**
- Kedua notifikasi masuk akurat setelah transaksi database sukses.
- *(Tandai **Blocked** jika credential Firebase belum tersedia.)*

**Backend Verification:** `FcmNotificationService::sendToUser()` dipanggil pasca-commit.

**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked


---

### TC-FCM-09 — Notifikasi Foreground Local Heads-Up & Anti-Duplikasi (`flutter_local_notifications`)
- **Prioritas:** Medium
- **Jenis pengujian:** Positive / Edge Case *(Live Push Memerlukan Credential Firebase)*
- **Role:** `qa_warga_a`
- **Platform:** Flutter Mobile (Android)
- **Precondition:** Aplikasi sedang terbuka di layar depan (*foreground*) pada HP Android dengan izin notifikasi aktif.
- **Test Data:** Kirim broadcast / trigger notifikasi dari Web Admin ketika aplikasi terbuka.
- **Lokasi Menu:** Beranda Warga (foreground).

**Langkah pengujian:**
1. Biarkan aplikasi Flutter terbuka di Beranda.
2. Kirim 1 notifikasi FCM ke perangkat tersebut.
3. Amati apakah banner notifikasi sistem (*heads-up* melalui channel `high_importance_channel`) tampil tepat 1 kali (tidak ganda dengan SnackBar atau banner duplikat).
4. Uji pula membuka aplikasi tanpa konfigurasi Firebase valid → pastikan aplikasi tetap berjalan normal tanpa crash.

**Expected Result:**
- Notifikasi foreground tampil 1 kali sebagai heads-up notification pada Android (tanpa duplikasi), dan ketiadaan kredensial Firebase tidak membuat aplikasi crash. *(Tandai **Blocked** untuk bagian live push bila kredensial Firebase belum tersedia.)*

**Backend Verification:** Cek `FcmService.markMessageProcessed` & `device_tokens`.
**Postcondition / Cleanup:** Tidak ada.
**Actual Result:**
**Testing Status:**
- [ ] Not Tested
- [ ] Passed
- [ ] Failed
- [ ] Blocked
