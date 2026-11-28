<?php

namespace App\Exports;

use App\Models\Anggaran;
use App\Models\Sekolah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RealisasiJenisBelanjaExport implements WithMultipleSheets
{
    public function __construct(
        private readonly array $rekapJenisBelanja,
        private readonly Collection $dataRkas,
        private readonly Anggaran $anggaran,
        private readonly Sekolah $sekolah,
        private readonly string $periodeText,
    ) {}

    public function sheets(): array
    {
        return [
            new RealisasiJenisBelanjaRekapSheet(
                $this->rekapJenisBelanja,
                $this->anggaran,
                $this->sekolah,
                $this->periodeText,
            ),
            new RealisasiJenisBelanjaDetailSheet(
                $this->dataRkas,
                $this->anggaran,
                $this->sekolah,
                $this->periodeText,
            ),
        ];
    }
}
