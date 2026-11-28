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
        $sheets = [
            new RealisasiJenisBelanjaRekapSheet(
                $this->rekapJenisBelanja,
                $this->anggaran,
                $this->sekolah,
                $this->periodeText,
            ),
        ];

        $usedTitles = ['Rekap Jenis Belanja'];
        $groupedData = $this->dataRkas->groupBy(
            fn ($item) => strtoupper($item->korek->jenis_belanja ?? 'BELUM DIATUR')
        )->sortKeys();

        foreach ($groupedData as $jenisBelanja => $items) {
            $title = $this->uniqueSheetTitle($jenisBelanja, $usedTitles);
            $usedTitles[] = $title;
            $sheets[] = new RealisasiJenisBelanjaDetailSheet(
                $jenisBelanja,
                $title,
                $items,
                $this->anggaran,
                $this->sekolah,
                $this->periodeText,
            );
        }

        return $sheets;
    }

    private function uniqueSheetTitle(string $jenisBelanja, array $usedTitles): string
    {
        $baseTitle = trim((string) preg_replace('/[\[\]:*?\/\\\\]/u', '-', $jenisBelanja));
        $baseTitle = mb_substr($baseTitle !== '' ? $baseTitle : 'Jenis Belanja', 0, 31);
        $title = $baseTitle;
        $suffixNumber = 2;

        while (in_array($title, $usedTitles, true)) {
            $suffix = ' ('.$suffixNumber++.')';
            $title = mb_substr($baseTitle, 0, 31 - mb_strlen($suffix)).$suffix;
        }

        return $title;
    }
}
