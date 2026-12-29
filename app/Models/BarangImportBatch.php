<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'tahun',
        'file_path',
        'file_name',
        'status',
        'error',
        'finished_at',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'finished_at' => 'datetime',
    ];
}
