<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWellRequest;
use App\Http\Requests\UpdateWellRequest;
use App\Models\Well;
use Illuminate\Http\Request;

class WellController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,inactive'],
            'company_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Well::with('company')->orderBy('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (! empty($filters['search'])) {
            $search = addcslashes($filters['search'], '%_\\');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('well_code', 'like', "%{$search}%");
            });
        }

        $wells = isset($filters['per_page'])
            ? $query->paginate($filters['per_page'])
            : $query->get();

        return response()->json(['status' => 'success', 'data' => $wells]);
    }

    public function store(StoreWellRequest $request)
    {
        $well = Well::create($request->validated());

        return response()->json([
            'status' => 'success', 'message' => 'Well berhasil ditambahkan',
            'data' => $well->load('company'),
        ], 201);
    }

    public function show(Well $well)
    {
        return response()->json(['status' => 'success', 'data' => $well->load('company')]);
    }

    public function update(UpdateWellRequest $request, Well $well)
    {
        $well->update($request->validated());

        return response()->json([
            'status' => 'success', 'message' => 'Well berhasil diperbarui',
            'data' => $well->refresh()->load('company'),
        ]);
    }

    public function destroy(Well $well)
    {
        // Data historis tidak seharusnya terhapus tanpa sengaja.
        if ($well->sensorLogs()->exists() || $well->rawDatasets()->exists()
            || $well->activityPredictions()->exists() || $well->casingPredictions()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Well masih memiliki dataset, sensor logs, atau predictions. Penghapusan ditolak.',
            ], 409);
        }

        $well->delete();
        return response()->json(['status' => 'success', 'message' => 'Well berhasil dihapus']);
    }
}
