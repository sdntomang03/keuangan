<?php

namespace App\Services;

use App\Models\TutupBuku;
use Illuminate\Support\Carbon;
use RuntimeException;

class TutupBukuService
{
    public function isClosed(int $anggaranId, int $triwulan): bool
    {
        if ($triwulan < 1 || $triwulan > 4) {
            return false;
        }

        return TutupBuku::where('anggaran_id', $anggaranId)
            ->where('triwulan', $triwulan)
            ->where('is_closed', true)
            ->exists();
    }

    public function ensureOpen(int $anggaranId, int $triwulan): void
    {
        if ($this->isClosed($anggaranId, $triwulan)) {
            throw new RuntimeException("Triwulan {$triwulan} sudah tutup buku. Perubahan belanja dan BKU tidak diperbolehkan.");
        }
    }

    public function close(int $anggaranId, int $triwulan, int $userId): TutupBuku
    {
        if ($triwulan < 1 || $triwulan > 4) {
            throw new RuntimeException('Triwulan tidak valid.');
        }

        return TutupBuku::updateOrCreate(
            ['anggaran_id' => $anggaranId, 'triwulan' => $triwulan],
            [
                'is_closed' => true,
                'closed_at' => Carbon::now(),
                'closed_by' => $userId,
            ]
        );
    }

    public function reopen(int $anggaranId, int $triwulan, int $userId): TutupBuku
    {
        if ($triwulan < 1 || $triwulan > 4) {
            throw new RuntimeException('Triwulan tidak valid.');
        }

        return TutupBuku::updateOrCreate(
            ['anggaran_id' => $anggaranId, 'triwulan' => $triwulan],
            [
                'is_closed' => false,
                'reopened_at' => Carbon::now(),
                'reopened_by' => $userId,
            ]
        );
    }
}
