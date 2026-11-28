<?php

namespace App\Exports;

use App\Models\Anggaran;
use App\Models\Sekolah;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RealisasiJenisBelanjaDetailSheet implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly Collection $dataRkas,
        private readonly Anggaran $anggaran,
        private readonly Sekolah $sekolah,
        private readonly string $periodeText,
    ) {}

    public function collection(): Collection
    {
        return $this->dataRkas;
    }

    public function headings(): array
    {
        return [
            ['RINCIAN REALISASI PER JENIS BELANJA'],
            ["{$this->anggaran->nama_anggaran} — {$this->sekolah->nama_sekolah} — {$this->periodeText}"],
            [
                'Jenis Belanja',
                'Kode Rekening',
                'Uraian Rekening',
                'Nama Komponen',
                'Spesifikasi',
                'Harga Satuan',
                'Volume Anggaran',
                'Volume Realisasi',
                'Pagu',
                'Realisasi',
                'Sisa',
                'Realisasi (%)',
            ],
        ];
    }

    public function map($item): array
    {
        $anggaran = (float) ($item->total_anggaran ?? 0);
        $realisasi = (float) ($item->total_realisasi ?? 0);

        return [
            strtoupper($item->korek->jenis_belanja ?? 'BELUM DIATUR'),
            $item->korek->kode ?? $item->kodeakun,
            $item->korek->uraian_singkat ?? 'Tanpa Rekening',
            $item->namakomponen,
            $item->spek,
            (float) $item->hargasatuan,
            (float) ($item->total_volume_anggaran ?? 0),
            (float) ($item->volume_realisasi ?? 0),
            $anggaran,
            $realisasi,
            $anggaran - $realisasi,
            $anggaran > 0 ? ($realisasi / $anggaran) * 100 : 0,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'F' => NumberFormat::FORMAT_NUMBER_00,
            'G' => NumberFormat::FORMAT_NUMBER_00,
            'H' => NumberFormat::FORMAT_NUMBER_00,
            'I' => NumberFormat::FORMAT_NUMBER_00,
            'J' => NumberFormat::FORMAT_NUMBER_00,
            'K' => NumberFormat::FORMAT_NUMBER_00,
            'L' => '0.0"%"',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Rincian Realisasi';
    }
}
