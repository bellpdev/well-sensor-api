<?php

namespace App\Console\Commands;

use App\Models\Well;
use App\Services\SensorSimulationService;
use Illuminate\Console\Command;

class SimulateSensorData extends Command
{
    protected $signature = 'sensor:simulate
        {--mode=drilling : drilling atau casing_trip}
        {--interval=2 : Jeda dalam detik (boleh pecahan, minimal 0.1)}
        {--well= : Hanya satu well_code}
        {--once : Jalankan satu putaran lalu berhenti}
        {--ticks=0 : Jumlah putaran; 0 berarti berjalan terus}';

    protected $description = 'Simulasi polling sensor dari dataset CSV yang telah diimport';

    public function handle(SensorSimulationService $simulator): int
    {
        $mode = strtolower((string) $this->option('mode'));
        $rawInterval = (string) $this->option('interval');
        $rawTicks = (string) $this->option('ticks');

        if (! in_array($mode, ['drilling', 'casing_trip'], true)
            || ! is_numeric($rawInterval) || (float) $rawInterval < 0.1 || (float) $rawInterval > 3600
            || ! ctype_digit($rawTicks)) {
            $this->error('Parameter salah. Mode drilling/casing_trip; interval 0.1..3600; ticks bilangan bulat >= 0.');
            return self::FAILURE;
        }

        $interval = (float) $rawInterval;
        $maxTicks = $this->option('once') ? 1 : (int) $rawTicks;
        $onlyWell = $this->option('well');

        if ($onlyWell && ! Well::where('well_code', $onlyWell)->exists()) {
            $this->error("Well {$onlyWell} tidak ditemukan.");
            return self::FAILURE;
        }

        $this->info("Simulator {$mode} dimulai; tekan Ctrl+C untuk berhenti.");
        $round = 0;
        while (true) {
            $wells = Well::active()->when($onlyWell, fn ($q) => $q->where('well_code', $onlyWell))->get();
            if ($wells->isEmpty()) {
                $this->warn('Tidak ada well aktif yang cocok.');
            }

            foreach ($wells as $well) {
                try {
                    $log = $simulator->tick($well, $mode);
                    if ($log) {
                        $this->line("{$well->well_code} | {$mode} | sensor #{$log->id} | MD {$log->md}");
                    } else {
                        $this->warn("{$well->well_code} belum punya dataset {$mode}.");
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $this->error("{$well->well_code}: gagal menyimpan log sensor (lihat log aplikasi).");
                    return self::FAILURE;
                }
            }

            $round++;
            if ($maxTicks > 0 && $round >= $maxTicks) {
                return self::SUCCESS;
            }
            usleep((int) ($interval * 1000000));
        }
    }
}
