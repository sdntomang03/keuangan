<?php

namespace App\Exports;

use Carbon\Carbon;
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
        return collect($this->daftarRekanan)->flatMap(function ($rekanan) {
            return $rekanan->belanjas;
        });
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
        return ['NO', 'REKANAN', 'TANGGAL', 'NO. BUKTI', 'URAIAN', 'KODE REKENING', 'NILAI SPJ (Rp)', 'PPN (Rp)', 'PPH (Rp)', 'TRANSFER (Rp)'];
    }

    public function map($belanja): array
    {
        $this->rowNumber++;
        $kodeRekening = $belanja->rincis->map(function ($item) {
            return $item->rkas->korek->ket ?? '-';
        })->unique()->implode("\n");

        $totalPph = $belanja->pajaks
            ->where('masterPajak.nama_pajak', '!=', 'PPN')
            ->sum('nominal');
        $bruto = (float) $belanja->subtotal + (float) $belanja->ppn;
        $transfer = $bruto - (float) $belanja->ppn - (float) $totalPph;

        return [
            $this->rowNumber,
            $belanja->rekanan->nama_rekanan ?? '-',
            Carbon::parse($belanja->tanggal)->translatedFormat('d F Y'),
            $belanja->no_bukti,
            $belanja->uraian,
            $kodeRekening,
            $bruto,
            (float) $belanja->ppn,
            (float) $totalPph,
            $transfer,
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,
            'B' => 30,
            'C' => 18,
            'D' => 20,
            'E' => 40,
            'F' => 30,
            'G' => 18,
            'H' => 15,
            'I' => 15,
            'J' => 18,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = 'J';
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
                $sheet->setCellValue("A2", 'SUMBER DANA : '.strtoupper($this->sumberDana));
                $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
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
                $sheet->getStyle("A{$startDataRow}:D{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$startDataRow}:J{$lastDataRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');

                $sheet->mergeCells("A{$footerRow}:F{$footerRow}");
                $sheet->setCellValue("A{$footerRow}", 'TOTAL KESELURUHAN');
                $dataBelanja = collect($this->daftarRekanan)->flatMap(function ($rekanan) {
                    return $rekanan->belanjas;
                });
                $totalSpj = $dataBelanja->sum(fn ($belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);
                $totalPpn = $dataBelanja->sum(fn ($belanja) => (float) $belanja->ppn);
                $totalPph = $dataBelanja->sum(function ($belanja) {
                    return $belanja->pajaks
                        ->where('masterPajak.nama_pajak', '!=', 'PPN')
                        ->sum('nominal');
                });
                $totalTransfer = $totalSpj - $totalPpn - $totalPph;

                $sheet->setCellValue('G'.$footerRow, (float) $totalSpj);
                $sheet->setCellValue('H'.$footerRow, (float) $totalPpn);
                $sheet->setCellValue('I'.$footerRow, (float) $totalPph);
                $sheet->setCellValue('J'.$footerRow, (float) $totalTransfer);
                $sheet->getStyle("A{$footerRow}:{$lastColumn}{$footerRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
                    'font' => ['bold' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle("G{$footerRow}:J{$footerRow}")
                    ->getNumberFormat()->setFormatCode('#,##0');
            },
        ];
    }
}
