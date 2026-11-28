<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenyesuaianPaguBulanan extends Model
{
    protected $fillable = [
        'penyesuaian_pagu_id',
        'idblrinci',
        'namakomponen',
        'satuan',
        'bulan',
        'qty_awal',
        'qty_akhir',
        'pagu_awal',
        'pagu_akhir',
        'harga_satuan',
        'ppn_persen',
    ];

    public function penyesuaianPagu(): BelongsTo
    {
        return $this->belongsTo(PenyesuaianPagu::class);
    }
}
