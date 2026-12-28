<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\RealtimeSensorLog;
use App\Models\Well;

class DashboardController extends Controller
{
    public function overview()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'companies' => Company::count(),
                'wells' => Well::count(),
                'active_wells' => Well::active()->count(),
                'inactive_wells' => Well::where('status', 'inactive')->count(),
                'sensor_logs' => RealtimeSensorLog::count(),
                'latest_recorded_at' => RealtimeSensorLog::max('recorded_at'),
            ],
        ]);
    }
}
