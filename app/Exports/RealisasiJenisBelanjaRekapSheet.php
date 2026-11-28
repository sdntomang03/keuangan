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
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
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
            ['Jenis Belanja', 'Pagu Anggaran (Rp)', 'Realisasi (Rp)', 'Sisa (Rp)', 'Realisasi (%)'],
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
        $lastRow = $sheet->getHighestRow();
        $sheet->mergeCells('A1:E1');
        $sheet->mergeCells('A2:E2');
        $sheet->freezePane('A4');
        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 3)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageMargins()->setTop(0.5)->setRight(0.3)->setBottom(0.5)->setLeft(0.3);
        $sheet->getHeaderFooter()->setOddFooter('&RHalaman &P dari &N');
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(24);
        $sheet->getRowDimension(3)->setRowHeight(36);

        return [
            'A1:E1' => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '17365D']],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                ],
            ],
            'A2:E2' => [
                'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '404040']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DCE6F1']],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
            ],
            'A3:E3' => [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '365F91']],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '17365D']],
                ],
            ],
            "A4:E{$lastRow}" => [
                'alignment' => ['vertical' => 'top', 'wrapText' => true],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'D9E1F2']],
                ],
            ],
            "B4:E{$lastRow}" => [
                'alignment' => ['horizontal' => 'right', 'vertical' => 'top'],
            ],
            "A{$lastRow}:E{$lastRow}" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '17365D']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '17365D']],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'Rekap Jenis Belanja';
    }
}
