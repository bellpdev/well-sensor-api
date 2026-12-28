<?php

namespace App\Services;

use App\Models\RawWellDataset;
use App\Models\RealtimeSensorLog;
use App\Models\SensorSimulationCursor;
use App\Models\Well;
use Illuminate\Support\Facades\DB;

class SensorSimulationService
{
    private const FIELDS = [
        'blockpos', 'bitdepth', 'md', 'hookload', 'mudflowin', 'rop',
        'rpm', 'torqa', 'stppress', 'woba', 'speeddown', 'speedup',
    ];

    public function tick(Well $well, string $mode): ?RealtimeSensorLog
    {
        return DB::transaction(function () use ($well, $mode) {
            // Cursor per well+mode disimpan permanen, tidak hilang ketika command restart.
            // Jalankan hanya satu worker per mode atau gunakan locking terdistribusi.
            $cursor = SensorSimulationCursor::firstOrCreate(
                ['well_id' => $well->id, 'activity_type' => $mode],
                ['next_sequence' => 1]
            );
            $cursor = SensorSimulationCursor::whereKey($cursor->id)->lockForUpdate()->firstOrFail();

            $base = RawWellDataset::where('well_id', $well->id)->where('activity_type', $mode);
            $raw = (clone $base)->where('sequence_number', '>=', $cursor->next_sequence)
                ->orderBy('sequence_number')->first()
                ?? (clone $base)->orderBy('sequence_number')->first();

            if (! $raw) {
                return null;
            }

            $attributes = [
                'well_id' => $well->id,
                'activity_type' => $mode,
                'recorded_at' => now(),
            ];
            foreach (self::FIELDS as $field) {
                $attributes[$field] = $raw->{$field};
            }

            $log = RealtimeSensorLog::create($attributes);
            $cursor->update(['next_sequence' => $raw->sequence_number + 1]);

            return $log;
        }, 3);
    }
}
