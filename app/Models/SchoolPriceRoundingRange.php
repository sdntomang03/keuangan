<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolPriceRoundingRange extends Model
{
    protected $fillable = [
        'min_price',
        'max_price',
        'increment',
        'method',
    ];

    public function rounding(): BelongsTo
    {
        return $this->belongsTo(SchoolPriceRounding::class, 'school_price_rounding_id');
    }
}
