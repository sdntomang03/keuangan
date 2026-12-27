<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapSuratExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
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
            1 => ['font' => ['bold' => true, 'size' => 14]],
            2 => ['font' => ['bold' => true]],
            5 => ['font' => ['bold' => true], 'alignment' => ['horizontal' => 'center']],
        ];
    }
}
