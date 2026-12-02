<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekananMultipleSheetExport implements WithMultipleSheets
{
    protected $dataBelanja;

    protected $rekanan; // Tambahkan properti rekanan

    protected $anggaran;

    protected $tw;

    public function __construct($dataBelanja, $rekanan, $anggaran, $tw)
    {
        $this->dataBelanja = $dataBelanja;
        $this->rekanan = $rekanan;
        $this->anggaran = $anggaran;
        $this->tw = $tw;
    }

    public function sheets(): array
    {
        $sheets = [];

        // 1. TAMBAHKAN SHEET REKAP (HALAMAN 1)
        // Ini akan menjadi Tab paling kiri di Excel
        $periode = $this->tw === 'semua' ? 'TAHUN '.$this->anggaran->tahun : 'TW '.$this->tw;
        $sumberDana = $this->anggaran->singkatan;
        $sheets[] = new RekapRekananSheet($this->dataBelanja, $this->rekanan, $sumberDana, $periode);

        // 2. TAMBAHKAN SHEET RINCIAN PER TRANSAKSI
        // Ini akan menjadi Tab-tab berikutnya
        foreach ($this->dataBelanja as $belanja) {
            $sheets[] = new SingleBelanjaSheet($belanja, $sumberDana);
        }

        return $sheets;
    }
}
