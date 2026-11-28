<?php

namespace App\Exports;

use App\Models\Anggaran;
use App\Models\Sekolah;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RealisasiJenisBelanjaDetailSheet implements FromCollection, WithColumnFormatting, WithColumnWidths, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly string $jenisBelanja,
        private readonly string $sheetTitle,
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
            ["RINCIAN REALISASI — {$this->jenisBelanja}"],
            ["{$this->anggaran->nama_anggaran} — {$this->sekolah->nama_sekolah} — {$this->periodeText}"],
            [
                'Tanggal Belanja',
                'No. Bukti Belanja',
                'Nama Rekanan',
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
        $transaksi = $item->belanjaRincis
            ->map(fn ($rincian) => $rincian->belanja)
            ->filter();
        $tanggalBelanja = $transaksi->map(
            fn ($belanja) => $belanja->tanggal ? Carbon::parse($belanja->tanggal)->format('d/m/Y') : null
        )->filter()->unique()->implode(', ');
        $buktiBelanja = $transaksi->pluck('no_bukti')->filter()->unique()->implode(', ');
        $namaRekanan = $transaksi->map(fn ($belanja) => $belanja->rekanan?->nama_rekanan)
            ->filter()
            ->unique()
            ->implode(', ');

        return [
            $tanggalBelanja ?: '-',
            $buktiBelanja ?: '-',
            $namaRekanan ?: '-',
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
            'H' => NumberFormat::FORMAT_NUMBER_00,
            'I' => NumberFormat::FORMAT_NUMBER_00,
            'J' => NumberFormat::FORMAT_NUMBER_00,
            'K' => NumberFormat::FORMAT_NUMBER_00,
            'L' => NumberFormat::FORMAT_NUMBER_00,
            'M' => NumberFormat::FORMAT_NUMBER_00,
            'N' => '0.0"%"',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 18,
            'C' => 24,
            'D' => 16,
            'E' => 28,
            'F' => 26,
            'G' => 30,
            'H' => 16,
            'I' => 16,
            'J' => 16,
            'K' => 16,
            'L' => 16,
            'M' => 16,
            'N' => 15,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['bold' => true]],
            'A:N' => [
                'alignment' => [
                    'wrapText' => true,
                    'vertical' => 'top',
                ],
            ],
        ];
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }
}
