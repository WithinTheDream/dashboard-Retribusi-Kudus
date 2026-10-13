<?php

namespace App\Console\Commands;

use App\Models\WajibRetribusi;
use App\Services\TpsAssignmentService;
use Illuminate\Console\Command;

class AssignTpsToWajibRetribusi extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tps:assign-wajib-retribusi
                            {--force : Assign ulang ke semua record, termasuk yang sudah punya TPS}';

    /**
     * The console command description.
     */
    protected $description = 'Auto-assign TPS terdekat ke semua Wajib Retribusi berdasarkan koordinat / desa / kecamatan';

    public function handle(TpsAssignmentService $service): int
    {
        $forceReassign = $this->option('force');

        $query = WajibRetribusi::query();
        if (!$forceReassign) {
            $query->whereNull('tps_id');
        }

        $total = $query->count();

        if ($total === 0) {
            $this->info('Tidak ada Wajib Retribusi yang perlu di-assign.');
            $this->line('Gunakan --force untuk assign ulang semua record.');
            return self::SUCCESS;
        }

        $this->info("Memproses {$total} record Wajib Retribusi...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $assigned = 0;
        $failed   = 0;

        $query->chunk(50, function ($records) use ($service, $bar, &$assigned, &$failed) {
            foreach ($records as $wr) {
                $tps = $service->assignForWajibRetribusi($wr);
                if ($tps) {
                    $assigned++;
                } else {
                    $failed++;
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();

        $this->info("✅ Berhasil: {$assigned} record di-assign ke TPS.");
        if ($failed > 0) {
            $this->warn("⚠️  Gagal: {$failed} record tidak dapat di-assign (tidak ada TPS tersedia).");
        }

        return self::SUCCESS;
    }
}
