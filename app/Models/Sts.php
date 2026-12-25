<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\TutupBukuService;

class Sts extends Model
{
    protected $table = 'sts';

    protected $guarded = ['id'];

    protected static function booted()
    {
        $ensureOpen = function (Sts $sts) {
            app(TutupBukuService::class)->ensureOpen((int) $sts->anggaran_id, (int) $sts->tw);
        };

        static::creating($ensureOpen);
        static::updating($ensureOpen);
        static::deleting($ensureOpen);
    }

    public function anggaran()
    {
        return $this->belongsTo(Anggaran::class);
    }
}
