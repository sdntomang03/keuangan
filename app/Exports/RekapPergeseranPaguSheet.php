<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapPergeseranPaguSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private readonly array $rekeningRekap) {}

    public function array(): array
    {
        return array_map(
            fn (array $rekening, int $index) => [
                $index + 1,
                $rekening['kode'],
                $rekening['singkat'],
                $rekening['total'],
            ],
            $this->rekeningRekap,
            array_keys($this->rekeningRekap)
        );
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Rekening',
            'Akun',
            'Pagu Dapat Digeser/Diubah',
        ];
    }

    public function title(): string
    {
        return 'Rekap Kode Rekening';
    }

    public function columnFormats(): array
    {
        return ['D' => '#,##0;[Red]-#,##0'];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->rekeningRekap) + 1;
        $sheet->freezePane('A2');
        $sheet->getAutoFilter()->setRange("A1:D{$lastRow}");
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
        ]);

        return [];
    }
}
