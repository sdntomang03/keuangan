<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArkasAiSuggestion extends Model
{
    protected $fillable = [
        'rkas_id',
        'barang_id',
        'barang_tahun',
        'nama_barang',
        'satuan',
        'harga_maksimal',
        'ppn_persen',
        'alasan',
        'matched_by',
        'selected_at',
    ];

    protected $casts = [
        'barang_tahun' => 'integer',
        'harga_maksimal' => 'decimal:2',
        'ppn_persen' => 'decimal:2',
        'selected_at' => 'datetime',
    ];

    public function rkas(): BelongsTo
    {
        return $this->belongsTo(Rkas::class);
    }

    public function matchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }
}
