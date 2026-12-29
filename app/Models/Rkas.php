<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rkas extends Model
{
    protected $fillable = [
        'idblrinci', 'idbl', 'idsubtitle', 'namasub', 'keterangan',
        'kodeakun', 'namaakun', 'idkomponen', 'namakomponen', 'spek',
        'satuan', 'koefisien', 'hargasatuan', 'hargabaru', 'totalharga',
        'totalpajak', 'createduser', 'createddate', 'createdtime',
        'updateduser', 'updateddate', 'updatedtime', 'giatsubteks',
        'action', 'user1', 'user2', 'user_id', 'anggaran_id',
    ];

    // protected static function booted()
    // {
    //     static::addGlobalScope('setting', function ($builder) {
    //         if (auth()->check() && auth()->user()->setting_id) {
    //             $builder->where('setting_id', auth()->user()->setting_id);
    //         }
    //     });
    // }

    public function kegiatan()
    {
        // RKAS memiliki satu master kegiatan berdasarkan idbl
        return $this->belongsTo(Kegiatan::class, 'idbl', 'idbl');
    }

    public function akb()
    {
        // RKAS memiliki satu AKB dihubungkan melalui idblrinci
        return $this->hasOne(Akb::class, 'idblrinci', 'idblrinci');
    }

    public function korek()
    {
        // Menghubungkan kodeakun (RKAS) ke kolom kode (Koreks)
        return $this->belongsTo(Korek::class, 'kodeakun', 'id');
    }

    public function akbRincis()
    {
        return $this->hasMany(AkbRinci::class, 'idblrinci', 'idblrinci');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function belanjaRincis()
    {
        return $this->hasMany(BelanjaRinci::class, 'idblrinci', 'idblrinci');
    }

    public function arkasChecklist()
    {
        return $this->hasOne(ArkasChecklist::class, 'rkas_id', 'id');
    }

    public function aiSuggestion(): HasOne
    {
        return $this->hasOne(ArkasAiSuggestion::class);
    }

    public function anggaran()
    {
        return $this->belongsTo(Anggaran::class, 'anggaran_id');
    }

    public function scopeWithTotalBulanan($query, $anggaranId)
    {
        // 1. Total Setahun
        $query->withSum(['akbrincis as total_akb_setahun' => function ($q) use ($anggaranId) {
            $q->where('anggaran_id', $anggaranId);
        }], 'nominal');

        // 2. Total Per Bulan (Menggunakan Looping agar rapi)
        for ($i = 1; $i <= 12; $i++) {
            $query->withSum(["akbrincis as bln_{$i}" => function ($q) use ($anggaranId, $i) {
                $q->where('anggaran_id', $anggaranId)->where('bulan', $i);
            }], 'nominal');
        }

        return $query;
    }
}
