<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RawWellDataset extends Model
{
    use HasFactory;

    protected $fillable = [
        'well_id', 'activity_type', 'sequence_number', 'blockpos', 'bitdepth', 'md',
        'hookload', 'mudflowin', 'rop', 'rpm', 'torqa', 'stppress', 'woba',
        'speeddown', 'speedup',
    ];

    public function well(): BelongsTo
    {
        return $this->belongsTo(Well::class);
    }
}
