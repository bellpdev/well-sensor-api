<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SensorSimulationCursor extends Model
{
    protected $fillable = ['well_id', 'activity_type', 'next_sequence'];

    public function well(): BelongsTo
    {
        return $this->belongsTo(Well::class);
    }
}
