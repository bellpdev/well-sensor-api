<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CasingPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'well_id', 'bitdepth', 'md', 'speeddown', 'speedup', 'stppress',
        'mudflowin', 'hklda', 'blockpos', 'prediction_code',
        'prediction_label', 'confidence', 'confidence_level', 'probabilities',
    ];

    protected $casts = ['probabilities' => 'array'];

    public function well(): BelongsTo
    {
        return $this->belongsTo(Well::class);
    }
}
