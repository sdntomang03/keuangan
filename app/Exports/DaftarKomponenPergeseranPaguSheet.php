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

class DaftarKomponenPergeseranPaguSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private readonly array $komponen) {}

    public function array(): array
    {
        return array_map(
            fn (array $item, int $index) => [
                $index + 1,
                $item['kode_kegiatan'],
                $item['kegiatan'],
                $item['kode_rekening'],
                $item['akun'],
                $item['idblrinci'],
                $item['komponen'],
                $item['spek'],
                $item['keterangan'],
                $item['satuan'],
                $item['jenis'],
                $item['bulan'],
                $item['qty_awal'],
                $item['qty_akhir'],
                $item['qty_selisih'],
                $item['pagu_awal'],
                $item['pagu_akhir'],
                $item['pagu_selisih'],
                $item['status'],
            ],
            $this->komponen,
            array_keys($this->komponen)
        );
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Kegiatan',
            'Kegiatan',
            'Kode Rekening',
            'Akun',
            'ID Komponen',
            'Nama Komponen',
            'Spesifikasi',
            'Keterangan',
            'Satuan',
            'Jenis Penyesuaian',
            'Bulan',
            'Qty Awal',
            'Qty Akhir',
            'Selisih Qty',
            'Pagu Awal',
            'Pagu Akhir',
            'Selisih Pagu',
            'Status',
        ];
    }

    public function title(): string
    {
        return 'Daftar Komponen';
    }

    public function columnFormats(): array
    {
        return [
            'M' => '#,##0.00',
            'N' => '#,##0.00',
            'O' => '#,##0.00;[Red]-#,##0.00',
            'P' => '#,##0;[Red]-#,##0',
            'Q' => '#,##0;[Red]-#,##0',
            'R' => '#,##0;[Red]-#,##0',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = count($this->komponen) + 1;
        $sheet->freezePane('A2');
        $sheet->getAutoFilter()->setRange("A1:S{$lastRow}");
        $sheet->getStyle('A1:S1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
        ]);

        return [];
    }
}
