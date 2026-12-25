<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RekapSemuaRekananSheet implements FromCollection, WithColumnWidths, WithCustomStartCell, WithEvents, WithHeadings, WithMapping, WithTitle
{
    protected $daftarRekanan;

    protected $sumberDana;

    protected $periode;

    protected $tw;

    protected $rowNumber = 0;

    public function __construct($daftarRekanan, $sumberDana, $periode, $tw)
    {
        $this->daftarRekanan = $daftarRekanan;
        $this->sumberDana = $sumberDana;
        $this->periode = $periode;
        $this->tw = $tw;
    }

    public function collection()
    {
        return $this->daftarRekanan;
    }

    public function title(): string
    {
        return 'REKAP SELURUH REKANAN';
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function headings(): array
    {
        if ($this->tw === 'semua') {
            return ['NO', 'NAMA REKANAN', 'TW I', 'TW II', 'TW III', 'TW IV', 'TOTAL SETAHUN'];
        }

        return ['NO', 'NAMA REKANAN', 'TW '.$this->tw, 'TOTAL'];
    }

    public function map($rekanan): array
    {
        $this->rowNumber++;
        $belanjas = $rekanan->belanjas;

        if ($this->tw !== 'semua') {
            $total = $belanjas->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);

            return [$this->rowNumber, $rekanan->nama_rekanan, $total, $total];
        }

        $tw1 = $belanjas->where('tw', 1)->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);
        $tw2 = $belanjas->where('tw', 2)->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);
        $tw3 = $belanjas->where('tw', 3)->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);
        $tw4 = $belanjas->where('tw', 4)->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);
        $total = $tw1 + $tw2 + $tw3 + $tw4;

        return [$this->rowNumber, $rekanan->nama_rekanan, $tw1, $tw2, $tw3, $tw4, $total];
    }

    public function columnWidths(): array
    {
        if ($this->tw === 'semua') {
            return [
                'A' => 6,
                'B' => 40,
                'C' => 18,
                'D' => 18,
                'E' => 18,
                'F' => 18,
                'G' => 18,
            ];
        }

        return ['A' => 6, 'B' => 40, 'C' => 18, 'D' => 18];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = $this->tw === 'semua' ? 'G' : 'D';
                $lastRow = $sheet->getHighestRow();
                $footerRow = $lastRow + 1;

                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->setCellValue('A1', 'REKAP BELANJA '.strtoupper($this->sumberDana).' '.$this->periode.' - SELURUH REKANAN');
                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(35);

                $sheet->insertNewRowBefore(2, 1);
                $sheet->mergeCells("A2:{$lastColumn}2");
                $sheet->setCellValue("A2", 'Sumber Dana : '.$this->sumberDana);
                $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
                    'font' => ['bold' => true],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                ]);

                $headerRow = 4;
                $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '333333']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);

                $startDataRow = 5;
                $lastDataRow = $sheet->getHighestRow();
                $sheet->getStyle("A{$startDataRow}:{$lastColumn}{$lastDataRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);
                $sheet->getStyle("A{$startDataRow}:A{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $numberStart = $this->tw === 'semua' ? 'C' : 'C';
                $numberEnd = $lastColumn;
                $sheet->getStyle("{$numberStart}{$startDataRow}:{$numberEnd}{$lastDataRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');

                $sheet->mergeCells("A{$footerRow}:B{$footerRow}");
                $sheet->setCellValue("A{$footerRow}", 'TOTAL KESELURUHAN');
                $firstTotalColumn = $this->tw === 'semua' ? 'C' : 'C';
                for ($column = $firstTotalColumn; $column <= $lastColumn; $column++) {
                    $sheet->setCellValue("{$column}{$footerRow}", "=SUM({$column}{$startDataRow}:{$column}{$lastDataRow})");
                }
                $sheet->getStyle("A{$footerRow}:{$lastColumn}{$footerRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
                    'font' => ['bold' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle("{$firstTotalColumn}{$footerRow}:{$lastColumn}{$footerRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');
            },
        ];
    }
}
