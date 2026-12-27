<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapSuratExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle, WithEvents
{
    public function __construct(
        private Collection $surats,
        private array $labelJenis,
        private string $namaSekolah,
        private int $triwulan,
        private int $tahun,
    ) {}

    public function array(): array
    {
        $rows = [
            ['DAFTAR AGENDA REGISTRASI SURAT KELUAR'],
            [$this->namaSekolah],
            ["Periode: Triwulan {$this->triwulan} - Tahun Anggaran {$this->tahun}"],
            [],
            ['No', 'Tanggal', 'Nomor Surat', 'Jenis Dokumen', 'Uraian / Maksud Kegiatan Belanja', 'Tujuan / Pihak Penerima'],
        ];

        foreach ($this->surats as $index => $surat) {
            if ($surat->belanja) {
                $uraian = $surat->belanja->uraian;
                $tujuan = $surat->belanja->rekanan?->nama_rekanan ?? '-';
            } elseif ($surat->jenis_surat === 'LAINNYA') {
                $uraian = $surat->keterangan ?? '-';
                $tujuan = '-';
            } elseif ($surat->jenis_surat === 'NPD') {
                $uraian = "Nota Permintaan Dana (NPD) Triwulan {$this->triwulan} TA {$this->tahun}";
                $tujuan = '-';
            } elseif ($surat->jenis_surat === 'talangan') {
                $uraian = "Pernyataan Dana Talangan Triwulan {$this->triwulan} TA {$this->tahun}";
                $tujuan = '-';
            } else {
                $uraian = "Sisa Tanda Setoran Triwulan {$this->triwulan} TA {$this->tahun}";
                $tujuan = '-';
            }

            $rows[] = [
                $index + 1,
                $surat->tanggal_surat?->format('d/m/Y') ?? '',
                $surat->nomor_surat,
                $this->labelJenis[$surat->jenis_surat] ?? $surat->jenis_surat,
                $uraian,
                $tujuan,
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Rekap Surat';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']]],
            2 => ['font' => ['bold' => true, 'size' => 12]],
            3 => ['font' => ['italic' => true, 'color' => ['rgb' => '475569']]],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(5, $sheet->getHighestRow());

                foreach (['A1:F1', 'A2:F2', 'A3:F3'] as $range) {
                    $sheet->mergeCells($range);
                }

                $sheet->getStyle('A1:F3')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->getRowDimension(2)->setRowHeight(20);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(5)->setRowHeight(34);

                $sheet->getStyle('A1:F1')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('1D4ED8');
                $sheet->getStyle('A5:F5')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('334155');

                $sheet->getStyle("A5:F{$lastRow}")
                    ->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('CBD5E1');

                for ($row = 6; $row <= $lastRow; $row++) {
                    if (($row - 6) % 2 === 0) {
                        $sheet->getStyle("A{$row}:F{$row}")
                            ->getFill()->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setRGB('F8FAFC');
                    }
                }

                $sheet->getStyle("A6:F{$lastRow}")
                    ->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
                $sheet->getStyle("A6:A{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B6:C{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $widths = [8, 15, 22, 24, 55, 32];
                foreach ($widths as $index => $width) {
                    $column = chr(ord('A') + $index);
                    $sheet->getColumnDimension($column)->setWidth($width);
                }

                if ($lastRow >= 6) {
                    $table = new Table("A5:F{$lastRow}", 'RekapSurat');
                    $table->setStyle(new TableStyle(TableStyle::TABLE_STYLE_MEDIUM2));
                    $sheet->addTable($table);
                } else {
                    $sheet->setAutoFilter('A5:F5');
                }
                $sheet->freezePane('A6');
                $sheet->getPageSetup()->setOrientation('landscape');
                $sheet->getPageSetup()->setFitToWidth(1);
                $sheet->getPageSetup()->setFitToHeight(0);
                $sheet->getSheetView()->setZoomScale(85);
            },
        ];
    }
}
