<?php

namespace App\Console\Commands;

use App\Models\RawWellDataset;
use App\Models\SensorSimulationCursor;
use App\Models\Well;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportCsvToRawDataset extends Command
{
    protected $signature = 'dataset:import {well_code} {csv_file} {--type=drilling : drilling atau casing_trip}';

    protected $description = 'Import CSV sensor dengan validasi dan atomic replace';

    private const METRICS = [
        'blockpos', 'bitdepth', 'md', 'hookload', 'mudflowin', 'rop',
        'rpm', 'torqa', 'stppress', 'woba', 'speeddown', 'speedup',
    ];

    public function handle(): int
    {
        $wellCode = (string) $this->argument('well_code');
        $relativePath = str_replace('\\', '/', (string) $this->argument('csv_file'));
        $type = strtolower((string) $this->option('type'));

        if (! in_array($type, ['drilling', 'casing_trip'], true)) {
            $this->error('Tipe harus drilling atau casing_trip.');
            return self::FAILURE;
        }
        // Tidak mengizinkan path absolut atau path traversal.
        if (str_starts_with($relativePath, '/') || preg_match('/^[A-Za-z]:/', $relativePath)
            || in_array('..', explode('/', $relativePath), true)) {
            $this->error('Gunakan path relatif dari storage/app atau storage.');
            return self::FAILURE;
        }

        // Kompatibel dengan dataset lama yang ditempatkan di storage/WELL_A.csv.
        $candidate = storage_path('app/'.$relativePath);
        if (! is_file($candidate)) {
            $candidate = storage_path($relativePath);
        }
        $root = realpath(storage_path());
        $path = realpath($candidate);
        if (! $path || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR) || ! is_file($path)) {
            $this->error('File CSV tidak ditemukan di dalam direktori storage.');
            return self::FAILURE;
        }

        $well = Well::where('well_code', $wellCode)->first();
        if (! $well) {
            $this->error("Well {$wellCode} tidak ditemukan.");
            return self::FAILURE;
        }

        $file = fopen($path, 'rb');
        if ($file === false) {
            $this->error('Gagal membuka CSV.');
            return self::FAILURE;
        }

        try {
            $header = fgetcsv($file);
            if (! is_array($header)) {
                throw new RuntimeException('CSV kosong atau header tidak ada.');
            }
            $header = array_map(static fn ($field) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $field))), $header);
            if (count($header) !== count(array_unique($header)) || ! in_array('bitdepth', $header, true)
                || ! in_array('md', $header, true) || (! in_array('hookload', $header, true) && ! in_array('hklda', $header, true))) {
                throw new RuntimeException('Header CSV duplikat atau kolom wajib bitdepth, md, hookload/hklda tidak ada.');
            }

            $total = DB::transaction(function () use ($file, $header, $well, $type) {
                // Delete berada DI DALAM transaksi: jika satu baris rusak seluruh data lama dipertahankan.
                RawWellDataset::where('well_id', $well->id)->where('activity_type', $type)->delete();
                $batch = [];
                $line = 1;
                $sequence = 0;
                $now = now();

                while (($row = fgetcsv($file)) !== false) {
                    $line++;
                    if (count($row) === 1 && trim((string) $row[0]) === '') {
                        continue;
                    }
                    if (count($row) !== count($header)) {
                        throw new RuntimeException("Baris {$line}: jumlah kolom tidak sesuai header.");
                    }
                    $record = array_combine($header, $row);
                    $values = [
                        'well_id' => $well->id,
                        'activity_type' => $type,
                        'sequence_number' => ++$sequence,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    foreach (self::METRICS as $field) {
                        $raw = $field === 'hookload'
                            ? ($record['hookload'] ?? $record['hklda'] ?? '')
                            : ($record[$field] ?? '');
                        $raw = trim((string) $raw);
                        if ($raw === '') {
                            $values[$field] = 0.0;
                        } elseif (is_numeric($raw) && is_finite((float) $raw)) {
                            $values[$field] = (float) $raw;
                        } else {
                            throw new RuntimeException("Baris {$line}: {$field} bukan angka valid.");
                        }
                    }
                    $batch[] = $values;
                    if (count($batch) >= 500) {
                        RawWellDataset::insert($batch);
                        $batch = [];
                    }
                }
                if ($sequence < 1) {
                    throw new RuntimeException('CSV tidak punya data sensor.');
                }
                if ($batch) {
                    RawWellDataset::insert($batch);
                }
                SensorSimulationCursor::updateOrCreate(
                    ['well_id' => $well->id, 'activity_type' => $type],
                    ['next_sequence' => 1]
                );

                return $sequence;
            }, 3);

            $this->info("Berhasil mengimpor {$total} baris untuk {$wellCode} ({$type}); cursor direset.");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Import dibatalkan, data lama tidak berubah: '.$e->getMessage());
            return self::FAILURE;
        } finally {
            fclose($file);
        }
    }
}
