<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RealtimeSensorLog;
use App\Models\Well;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SensorController extends Controller
{
    private const METRICS = [
        'blockpos', 'bitdepth', 'md', 'hookload', 'mudflowin', 'rop',
        'rpm', 'torqa', 'stppress', 'woba', 'speeddown', 'speedup',
    ];

    private function formatLogResponse(RealtimeSensorLog $log): array
    {
        $recordedAt = $log->recorded_at;

        return [
            'id' => $log->id,
            'well_id' => $log->well_id,
            'well_name' => $log->well?->name,
            'company_name' => $log->well?->company?->name,
            'well_status' => $log->well?->status,
            'section' => $log->well?->section,
            'activity_type' => $log->activity_type,
            'dt' => $recordedAt?->format('Y-m-d H:i:s'),
            'date' => $recordedAt?->format('Y-m-d'),
            'time' => $recordedAt?->format('H:i:s'),
            'blockpos' => (float) $log->blockpos,
            'bitdepth' => (float) $log->bitdepth,
            'md' => (float) $log->md,
            'hookload' => (float) $log->hookload,
            'hklda' => (float) $log->hookload,
            'mudflowin' => (float) $log->mudflowin,
            'rop' => (float) $log->rop,
            'rpm' => (float) $log->rpm,
            'torqa' => (float) $log->torqa,
            'stppress' => (float) $log->stppress,
            'woba' => (float) $log->woba,
            'speeddown' => (float) $log->speeddown,
            'speedup' => (float) $log->speedup,
            'recorded_at' => $log->recorded_at,
            'created_at' => $log->created_at,
            'updated_at' => $log->updated_at,
        ];
    }

    private function sensorQuery(int $wellId): Builder
    {
        Well::findOrFail($wellId);

        return RealtimeSensorLog::where('well_id', $wellId)->with('well.company');
    }

    /** Filter waktu menggunakan waktu database; rentang bersifat inklusif. */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['activity_type'])) {
            $query->where('activity_type', $filters['activity_type']);
        }
        if (isset($filters['date'])) {
            $query->whereDate('recorded_at', $filters['date']);
        }
        if (isset($filters['start_date'])) {
            $query->whereDate('recorded_at', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->whereDate('recorded_at', '<=', $filters['end_date']);
        }

        return $query;
    }

    private function historyFilters(Request $request): array
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'activity_type' => ['nullable', Rule::in(['drilling', 'casing_trip'])],
        ]);
        if (isset($filters['start_date'], $filters['end_date'])
            && $filters['end_date'] < $filters['start_date']) {
            throw ValidationException::withMessages([
                'end_date' => ['end_date harus sama dengan atau lebih baru dari start_date.'],
            ]);
        }

        return $filters;
    }

    public function getLatestSensor(int $wellId)
    {
        $latest = $this->sensorQuery($wellId)
            ->orderByDesc('recorded_at')->orderByDesc('id')->first();

        if (! $latest) {
            return response()->json(['status' => 'error', 'message' => 'Data sensor tidak ditemukan'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $this->formatLogResponse($latest)]);
    }

    public function getSensorLogs(Request $request, int $wellId)
    {
        $filters = $request->validate(['limit' => ['nullable', 'integer', 'between:1,500']]);
        $limit = $filters['limit'] ?? 100;

        $logs = $this->sensorQuery($wellId)
            ->orderByDesc('recorded_at')->orderByDesc('id')
            ->limit($limit)->get()->reverse()->values();

        return response()->json([
            'status' => 'success', 'total' => $logs->count(),
            'data' => $logs->map(fn ($log) => $this->formatLogResponse($log)),
        ]);
    }

    /** HTTP polling incremental, BUKAN Server-Sent Events atau WebSocket. */
    public function getSensorStream(Request $request, int $wellId)
    {
        $filters = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'between:1,500'],
        ]);
        $limit = $filters['limit'] ?? 100;
        $query = $this->sensorQuery($wellId);

        if (isset($filters['after_id'])) {
            $query->where('id', '>', $filters['after_id']);
        }

        // Limit+1 menunjukkan masih ada data tanpa melakukan COUNT seluruh tabel.
        $rows = $query->orderBy('id')->limit($limit + 1)->get();
        $hasMore = $rows->count() > $limit;
        $logs = $rows->take($limit)->values();

        return response()->json([
            'status' => 'success', 'total' => $logs->count(),
            'next_cursor' => $logs->last()?->id ?? (int) ($filters['after_id'] ?? 0),
            'has_more' => $hasMore,
            'data' => $logs->map(fn ($log) => $this->formatLogResponse($log)),
        ]);
    }

    public function getSensorHistory(Request $request, int $wellId)
    {
        $filters = array_merge($this->historyFilters($request), $request->validate([
            'per_page' => ['nullable', 'integer', 'between:1,200'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]));
        $query = $this->applyFilters($this->sensorQuery($wellId), $filters);
        $paginated = $query->orderByDesc('recorded_at')->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 100);
        $paginated->getCollection()->transform(fn ($log) => $this->formatLogResponse($log));

        return response()->json(['status' => 'success', 'data' => $paginated]);
    }

    public function getSensorSummary(Request $request, int $wellId)
    {
        $filters = array_merge($this->historyFilters($request), $request->validate([
            'metric' => ['nullable', Rule::in(self::METRICS)],
        ]));
        $metric = $filters['metric'] ?? 'md';
        $query = $this->applyFilters($this->sensorQuery($wellId), $filters);
        // metric selalu berasal dari allowlist, bukan SQL mentah dari pengguna.
        $stats = (clone $query)->selectRaw("COUNT(*) as sample_count, MIN({$metric}) as min_value, MAX({$metric}) as max_value, AVG({$metric}) as avg_value")->first();
        $latest = $query->orderByDesc('recorded_at')->orderByDesc('id')->first();

        return response()->json([
            'status' => 'success',
            'data' => [
                'metric' => $metric,
                'count' => (int) $stats->sample_count,
                'min' => $stats->min_value === null ? null : (float) $stats->min_value,
                'max' => $stats->max_value === null ? null : (float) $stats->max_value,
                'avg' => $stats->avg_value === null ? null : (float) $stats->avg_value,
                'latest' => $latest ? $this->formatLogResponse($latest) : null,
            ],
        ]);
    }

    public function exportSensorHistory(Request $request, int $wellId)
    {
        $filters = $this->historyFilters($request);
        // Cek well sebelum membuat stream; 404 harus dikirim sebelum response headers.
        $query = $this->applyFilters($this->sensorQuery($wellId), $filters);
        $filename = 'well-'.$wellId.'-sensor-history-'.now()->format('Ymd-His').'.csv';
        $maxRows = max(1, (int) config('sensor.max_export_rows', 100000));

        return response()->streamDownload(function () use ($query, $maxRows) {
            $out = fopen('php://output', 'w');
            $columns = array_merge(['id', 'well_id', 'activity_type', 'recorded_at'], self::METRICS);
            fputcsv($out, $columns);
            $remaining = $maxRows;

            // Chunk berdasarkan id; tidak memuat seluruh dataset ke RAM.
            $query->without('well.company')->chunkById(500, function ($logs) use ($out, $columns, &$remaining) {
                foreach ($logs as $log) {
                    if ($remaining-- <= 0) {
                        return false;
                    }
                    $row = [];
                    foreach ($columns as $column) {
                        $value = $column === 'recorded_at'
                            ? $log->recorded_at?->toDateTimeString()
                            : $log->{$column};
                        $row[] = $value;
                    }
                    fputcsv($out, $row);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
