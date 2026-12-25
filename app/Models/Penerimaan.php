<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\TutupBukuService;

class Penerimaan extends Model
{
    protected $fillable = ['tanggal', 'no_bukti', 'uraian', 'nominal', 'anggaran_id', 'user_id', 'tw'];

    protected static function booted()
    {
        $ensureOpen = function (Penerimaan $penerimaan) {
            app(TutupBukuService::class)->ensureOpen((int) $penerimaan->anggaran_id, (int) $penerimaan->tw);
        };

        static::creating($ensureOpen);
        static::updating($ensureOpen);
        static::deleting($ensureOpen);
    }
}
