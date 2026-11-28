<?php

namespace App\Exports;

use App\Models\Anggaran;
use App\Models\Sekolah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RealisasiJenisBelanjaRekapSheet implements FromCollection, WithColumnFormatting, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private readonly array $rekap,
        private readonly Anggaran $anggaran,
        private readonly Sekolah $sekolah,
        private readonly string $periodeText,
    ) {}

    public function collection(): Collection
    {
        $rows = collect($this->rekap)->map(fn ($item) => [
            $item['jenis_belanja'],
            (float) $item['total_anggaran'],
            (float) $item['total_realisasi'],
            (float) $item['total_sisa'],
            (float) $item['persen_realisasi'],
        ]);
        $totalAnggaran = $rows->sum(fn ($row) => $row[1]);
        $totalRealisasi = $rows->sum(fn ($row) => $row[2]);
        $totalSisa = $rows->sum(fn ($row) => $row[3]);

        return $rows->push([
            'TOTAL KESELURUHAN',
            $totalAnggaran,
            $totalRealisasi,
            $totalSisa,
            $totalAnggaran > 0 ? ($totalRealisasi / $totalAnggaran) * 100 : 0,
        ]);
    }

    public function headings(): array
    {
        return [
            ['REKAP REALISASI JENIS BELANJA'],
            ["{$this->anggaran->nama_anggaran} — {$this->sekolah->nama_sekolah} — {$this->periodeText}"],
            ['Jenis Belanja', 'Pagu Anggaran', 'Realisasi', 'Sisa', 'Realisasi (%)'],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_NUMBER_00,
            'C' => NumberFormat::FORMAT_NUMBER_00,
            'D' => NumberFormat::FORMAT_NUMBER_00,
            'E' => '0.0"%"',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 18,
            'C' => 18,
            'D' => 18,
            'E' => 16,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['bold' => true]],
            $sheet->getHighestRow() => ['font' => ['bold' => true]],
            'A:E' => [
                'alignment' => [
                    'wrapText' => true,
                    'vertical' => 'top',
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Rekap Jenis Belanja';
    }
}
