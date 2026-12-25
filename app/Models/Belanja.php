<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\TutupBukuService;

class Belanja extends Model
{
    const STATUS_DRAFT = 'draft';

    const STATUS_POSTED = 'posted';

    const STATUS_DELETED = 'deleted';

    protected $fillable = [
        'user_id',
        'rekanan_id',
        'tanggal',
        'no_bukti',
        'rincian',
        'uraian',
        'subtotal',
        'ppn',
        'pph',
        'transfer',
        'idbl',
        'kodeakun',
        'status',
        'anggaran_id',
        'tanggal_bast',
        'no_bast',
        'tw',

    ];

    protected static function booted()
    {
        static::creating(function (Belanja $belanja) {
            app(TutupBukuService::class)->ensureOpen((int) $belanja->anggaran_id, (int) $belanja->tw);
        });

        static::updating(function (Belanja $belanja) {
            app(TutupBukuService::class)->ensureOpen((int) $belanja->anggaran_id, (int) $belanja->tw);
        });

        static::deleting(function (Belanja $belanja) {
            app(TutupBukuService::class)->ensureOpen((int) $belanja->anggaran_id, (int) $belanja->tw);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function rekanan()
    {
        return $this->belongsTo(Rekanan::class);
    }

    public function rincis()
    {
        return $this->hasMany(BelanjaRinci::class);
    }

    public function pajaks()
    {
        return $this->hasMany(Pajak::class);
    }

    public function bkus(): HasMany
    {
        return $this->hasMany(Bku::class, 'belanja_id');
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'idbl', 'idbl');
    }

    public function rkas()
    {
        return $this->belongsTo(Rkas::class, 'idbl', 'idbl');
    }

    public function korek()
    {
        // Jika di tabel koreks kolom kuncinya adalah 'id'
        return $this->belongsTo(Korek::class, 'kodeakun', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function anggaran()
    {
        return $this->belongsTo(Anggaran::class);
    }

    public function surats()
    {
        return $this->hasMany(Surat::class);
    }

    public function fotos()
    {
        // Pastikan nama modelnya benar
        return $this->hasMany(BelanjaFoto::class, 'belanja_id');
    }

    public function spjEkskul()
    {
        return $this->hasOne(SpjEkskul::class, 'belanja_id');
    }
}
