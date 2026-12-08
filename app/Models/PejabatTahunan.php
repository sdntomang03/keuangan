<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PejabatTahunan extends Model
{
    protected $fillable = [
        'sekolah_id',
        'tahun',
        'jabatan',
        'nama',
        'nip',
        'bank',
        'no_rekening',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
        ];
    }

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }
}
