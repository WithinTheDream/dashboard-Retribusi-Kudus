<?php

namespace App\Console\Commands;

use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\WajibRetribusi;
use App\Services\FcmNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateTagihanBulanan extends Command
{
    protected $signature = 'tagihan:generate {--month=} {--year=}';

    protected $description = 'Generate tagihan bulanan untuk semua wajib retribusi aktif menggunakan tarif aktif sesuai periode';

    public function handle(FcmNotificationService $fcm): int
    {
        $bulan = $this->option('month') !== null ? (int) $this->option('month') : Carbon::now()->month;
        $tahun = $this->option('year') !== null ? (int) $this->option('year') : Carbon::now()->year;

        if ($bulan < 1 || $bulan > 12 || $tahun < 2020 || $tahun > 2099) {
            $this->error("Parameter bulan ({$bulan}) atau tahun ({$tahun}) tidak valid.");

            return self::FAILURE;
        }

        $this->info("Memulai generate tagihan untuk Bulan: {$bulan}, Tahun: {$tahun}");

        $wajibRetribusis = WajibRetribusi::with('jenisRetribusi')
            ->where('status_aktif', true)
            ->orderBy('id')
            ->get();

        if ($wajibRetribusis->isEmpty()) {
            $this->warn('Tidak ada data wajib retribusi yang aktif.');

            return self::SUCCESS;
        }

        $countCreated = 0;
        $countSkipped = 0;
        $countNoTarif = 0;
        $tarifCache = [];

        foreach ($wajibRetribusis as $wr) {
            $exists = Tagihan::where('wajib_retribusi_id', $wr->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->exists();

            if ($exists) {
                $countSkipped++;

                continue;
            }

            $jenisId = (int) $wr->jenis_retribusi_id;
            if (! array_key_exists($jenisId, $tarifCache)) {
                $tarifCache[$jenisId] = Tarif::resolveActiveTarif($jenisId, $tahun);
            }

            $tarif = $tarifCache[$jenisId];
            if (! $tarif || $tarif->nominal <= 0) {
                $countNoTarif++;
                $this->warn("Melewati WR #{$wr->id} ({$wr->nama_lengkap}): tidak ada tarif aktif periode <= {$tahun} untuk jenis retribusi ID {$jenisId}.");

                continue;
            }

            $nomorTagihan = self::formatNomorTagihan($tahun, $bulan, $wr->id);

            $tagihan = Tagihan::firstOrCreate(
                [
                    'wajib_retribusi_id' => $wr->id,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                ],
                [
                    'nomor_tagihan' => $nomorTagihan,
                    'nominal' => $tarif->nominal,
                    'status' => 'belum_bayar',
                ]
            );

            if ($tagihan->wasRecentlyCreated) {
                $countCreated++;
                if ($wr->user_id) {
                    $fcm->sendToUser(
                        $wr->user_id,
                        FcmNotificationService::TYPE_TAGIHAN,
                        'Tagihan Retribusi Baru',
                        "Tagihan retribusi bulan {$bulan}/{$tahun} sebesar Rp ".number_format($tarif->nominal, 0, ',', '.').' telah terbit.',
                        ['tagihan_id' => $tagihan->id, 'nomor_tagihan' => $tagihan->nomor_tagihan]
                    );
                }
            } else {
                $countSkipped++;
            }
        }

        $this->info("Selesai. Dibuat: {$countCreated}, Dilewati (sudah ada): {$countSkipped}, Tanpa tarif aktif: {$countNoTarif}.");

        return self::SUCCESS;
    }

    public static function formatNomorTagihan(int $tahun, int $bulan, int $wrId): string
    {
        return 'INV-'.$tahun.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'-'.str_pad((string) $wrId, 6, '0', STR_PAD_LEFT);
    }
}
