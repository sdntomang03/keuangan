<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\TutupBukuService;

class Pajak extends Model
{
    protected $fillable = ['belanja_id', 'dasar_pajak_id', 'nominal', 'is_terima', 'is_setor'];

    protected static function booted()
    {
        $ensureOpen = function (Pajak $pajak) {
            $belanja = $pajak->belanja()->first();
            if ($belanja) {
                app(TutupBukuService::class)->ensureOpen((int) $belanja->anggaran_id, (int) $belanja->tw);
            }
        };

        static::creating($ensureOpen);
        static::updating($ensureOpen);
        static::deleting($ensureOpen);
    }

    public function belanja()
    {
        return $this->belongsTo(Belanja::class);
    }

    public function masterPajak()
    {

        return $this->belongsTo(DasarPajak::class, 'dasar_pajak_id');
    }
}
