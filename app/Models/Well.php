<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Well extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'name', 'well_code', 'section', 'status'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function rawDatasets(): HasMany
    {
        return $this->hasMany(RawWellDataset::class);
    }

    public function sensorLogs(): HasMany
    {
        return $this->hasMany(RealtimeSensorLog::class);
    }

    public function activityPredictions(): HasMany
    {
        return $this->hasMany(ActivityPrediction::class);
    }

    public function casingPredictions(): HasMany
    {
        return $this->hasMany(CasingPrediction::class);
    }

    public function simulationCursors(): HasMany
    {
        return $this->hasMany(SensorSimulationCursor::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
