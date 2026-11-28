<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PersediaanExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly Builder $items,
        private readonly string $mode,
    ) {}

    public function query(): Builder
    {
        return $this->items;
    }

    public function headings(): array
    {
        if ($this->mode === 'keseluruhan') {
            return [
                'Kode Rekening',
                'Uraian Rekening',
                'Nama Barang',
                'Spesifikasi',
                'Total Volume',
                'Harga Rata-rata',
                'Total Bruto',
            ];
        }

        return [
            'Tanggal Belanja',
            'No. Bukti',
            'Kode Rekening',
            'Uraian Rekening',
            'Nama Barang',
            'Spesifikasi',
            'Volume',
            'Harga Satuan',
            'Total Bruto',
        ];
    }

    public function map($item): array
    {
        if ($this->mode === 'keseluruhan') {
            return [
                $item->kode_rekening,
                $item->uraian_rekening,
                $item->namakomponen,
                $item->spek,
                (float) $item->total_volume,
                (float) $item->harga_rata_rata,
                (float) $item->total_bruto,
            ];
        }

        return [
            $item->belanja?->tanggal,
            $item->belanja?->no_bukti,
            $item->belanja?->korek?->kode,
            $item->belanja?->korek?->uraian_singkat,
            $item->namakomponen,
            $item->spek,
            (float) $item->volume,
            (float) $item->harga_satuan,
            (float) $item->total_bruto,
        ];
    }

    public function columnFormats(): array
    {
        return $this->mode === 'keseluruhan'
            ? [
                'E' => NumberFormat::FORMAT_NUMBER_00,
                'F' => NumberFormat::FORMAT_NUMBER_00,
                'G' => NumberFormat::FORMAT_NUMBER_00,
            ]
            : [
                'G' => NumberFormat::FORMAT_NUMBER_00,
                'H' => NumberFormat::FORMAT_NUMBER_00,
                'I' => NumberFormat::FORMAT_NUMBER_00,
            ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return $this->mode === 'keseluruhan' ? 'Rekap Keseluruhan' : 'Per Belanja';
    }
}
