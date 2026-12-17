# Database Changes & Migration Guide — Retribusi Sampah Kabupaten Kudus

Seluruh perubahan skema diimplementasikan menggunakan **migration korektif & fitur baru** (tanpa mengubah atau merusak migration lama yang mungkin telah dijalankan di produksi).

---

## Daftar Migration Baru

| # | Nama File Migration | Ringkasan Perubahan |
|---|---|---|
| 1 | `2026_09_01_000001_create_sessions_and_password_reset_tokens_tables.php` | Membuat tabel `sessions` dan `password_reset_tokens` (dengan guard `Schema::hasTable`) agar sesuai konfigurasi `SESSION_DRIVER=database`. |
| 2 | `2026_09_01_000002_fix_penugasan_wilayahs_and_sync_user_roles.php` | Membuat `penugasan_wilayahs.desa_id` nullable (menggantikan migration kosong `2026_08_31_080818`), menambah kolom `tipe_penugasan` (`penagihan`, `pengambilan`, `keduanya`) + index `(user_id, tipe_penugasan)`, menormalisasi data RW existing ke 3 digit (`001`), dan mem-backfill `users.role_id` dari tabel `roles`. |
| 3 | `2026_09_01_000003_standardize_coordinates_and_add_qr_code.php` | Menstandarkan koordinat menjadi `latitude` & `longitude` (`decimal(10,7)`) pada `pengajuan_wajib_retribusis` dan `wajib_retribusis`, memigrasikan data lama dari `lat`/`lokasi_long` secara aman sebelum menghapus kolom duplikat, menambah `wajib_retribusis.qr_code` (unique, opaque `WRQR-...`) + backfill untuk data lama, serta index `wr_wilayah_idx`. |
| 4 | `2026_09_01_000004_harden_billing_payments_and_setoran_constraints.php` | Menambah unique `tagihans(wajib_retribusi_id, bulan, tahun)` & index periode; menambah `idempotency_key` (unique), `status_pembayaran` (`valid`/`dibatalkan`), `dibatalkan_oleh`, `waktu_dibatalkan`, `alasan_batal`, `synced_at`, `midtrans_order_id` di `pembayarans`; mengganti unique tunggal `setoran_details.pembayaran_id` dengan `is_active` + `active_pembayaran_id` (nullable unique) agar pembayaran dari setoran ditolak dapat disetor ulang tanpa menghapus histori setoran lama. |
| 5 | `2026_09_01_000005_create_midtrans_transactions_table.php` | Membuat tabel `midtrans_transactions` yang terhubung ke `tagihans`, `users`, dan `pembayarans` dengan `order_id` unique, `gross_amount`, `snap_token`, `redirect_url`, `transaction_status`, `signature_verified`, dan `raw_notification`. |
| 6 | `2026_09_01_000006_create_tps_and_pengambilan_sampah_tables.php` | Membuat tabel master `tps` (dengan `kode_tps`, `qr_code` unique, koordinat, jadwal, `interval_hari`), menambah `wajib_retribusis.tps_id` (nullable FK), dan membuat tabel `pengambilan_sampahs` dengan unique `(target_key, tanggal_pengambilan)` untuk mencegah pengambilan ganda di tanggal sama. |
| 7 | `2026_09_01_000007_create_fcm_device_tokens_and_notification_preferences_tables.php` | Membuat tabel `device_tokens` (`token` unique, `user_id` FK cascade) dan `notification_preferences` (`user_id` unique FK cascade). |

---

## Migrasi Database Lokal Flutter (SQLite)
- File: `retribusikudusapp/lib/utils/database_helper.dart`
- Schema ditingkatkan dari **version 1 → version 2** dengan `onUpgrade` non-destruktif.
- Kolom baru `pembayaran_pending`: `user_id`, `idempotency_key` (UNIQUE), `nama_warga`, `nominal`, `original_timestamp`, `synced_at`, `status` (`pending|syncing|synced|failed|requires_attention`), `retry_count`, `next_retry_at`, `last_error`.
- Baris legacy v1 yang belum tersinkronisasi tidak dihapus, melainkan ditandai `requires_attention` untuk audit manual.

---

## Prosedur Migrasi Aman untuk Produksi
1. **Backup penuh database produksi** sebelum menjalankan migrasi (`mysqldump`).
2. Periksa potensi duplikasi existing pada `tagihans(wajib_retribusi_id, bulan, tahun)` sebelum menjalankan migration `2026_09_01_000004`:
   ```sql
   SELECT wajib_retribusi_id, bulan, tahun, COUNT(*) AS cnt
   FROM tagihans
   GROUP BY wajib_retribusi_id, bulan, tahun
   HAVING cnt > 1;
   ```
3. Jalankan migrasi secara inkremental (**JANGAN** jalankan `migrate:fresh` atau `db:wipe`):
   ```bash
   php artisan migrate --force
   ```
4. Perbarui master permission & role (idempotent):
   ```bash
   php artisan db:seed --class=RoleSeeder --force
   php artisan db:seed --class=PermissionSeeder --force
   php artisan db:seed --class=RolePermissionSeeder --force
   ```
5. Pastikan symlink storage publik tersedia untuk banner & foto bukti pengambilan:
   ```bash
   php artisan storage:link
   ```
   *(Dokumen KTP tetap berada pada disk `local` private di `storage/app/private/private_dokumen_pengajuan/` dan tidak pernah diekspos ke `public/storage`.)*
