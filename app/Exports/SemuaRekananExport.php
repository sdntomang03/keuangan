<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SemuaRekananExport implements WithMultipleSheets
{
    protected $daftarRekanan;

    protected $anggaran;

    protected $tw;

    public function __construct($daftarRekanan, $anggaran, $tw)
    {
        $this->daftarRekanan = $daftarRekanan;
        $this->anggaran = $anggaran;
        $this->tw = $tw;
    }

    public function sheets(): array
    {
        $sheets = [];
        $periode = $this->tw === 'semua' ? 'TAHUN '.$this->anggaran->tahun : 'TW '.$this->tw;
        $sumberDana = $this->anggaran->singkatan;
        $sheets[] = new RekapSemuaRekananSheet($this->daftarRekanan, $sumberDana, $periode, $this->tw);

        foreach ($this->daftarRekanan as $rekanan) {
            $dataBelanja = $rekanan->belanjas;

            if ($dataBelanja->isNotEmpty()) {
                // 1. Tambahkan Sheet Rekap untuk Rekanan ini
                $sheets[] = new RekapRekananSheet($dataBelanja, $rekanan, $sumberDana, $periode);

                // 2. Tambahkan Sheet Rincian (URK) per transaksi milik Rekanan ini
                foreach ($dataBelanja as $belanja) {
                    $sheets[] = new SingleBelanjaSheet($belanja, $sumberDana);
                }
            }
        }

        return $sheets;
    }
}
