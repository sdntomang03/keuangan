<?php

namespace App\Services;

use App\Models\PenomoranSurat;
use App\Models\Sekolah;
use App\Models\Surat;

class SuratNumberingService
{
    public function resequence(int $sekolahId, int $tahun, int $triwulan): void
    {
        $sekolah = Sekolah::find($sekolahId);

        if (! $sekolah) {
            return;
        }

        $penomoran = PenomoranSurat::where('sekolah_id', $sekolahId)
            ->where('tahun', $tahun)
            ->where('triwulan', $triwulan)
            ->first();

        $nomor = $penomoran ? (int) $penomoran->nomor_awal : 1;

        $surats = Surat::where('sekolah_id', $sekolahId)
            ->whereYear('tanggal_surat', $tahun)
            ->where('triwulan', $triwulan)
            ->orderBy('tanggal_surat')
            ->orderBy('id')
            ->get();

        foreach ($surats as $surat) {
            $nomorBaru = str_pad((string) $nomor, 3, '0', STR_PAD_LEFT).'/'.$sekolah->kode_surat;

            if ($surat->nomor_surat !== $nomorBaru) {
                $surat->update(['nomor_surat' => $nomorBaru]);
            }

            $nomor++;
        }
    }
}
