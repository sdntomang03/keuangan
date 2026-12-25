<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anggaran extends Model
{
    protected $fillable = [
        'sekolah_id', // Penting!
        'nama_anggaran', // misal: BOS Reguler
        'tahun',
        'singkatan',
        'is_aktif', // aktif/nonaktif
        'jenis_penyesuaian_pagu',
    ];

    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function tutupBukus(): HasMany
    {
        return $this->hasMany(TutupBuku::class);
    }
}
