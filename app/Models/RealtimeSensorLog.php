<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealtimeSensorLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'well_id', 'activity_type', 'blockpos', 'bitdepth', 'md', 'hookload',
        'mudflowin', 'rop', 'rpm', 'torqa', 'stppress', 'woba', 'speeddown',
        'speedup', 'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function well(): BelongsTo
    {
        return $this->belongsTo(Well::class);
    }
}
