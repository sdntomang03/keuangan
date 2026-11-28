<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PergeseranPaguDaftarExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $rekeningRekap,
        private readonly array $komponen
    ) {}

    public function sheets(): array
    {
        return [
            new RekapPergeseranPaguSheet($this->rekeningRekap),
            new DaftarKomponenPergeseranPaguSheet($this->komponen),
        ];
    }
}
