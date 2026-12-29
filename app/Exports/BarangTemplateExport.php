<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BarangTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'id_barang',
            'kode_rekening',
            'nama_rekening',
            'nama_barang',
            'satuan',
            'harga_barang',
            'harga_minimal',
            'harga_maksimal',
            'kode_belanja',
            'kategori',
            'digunakan_rkas',
        ];
    }
}
