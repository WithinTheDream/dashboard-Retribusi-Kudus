<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Desa;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\MidtransTransaction;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\PengambilanSampah;
use App\Models\PenugasanWilayah;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setoran;
use App\Models\SetoranDetail;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Dedicated Manual Testing Seeder.
 * HANYA dapat dijalankan pada environment `local` atau `testing`.
 * Menggunakan data 100% fiktif dan idempoten (updateOrCreate / firstOrCreate).
 */
class ManualTestingSeeder extends Seeder
{
    public const TEST_PASSWORD = 'Password123!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException(
                'ManualTestingSeeder dilarang dijalankan di luar environment local/testing!'
            );
        }

        // 1. Pastikan master role, permission, wilayah, dan jenis retribusi tersedia (aman dijalankan berulang)
        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
        ]);

        if (Kecamatan::count() === 0) {
            $this->call(KecamatanSeeder::class);
        }
        if (Desa::count() === 0) {
            $this->call(DesaSeeder::class);
        }
        if (JenisRetribusi::count() === 0) {
            $this->call(JenisRetribusiSeeder::class);
        }

        // 2. Custom Role terbatas (Auditor Monitoring)
        $customRole = Role::updateOrCreate(
            ['name' => 'auditor_testing'],
            [
                'display_name' => 'Auditor Testing (Terbatas)',
                'description' => 'Custom role read-only khusus pengujian permission terbatas.',
                'is_system' => false,
            ]
        );
        $customRole->permissions()->sync(
            Permission::whereIn('name', ['dashboard.view', 'laporan.view', 'audit.view'])
                ->pluck('id')
                ->all()
        );

        // 3. Ambil seluruh role
        $roles = Role::pluck('id', 'name');

        // 4. Buat 10 akun testing lengkap
        $superAdmin = $this->upsertUser('qa_superadmin', 'Super Admin QA', 'qa.superadmin@retribusikudus.test', '081100000001', 'super_admin', $roles['super_admin']);
        $adminDinas = $this->upsertUser('qa_admindinas', 'Admin Dinas QA', 'qa.admindinas@retribusikudus.test', '081100000002', 'admin_dinas', $roles['admin_dinas']);
        $bendahara = $this->upsertUser('qa_bendahara', 'Bendahara QA', 'qa.bendahara@retribusikudus.test', '081100000003', 'bendahara', $roles['bendahara']);
        $this->upsertUser('qa_pimpinan', 'Pimpinan QA', 'qa.pimpinan@retribusikudus.test', '081100000004', 'pimpinan', $roles['pimpinan']);
        $this->upsertUser('qa_auditor', 'Auditor Custom QA', 'qa.auditor@retribusikudus.test', '081100000005', 'auditor_testing', $customRole->id);

        $petugasA = $this->upsertUser('qa_petugas_a', 'Petugas A (Bae - Penagihan & Pengambilan)', 'qa.petugasa@retribusikudus.test', '081100000011', 'petugas', $roles['petugas']);
        $petugasB = $this->upsertUser('qa_petugas_b', 'Petugas B (Dawe - Penagihan Saja)', 'qa.petugasb@retribusikudus.test', '081100000012', 'petugas', $roles['petugas']);
        $petugasC = $this->upsertUser('qa_petugas_c', 'Petugas C (Bae - Pengambilan Saja)', 'qa.petugasc@retribusikudus.test', '081100000013', 'petugas', $roles['petugas']);

        $wargaA = $this->upsertUser('qa_warga_a', 'Warga A (WR Aktif Bae)', 'qa.wargaa@retribusikudus.test', '081100000021', 'user', $roles['user']);
        $wargaB = $this->upsertUser('qa_warga_b', 'Warga B (Pengajuan Baru)', 'qa.wargab@retribusikudus.test', '081100000022', 'user', $roles['user']);
        $wargaDawe = $this->upsertUser('qa_warga_dawe', 'Warga Dawe (WR Aktif Dawe)', 'qa.wargadawe@retribusikudus.test', '081100000023', 'user', $roles['user']);

        // 5. Wilayah Testing (Kecamatan & Desa)
        $kecBae = Kecamatan::firstOrCreate(['kecamatan' => 'Bae']);
        $kecDawe = Kecamatan::firstOrCreate(['kecamatan' => 'Dawe']);
        $kecKota = Kecamatan::firstOrCreate(['kecamatan' => 'Kota']);

        $desaDersalam = Desa::firstOrCreate(['kec_id' => $kecBae->id, 'desa' => 'Dersalam']);
        $desaKarangbener = Desa::firstOrCreate(['kec_id' => $kecBae->id, 'desa' => 'Karangbener']);
        $desaColo = Desa::firstOrCreate(['kec_id' => $kecDawe->id, 'desa' => 'Colo']);
        Desa::firstOrCreate(['kec_id' => $kecKota->id, 'desa' => 'Barongan']);

        // 6. Penugasan Wilayah Petugas (berbeda wilayah & tipe penugasan)
        PenugasanWilayah::updateOrCreate(
            ['user_id' => $petugasA->id, 'kecamatan_id' => $kecBae->id],
            ['desa_id' => null, 'rw' => null, 'tipe_penugasan' => 'keduanya']
        );
        PenugasanWilayah::updateOrCreate(
            ['user_id' => $petugasB->id, 'kecamatan_id' => $kecDawe->id],
            ['desa_id' => $desaColo->id, 'rw' => '001', 'tipe_penugasan' => 'penagihan']
        );
        PenugasanWilayah::updateOrCreate(
            ['user_id' => $petugasC->id, 'kecamatan_id' => $kecBae->id],
            ['desa_id' => $desaDersalam->id, 'rw' => null, 'tipe_penugasan' => 'pengambilan']
        );

        // 7. Jenis Retribusi & Tarif (aktif 2026, nonaktif 2024, dan kategori tanpa tarif aktif)
        $jenisRt = JenisRetribusi::firstOrCreate(['kode' => 'RT'], ['nama' => 'Rumah Tangga']);
        $jenisUmkm = JenisRetribusi::firstOrCreate(['kode' => 'UMKM'], ['nama' => 'Usaha Mikro / Warung']);
        $jenisNoTarif = JenisRetribusi::firstOrCreate(['kode' => 'QA_NOTARIF'], ['nama' => 'Kategori Tanpa Tarif (Testing)']);

        Tarif::updateOrCreate(
            ['jenis_retribusi_id' => $jenisRt->id, 'periode' => 2024],
            ['nominal' => 10000, 'satuan' => 'bulan', 'is_aktif' => false]
        );
        Tarif::updateOrCreate(
            ['jenis_retribusi_id' => $jenisRt->id, 'periode' => 2026],
            ['nominal' => 15000, 'satuan' => 'bulan', 'is_aktif' => true]
        );
        Tarif::updateOrCreate(
            ['jenis_retribusi_id' => $jenisUmkm->id, 'periode' => 2026],
            ['nominal' => 30000, 'satuan' => 'bulan', 'is_aktif' => true]
        );

        // 8. Master TPS dengan QR Code testing deterministik
        $tpsBae = Tps::updateOrCreate(
            ['kode_tps' => 'TPS-BAE-001'],
            [
                'qr_code' => 'TPSQR-TEST-BAE-001',
                'nama_tps' => 'TPS 3R Dersalam Bae',
                'alamat' => 'Jl. Lingkar Utara Dersalam, Kec. Bae, Kudus',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaDersalam->id,
                'latitude' => -6.7851200,
                'longitude' => 110.8584100,
                'kapasitas' => '15 m3',
                'jadwal_hari' => 'Senin, Rabu, Jumat',
                'interval_hari' => 2,
                'status_aktif' => true,
            ]
        );

        $tpsDawe = Tps::updateOrCreate(
            ['kode_tps' => 'TPS-DAWE-001'],
            [
                'qr_code' => 'TPSQR-TEST-DAWE-01',
                'nama_tps' => 'TPS Colo Dawe',
                'alamat' => 'Jl. Raya Muria Colo, Kec. Dawe, Kudus',
                'kecamatan_id' => $kecDawe->id,
                'desa_id' => $desaColo->id,
                'latitude' => -6.6675000,
                'longitude' => 110.8923000,
                'kapasitas' => '10 m3',
                'jadwal_hari' => 'Selasa, Jumat',
                'interval_hari' => 3,
                'status_aktif' => true,
            ]
        );

        // 9. Dummy Private KTP PNG (1x1 valid PNG, 100% fiktif)
        $dummyPngPath = 'private_dokumen_pengajuan/qa_ktp_dummy.png';
        if (! Storage::disk('local')->exists($dummyPngPath)) {
            $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
            Storage::disk('local')->put($dummyPngPath, $pngBytes);
        }

        // 10. Pengajuan dengan berbagai status (disetujui, menunggu, ditolak, perbaikan)
        $pengajuanA = PengajuanWajibRetribusi::updateOrCreate(
            ['nomor_pengajuan' => 'REG-QA-202609-0001'],
            [
                'user_id' => $wargaA->id,
                'jenis_retribusi_id' => $jenisRt->id,
                'nik' => '3319000000000001',
                'nama_lengkap' => 'Warga A (WR Aktif Bae)',
                'nama_usaha' => null,
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaDersalam->id,
                'alamat' => 'Jl. Kampus UMK No. 10, Dersalam',
                'rt' => '001',
                'rw' => '002',
                'latitude' => -6.7862000,
                'longitude' => 110.8591000,
                'no_hp' => '081100000021',
                'status_pengajuan' => 'disetujui',
                'catatan_admin' => 'Data fiktif QA telah disetujui.',
            ]
        );
        DokumenPengajuan::firstOrCreate(
            ['pengajuan_id' => $pengajuanA->id, 'jenis_dokumen' => 'KTP'],
            ['file_path' => $dummyPngPath]
        );
        HistoriPengajuan::firstOrCreate(
            ['pengajuan_id' => $pengajuanA->id, 'status' => 'disetujui'],
            ['catatan' => 'Disetujui saat seed testing', 'user_id' => $adminDinas->id]
        );

        $pengajuanB = PengajuanWajibRetribusi::updateOrCreate(
            ['nomor_pengajuan' => 'REG-QA-202609-0002'],
            [
                'user_id' => $wargaB->id,
                'jenis_retribusi_id' => $jenisUmkm->id,
                'nik' => '3319000000000002',
                'nama_lengkap' => 'Warga B (Pengajuan Menunggu)',
                'nama_usaha' => 'Warung Kopi Testing',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaKarangbener->id,
                'alamat' => 'Jl. Karangbener No. 22',
                'rt' => '002',
                'rw' => '003',
                'latitude' => -6.7910000,
                'longitude' => 110.8650000,
                'no_hp' => '081100000022',
                'status_pengajuan' => 'menunggu',
                'catatan_admin' => null,
            ]
        );
        DokumenPengajuan::firstOrCreate(
            ['pengajuan_id' => $pengajuanB->id, 'jenis_dokumen' => 'KTP'],
            ['file_path' => $dummyPngPath]
        );
        HistoriPengajuan::firstOrCreate(
            ['pengajuan_id' => $pengajuanB->id, 'status' => 'menunggu'],
            ['catatan' => 'Pengajuan baru menunggu review admin', 'user_id' => $wargaB->id]
        );

        PengajuanWajibRetribusi::updateOrCreate(
            ['nomor_pengajuan' => 'REG-QA-202609-0003'],
            [
                'user_id' => $wargaB->id,
                'jenis_retribusi_id' => $jenisRt->id,
                'nik' => '3319000000000002',
                'nama_lengkap' => 'Warga B (Riwayat Ditolak)',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaKarangbener->id,
                'alamat' => 'Jl. Karangbener Lama',
                'rt' => '001',
                'rw' => '001',
                'latitude' => -6.7920000,
                'longitude' => 110.8660000,
                'no_hp' => '081100000022',
                'status_pengajuan' => 'ditolak',
                'catatan_admin' => 'Foto KTP buram (contoh data ditolak).',
            ]
        );

        $pengajuanDawe = PengajuanWajibRetribusi::updateOrCreate(
            ['nomor_pengajuan' => 'REG-QA-202609-0004'],
            [
                'user_id' => $wargaDawe->id,
                'jenis_retribusi_id' => $jenisRt->id,
                'nik' => '3319000000000003',
                'nama_lengkap' => 'Warga Dawe (WR Aktif Dawe)',
                'kecamatan_id' => $kecDawe->id,
                'desa_id' => $desaColo->id,
                'alamat' => 'Jl. Wisata Colo No. 5',
                'rt' => '001',
                'rw' => '001',
                'latitude' => -6.6680000,
                'longitude' => 110.8930000,
                'no_hp' => '081100000023',
                'status_pengajuan' => 'disetujui',
                'catatan_admin' => 'Disetujui untuk pengujian lintas wilayah.',
            ]
        );

        // Pengajuan untuk WR tanpa tarif aktif (edge case generate tagihan)
        $pengajuanNoTarif = PengajuanWajibRetribusi::updateOrCreate(
            ['nomor_pengajuan' => 'REG-QA-202609-0005'],
            [
                'user_id' => $superAdmin->id,
                'jenis_retribusi_id' => $jenisNoTarif->id,
                'nik' => '3319000000000005',
                'nama_lengkap' => 'Objek Tanpa Tarif QA',
                'nama_usaha' => 'Gudang Tanpa Tarif',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaDersalam->id,
                'alamat' => 'Jl. Industri QA No. 9',
                'rt' => '001',
                'rw' => '001',
                'latitude' => -6.7870000,
                'longitude' => 110.8600000,
                'no_hp' => '081100000099',
                'status_pengajuan' => 'disetujui',
                'catatan_admin' => 'Khusus uji kategori tanpa tarif aktif.',
            ]
        );

        // 11. Wajib Retribusi dengan QR Code deterministik
        $wrA = WajibRetribusi::updateOrCreate(
            ['pengajuan_id' => $pengajuanA->id],
            [
                'kode' => 'WR-QA-BAE-0001',
                'qr_code' => 'WRQR-TEST-WARGA-A01',
                'user_id' => $wargaA->id,
                'nik' => '3319000000000001',
                'nama_lengkap' => 'Warga A (WR Aktif Bae)',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaDersalam->id,
                'alamat' => 'Jl. Kampus UMK No. 10, Dersalam',
                'rt' => '001',
                'rw' => '002',
                'latitude' => -6.7862000,
                'longitude' => 110.8591000,
                'no_hp' => '081100000021',
                'jenis_retribusi_id' => $jenisRt->id,
                'tps_id' => $tpsBae->id,
                'status_aktif' => true,
            ]
        );

        $wrDawe = WajibRetribusi::updateOrCreate(
            ['pengajuan_id' => $pengajuanDawe->id],
            [
                'kode' => 'WR-QA-DAWE-0001',
                'qr_code' => 'WRQR-TEST-DAWE-0001',
                'user_id' => $wargaDawe->id,
                'nik' => '3319000000000003',
                'nama_lengkap' => 'Warga Dawe (WR Aktif Dawe)',
                'kecamatan_id' => $kecDawe->id,
                'desa_id' => $desaColo->id,
                'alamat' => 'Jl. Wisata Colo No. 5',
                'rt' => '001',
                'rw' => '001',
                'latitude' => -6.6680000,
                'longitude' => 110.8930000,
                'no_hp' => '081100000023',
                'jenis_retribusi_id' => $jenisRt->id,
                'tps_id' => $tpsDawe->id,
                'status_aktif' => true,
            ]
        );

        WajibRetribusi::updateOrCreate(
            ['pengajuan_id' => $pengajuanNoTarif->id],
            [
                'kode' => 'WR-QA-NOTARIF-01',
                'qr_code' => 'WRQR-TEST-NOTARIF01',
                'user_id' => $superAdmin->id,
                'nik' => '3319000000000005',
                'nama_lengkap' => 'Objek Tanpa Tarif QA',
                'nama_usaha' => 'Gudang Tanpa Tarif',
                'kecamatan_id' => $kecBae->id,
                'desa_id' => $desaDersalam->id,
                'alamat' => 'Jl. Industri QA No. 9',
                'rt' => '001',
                'rw' => '001',
                'latitude' => -6.7870000,
                'longitude' => 110.8600000,
                'no_hp' => '081100000099',
                'jenis_retribusi_id' => $jenisNoTarif->id,
                'tps_id' => $tpsBae->id,
                'status_aktif' => true,
            ]
        );

        // 12. Tagihan (belum_bayar, lunas tunai, lunas midtrans, dibatalkan)
        $tagihanLunasTunai = Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 6, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202606-000101', 'nominal' => 15000, 'status' => 'lunas']
        );
        $tagihanLunasMidtrans = Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 7, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202607-000101', 'nominal' => 15000, 'status' => 'lunas']
        );
        $tagihanLunasKemarin = Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 8, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202608-000101', 'nominal' => 15000, 'status' => 'lunas']
        );
        Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 9, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202609-000101', 'nominal' => 15000, 'status' => 'belum_bayar']
        );
        Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 10, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202610-000101', 'nominal' => 15000, 'status' => 'belum_bayar']
        );
        Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrA->id, 'bulan' => 5, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202605-000101', 'nominal' => 15000, 'status' => 'dibatalkan']
        );
        Tagihan::updateOrCreate(
            ['wajib_retribusi_id' => $wrDawe->id, 'bulan' => 9, 'tahun' => 2026],
            ['nomor_tagihan' => 'INV-202609-000201', 'nominal' => 15000, 'status' => 'belum_bayar']
        );

        // 13. Pembayaran Tunai (sudah disetor diterima, belum disetor kemarin, dan online Midtrans)
        $bayarTunaiSetor = Pembayaran::updateOrCreate(
            ['nomor_pembayaran' => 'BYR-QA-202606-0001'],
            [
                'idempotency_key' => 'qa-idem-tunai-0001',
                'tagihan_id' => $tagihanLunasTunai->id,
                'user_id' => $petugasA->id,
                'nominal_bayar' => 15000,
                'metode_pembayaran' => 'tunai',
                'status_pembayaran' => Pembayaran::STATUS_VALID,
                'waktu_bayar' => now()->subDays(5),
                'status_sync' => false,
                'is_setor' => true,
            ]
        );

        $bayarOnline = Pembayaran::updateOrCreate(
            ['nomor_pembayaran' => 'BYR-QA-202607-0002'],
            [
                'idempotency_key' => 'midtrans:RET-QA-202607-0001',
                'tagihan_id' => $tagihanLunasMidtrans->id,
                'user_id' => $wargaA->id,
                'nominal_bayar' => 15000,
                'metode_pembayaran' => 'midtrans_qris',
                'status_pembayaran' => Pembayaran::STATUS_VALID,
                'waktu_bayar' => now()->subDays(3),
                'status_sync' => false,
                'is_setor' => true,
                'midtrans_order_id' => 'RET-QA-202607-0001',
            ]
        );

        MidtransTransaction::updateOrCreate(
            ['order_id' => 'RET-QA-202607-0001'],
            [
                'tagihan_id' => $tagihanLunasMidtrans->id,
                'user_id' => $wargaA->id,
                'pembayaran_id' => $bayarOnline->id,
                'gross_amount' => 15000,
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'signature_verified' => true,
                'paid_at' => now()->subDays(3),
            ]
        );

        // Pembayaran tunai offline kemarin (is_setor = false -> siap diuji pada Rekap Setoran lintas hari!)
        $bayarKemarin = Pembayaran::updateOrCreate(
            ['nomor_pembayaran' => 'BYR-QA-KEMARIN-0003'],
            [
                'idempotency_key' => 'qa-idem-offline-kemarin-0003',
                'tagihan_id' => $tagihanLunasKemarin->id,
                'user_id' => $petugasA->id,
                'nominal_bayar' => 15000,
                'metode_pembayaran' => 'tunai',
                'status_pembayaran' => Pembayaran::STATUS_VALID,
                'waktu_bayar' => now()->subDay(),
                'status_sync' => true,
                'synced_at' => now(),
                'is_setor' => false,
            ]
        );

        // 14. Setoran contoh (diterima & ditolak histori)
        $setoranDiterima = Setoran::updateOrCreate(
            ['nomor_setoran' => 'SET-QA-202606-0001'],
            [
                'user_id' => $petugasA->id,
                'tanggal_setor' => now()->subDays(4)->toDateString(),
                'total_setoran' => 15000,
                'status_setoran' => 'diterima',
                'bendahara_id' => $bendahara->id,
                'waktu_verifikasi' => now()->subDays(4),
                'catatan' => 'Uang fisik sesuai (data testing diterima).',
            ]
        );
        SetoranDetail::updateOrCreate(
            ['setoran_id' => $setoranDiterima->id, 'pembayaran_id' => $bayarTunaiSetor->id],
            ['is_active' => true, 'active_pembayaran_id' => $bayarTunaiSetor->id]
        );

        $setoranDitolak = Setoran::updateOrCreate(
            ['nomor_setoran' => 'SET-QA-202608-0002'],
            [
                'user_id' => $petugasA->id,
                'tanggal_setor' => now()->subDay()->toDateString(),
                'total_setoran' => 15000,
                'status_setoran' => 'ditolak',
                'bendahara_id' => $bendahara->id,
                'waktu_verifikasi' => now()->subHours(12),
                'catatan' => 'Contoh setoran ditolak: uang fisik kurang, silakan setor ulang.',
            ]
        );
        SetoranDetail::updateOrCreate(
            ['setoran_id' => $setoranDitolak->id, 'pembayaran_id' => $bayarKemarin->id],
            ['is_active' => false, 'active_pembayaran_id' => null]
        );

        // 15. Riwayat Pengambilan Sampah 3 hari lalu (agar hari ini masih bisa dicatat tanpa bentrok 409)
        $tglPengambilan = now()->subDays(3)->toDateString();
        $pengambilanExisting = PengambilanSampah::where('target_key', 'warga:'.$wrA->id)
            ->whereDate('tanggal_pengambilan', $tglPengambilan)
            ->first();
        $pengambilanPayload = [
            'target_key' => 'warga:'.$wrA->id,
            'tanggal_pengambilan' => $tglPengambilan,
            'tipe_target' => 'warga',
            'wajib_retribusi_id' => $wrA->id,
            'tps_id' => $tpsBae->id,
            'petugas_id' => $petugasA->id,
            'waktu_pengambilan' => now()->subDays(3),
            'volume_sampah' => 'normal',
            'catatan' => 'Pengambilan rutin 3 hari lalu (data awal testing).',
            'metode_verifikasi' => 'qr_scan',
            'status_pengambilan' => 'selesai',
        ];
        if ($pengambilanExisting) {
            $pengambilanExisting->update($pengambilanPayload);
        } else {
            PengambilanSampah::create($pengambilanPayload);
        }

        // 16. Banner aktif & nonaktif (+ dummy gambar agar tidak 404 pada storage/public)
        $dummyBannerPath = 'banners/banner_qa_1.png';
        if (! Storage::disk('public')->exists($dummyBannerPath)) {
            $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
            Storage::disk('public')->put($dummyBannerPath, $pngBytes);
        }

        Banner::updateOrCreate(
            ['judul' => 'Tertib Retribusi Sampah Kudus 2026'],
            [
                'deskripsi' => 'Bayar retribusi bulanan tepat waktu melalui Petugas resmi atau Midtrans.',
                'gambar' => $dummyBannerPath,
                'is_active' => true,
                'urutan' => 1,
            ]
        );
        Banner::updateOrCreate(
            ['judul' => 'Banner Nonaktif (Testing)'],
            [
                'deskripsi' => 'Banner ini tidak boleh muncul di API mobile.',
                'gambar' => $dummyBannerPath,
                'is_active' => false,
                'urutan' => 99,
            ]
        );
    }

    private function upsertUser(
        string $username,
        string $nama,
        string $email,
        string $noHp,
        string $roleName,
        int $roleId
    ): User {
        return User::updateOrCreate(
            ['username' => $username],
            [
                'nama_lengkap' => $nama,
                'email' => $email,
                'no_hp' => $noHp,
                'password' => Hash::make(self::TEST_PASSWORD),
                'role' => $roleName,
                'role_id' => $roleId,
            ]
        );
    }
}
