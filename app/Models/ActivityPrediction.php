<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'well_id', 'bitdepth', 'md', 'hookload', 'mudflowin', 'rpm', 'torqa',
        'woba', 'blockpos', 'rop', 'stppress', 'prediction_code',
        'prediction_label', 'confidence', 'confidence_level', 'probabilities',
        'rule_signals',
    ];

    protected $casts = ['probabilities' => 'array', 'rule_signals' => 'array'];

    public function well(): BelongsTo
    {
        return $this->belongsTo(Well::class);
    }
}
