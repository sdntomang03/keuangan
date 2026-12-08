<?php

namespace App\Services;

class BkuDescriptionService
{
    public function dibayar(
        string $uraian,
        ?string $namaSekolah,
        ?string $namaRekanan
    ): string {
        return 'Dibayar '.$uraian
            .' dari '.($namaSekolah ?? '')
            .' kepada '.($namaRekanan ?: 'Pihak Ketiga');
    }

    public function diterima(
        string $namaPajak,
        string $uraian,
        ?string $namaSekolah,
        ?string $namaRekanan
    ): string {
        return 'Diterima '.$namaPajak.' '.$uraian
            .' dari '.($namaSekolah ?? '')
            .' kepada '.($namaRekanan ?: 'Pihak Ketiga');
    }

    public function disetor(
        string $namaPajak,
        string $uraian
    ): string {
        return 'Disetor '.$namaPajak.' atas SPJ Belanja '.$uraian;
    }
}
