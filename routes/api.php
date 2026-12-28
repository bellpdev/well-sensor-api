<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SensorController;
use App\Http\Controllers\Api\WellController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/auth/logout', [AuthController::class, 'logout']);
});

Route::get('/health', fn () => response()->json(['status' => 'success', 'data' => ['service' => 'sensor-api', 'state' => 'ok']]));
// Default public demi kompatibilitas frontend lama; atur SENSOR_PUBLIC_READS=false di production.
Route::middleware(config('sensor.public_reads') ? [] : ['auth:sanctum'])->group(function () {
    Route::get('/dashboard/overview', [DashboardController::class, 'overview']);

    Route::get('/companies', [CompanyController::class, 'index']);
    Route::get('/companies/{company}', [CompanyController::class, 'show']);
    Route::get('/wells', [WellController::class, 'index']);
    Route::get('/wells/{well}', [WellController::class, 'show']);

    Route::prefix('wells/{wellId}/sensor')->where(['wellId' => '[0-9]+'])->group(function () {
        Route::get('/latest', [SensorController::class, 'getLatestSensor']);
        Route::get('/logs', [SensorController::class, 'getSensorLogs']);
        Route::get('/stream', [SensorController::class, 'getSensorStream']);
        Route::get('/history', [SensorController::class, 'getSensorHistory']);
        Route::get('/summary', [SensorController::class, 'getSensorSummary']);
        Route::get('/export', [SensorController::class, 'exportSensorHistory']);
    });
});

// Endpoint mutasi diproteksi; gunakan SENSOR_PROTECT_WRITES=false hanya untuk demo lokal.
Route::middleware(config('sensor.protect_writes') ? ['auth:sanctum'] : [])->group(function () {
    Route::post('/companies', [CompanyController::class, 'store']);
    Route::match(['put', 'patch'], '/companies/{company}', [CompanyController::class, 'update']);
    Route::delete('/companies/{company}', [CompanyController::class, 'destroy']);

    Route::post('/wells', [WellController::class, 'store']);
    Route::match(['put', 'patch'], '/wells/{well}', [WellController::class, 'update']);
    Route::delete('/wells/{well}', [WellController::class, 'destroy']);
});
