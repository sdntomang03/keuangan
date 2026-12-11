<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolPriceRounding extends Model
{
    protected $fillable = [
        'sekolah_id',
        'tahun',
        'anggaran_type',
        'fallback_increment',
        'fallback_method',
    ];

    public function ranges(): HasMany
    {
        return $this->hasMany(SchoolPriceRoundingRange::class)->orderBy('min_price');
    }
}
