# API Documentation — Retribusi Sampah Kabupaten Kudus

Base URL Mobile API: `{HOST}/api/mobile`
Base URL Webhook: `{HOST}/api/midtrans/webhook`
Format: JSON (`Accept: application/json`), Autentikasi: `Authorization: Bearer {sanctum_token}` (masa berlaku default 1440 menit via `SANCTUM_TOKEN_EXPIRATION`).

---

## 1. Public Endpoints

| Method | Endpoint | Rate Limit | Deskripsi |
|---|---|---|---|
| `GET` | `/api/mobile/master/jenis-retribusi` | Default | Daftar master jenis retribusi |
| `GET` | `/api/mobile/master/kecamatan` | Default | Daftar master kecamatan |
| `GET` | `/api/mobile/master/desa/{kecamatanId}` | Default | Daftar desa berdasarkan kecamatan |
| `GET` | `/api/mobile/banners` | Default | Daftar banner slideshow aktif |
| `POST` | `/api/mobile/register` | `5/min/IP` | Registrasi akun warga baru (`nama_lengkap`, `username`, `email`, `password`, `no_hp` wajib). Mengembalikan `201`. |
| `POST` | `/api/mobile/login` | `10/min/IP+id` | Login mobile khusus role `user` / `petugas`. Mengembalikan `token`, `expires_at`, dan `user`. Role admin ditolak `403`. |
| `POST` | `/api/midtrans/webhook` | Public | Webhook resmi Midtrans (verifikasi wajib SHA-512 `signature_key`, `403` jika tidak valid). |

---

## 2. Authenticated Shared Endpoints (`auth:sanctum`)

| Method | Endpoint | Rate Limit | Request / Response |
|---|---|---|---|
| `GET` | `/api/mobile/profile` | Default | Profil akun aktif (`id`, `nama_lengkap`, `username`, `email`, `no_hp`, `role`). |
| `POST` | `/api/mobile/logout` | Default | Body opsional `{ "fcm_token": "..." }`. Mencabut token Sanctum aktif & token FCM terkait. |
| `POST` | `/api/mobile/change-password` | `5/min/user` | Body: `{ "current_password", "new_password" (min 8), "new_password_confirmation" }`. Mencabut seluruh token lama dan mengembalikan `data.token` baru. |
| `POST` | `/api/mobile/fcm-token` | Default | Body: `{ "fcm_token", "device_name"?, "platform"? }`. Mengikat / memindahkan kepemilikan token perangkat ke user aktif. |
| `DELETE` | `/api/mobile/fcm-token` | Default | Body opsional `{ "fcm_token": "..." }`. Mencabut token FCM perangkat dari user aktif. |
| `GET` | `/api/mobile/notification-preferences` | Default | Mengembalikan `{ notif_tagihan, notif_status, notif_pembayaran, notif_pengambilan }`. |
| `PUT` | `/api/mobile/notification-preferences` | Default | Memperbarui preferensi notifikasi boolean. |

---

## 3. Warga Endpoints (`auth:sanctum`, `role:user`)

Akses oleh role `petugas` atau lainnya ditolak dengan `403 Forbidden`.

### `GET /api/mobile/warga/dashboard`
Mengembalikan:
- `profil` (mencakup `kode`, `kode_wajib_retribusi`, `qr_code`, `email`, `user`, `kecamatan`, `desa`, `nama_kecamatan`, `nama_desa`, `jenis_retribusi`, `latitude`, `longitude`, `status_aktif`)
- `warga_qr_code` (opaque token `WRQR-...`, tidak mengandung NIK)
- `sisa_tagihan`, `total_sisa_tagihan`, `riwayat_pembayaran`
- `info_tps`, `status_pengambilan`, `rumah_diambil_hari_ini`, `pengambilan_rumah_hari_ini`, `riwayat_pengambilan`

### `POST /api/mobile/warga/pengajuan` (`throttle:sensitive-api`)
Multipart form-data:
- Wajib: `jenis_retribusi_id`, `nik` (16 digit), `nama_lengkap`, `kecamatan_id`, `desa_id` (harus milik kecamatan tersebut), `alamat`, `rt`, `rw`, `no_hp`, `latitude`, `longitude`, `dokumen[KTP]` (file `jpg/jpeg/png/pdf` maks 5MB, disimpan di private storage).
- Opsional: `nama_usaha`.
- **Dihapus:** `npwp` dan `nib` tidak lagi diminta atau disimpan.

### `GET /api/mobile/warga/pengajuan/status`
Daftar riwayat pengajuan milik user beserta `dokumen[].preview_url` dan `histori`.

### `GET /api/mobile/warga/pengajuan/dokumen/{dokumen}`
Preview dokumen identitas dari private storage. Hanya pemilik pengajuan yang diizinkan (`403` untuk akun lain).

### `POST /api/mobile/warga/pembayaran/midtrans/snap-token` (`throttle:sensitive-api`)
- Request: `{ "tagihan_id": 123 }`
- Validasi kepemilikan tagihan (`403` jika milik warga lain), status `belum_bayar` (`409` jika lunas, `422` jika dibatalkan). Nominal diambil murni dari server (`tagihan.nominal`).
- Response `201`: `{ "data": { "order_id", "snap_token", "redirect_url", "gross_amount", "is_production" } }`.

### `POST /api/mobile/warga/pembayaran/midtrans/finish` (`throttle:sensitive-api`)
- Request: `{ "order_id": "RET-...", "tagihan_id": 123 }`
- Memverifikasi status resmi ke server Midtrans API (`/v2/{order_id}/status`). Tidak pernah menerima flag simulasi dari client.
- Response `200`: `{ "data": { "order_id", "transaction_status", "paid": true|false, "pembayaran_id" } }`.

---

## 4. Petugas Endpoints (`auth:sanctum`, `role:petugas`)

Akses oleh role `user` atau lainnya ditolak dengan `403 Forbidden`. Seluruh endpoint juga memvalidasi cakupan wilayah & `tipe_penugasan` (`penagihan`, `pengambilan`, `keduanya`).

### `GET /api/mobile/petugas/tagihan`
Daftar tagihan `belum_bayar` untuk WR aktif dalam wilayah penugasan bertipe `penagihan` / `keduanya`.

### `POST /api/mobile/petugas/pembayaran/tunai` (`throttle:sensitive-api`)
- Request: `{ "tagihan_id": 123, "tanggal_bayar"?: "ISO-8601", "idempotency_key"?: "uuid-v4", "latitude"?: -6.8, "longitude"?: 110.8 }`
- Menggunakan `DB::transaction` + `lockForUpdate()`.
- Error codes: `403` (di luar wilayah penagihan), `422` (tagihan `dibatalkan` atau tanggal tidak valid), `409` (sudah dibayar metode/petugas lain).
- Retry dengan `idempotency_key` sama mengembalikan `200 { "idempotent": true }` tanpa duplikasi.

### `GET /api/mobile/petugas/setoran/rekap`
- Query opsional: `?tanggal_dari=YYYY-MM-DD&tanggal_sampai=YYYY-MM-DD`.
- Menampilkan seluruh pembayaran tunai valid yang belum disetor (termasuk dari hari sebelumnya / hasil sinkronisasi offline), beserta `rincian`, `transaksi_hari_sebelumnya`, dan `riwayat_setoran`.

### `POST /api/mobile/petugas/setoran/submit` (`throttle:sensitive-api`)
- Body opsional: `{ "tanggal_dari"?, "tanggal_sampai"? }`.
- Membungkus transaksi tunai belum disetor ke satu `Setoran` (`status_setoran = 'menunggu'`) dengan lock `active_pembayaran_id`.

### `GET /api/mobile/petugas/tps`
Daftar TPS aktif pada wilayah penugasan bertipe `pengambilan` / `keduanya` beserta status pengambilan & jumlah WR.

### `GET /api/mobile/petugas/rute-warga`
Query opsional: `?tps_id={id}`. Daftar WR aktif pada wilayah penugasan pengambilan beserta status siklus pengambilan & `qr_code`.

### `POST /api/mobile/petugas/scan-qr` (`throttle:sensitive-api`)
- Request: `{ "qr_code": "WRQR-..." | "TPSQR-..." }`
- Validasi QR & cakupan wilayah pengambilan petugas (`404` jika tidak valid, `403` jika di luar wilayah/bukan petugas pengambilan).

### `POST /api/mobile/petugas/pengambilan-sampah` (`throttle:sensitive-api`)
- Multipart form-data: `wajib_retribusi_id` atau `tps_id`, `volume_sampah` (`sedikit|normal|penuh|sangat_penuh`), `catatan`?, `metode_verifikasi` (`qr_scan|manual`), `foto_bukti`? (file gambar `jpg/jpeg/png` maks 5MB).
- Mengembalikan `409` jika target sudah dicatat pengambilannya pada tanggal hari ini.

---

## 5. Standar Error Response
Seluruh endpoint API mengembalikan format konsisten:
```json
{
  "success": false,
  "message": "Pesan ringkas yang aman untuk pengguna",
  "errors": { "field": ["Pesan validasi"] }
}
```
Pada environment production (`APP_DEBUG=false`), pesan exception internal tidak pernah diekspos ke client.
