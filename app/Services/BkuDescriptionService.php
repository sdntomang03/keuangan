<?php

namespace App\Services;

class BkuDescriptionService
{
    public function dibayar(
        string $uraian,
        int|string|null $tw,
        int|string|null $tahun,
        ?string $namaSekolah,
        ?string $namaRekanan
    ): string {
        return 'Dibayar '.$uraian.' '.$this->periode($tw, $tahun)
            .' dari '.($namaSekolah ?? '')
            .' kepada '.($namaRekanan ?: 'Pihak Ketiga');
    }

    public function diterima(
        string $namaPajak,
        string $uraian,
        int|string|null $tw,
        int|string|null $tahun,
        ?string $namaSekolah,
        ?string $namaRekanan
    ): string {
        return 'Diterima '.$namaPajak.' '.$uraian.' '.$this->periode($tw, $tahun)
            .' dari '.($namaSekolah ?? '')
            .' kepada '.($namaRekanan ?: 'Pihak Ketiga');
    }

    public function disetor(
        string $namaPajak,
        string $uraian,
        int|string|null $tw,
        int|string|null $tahun
    ): string {
        return 'Disetor '.$namaPajak.' atas SPJ Belanja '.$uraian.' '.$this->periode($tw, $tahun);
    }

    private function periode(int|string|null $tw, int|string|null $tahun): string
    {
        return 'TW '.($tw ?? '').' tahun '.($tahun ?? '');
    }
}
