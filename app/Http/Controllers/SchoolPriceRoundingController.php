<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Models\SchoolPriceRounding;
use App\Services\SchoolPriceRoundingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SchoolPriceRoundingController extends Controller
{
    public function edit(Request $request, SchoolPriceRoundingService $roundingService)
    {
        $sekolah = $this->school();
        $anggarans = $sekolah->anggarans()->get(['tahun', 'singkatan']);
        $years = $anggarans->pluck('tahun')->map(fn ($year) => (int) $year)->unique()->sortDesc()->values();

        if ($years->isEmpty()) {
            return redirect()->route('sekolah.index')
                ->with('error', 'Tambahkan anggaran terlebih dahulu sebelum mengatur pembulatan harga.');
        }

        $tahun = (int) $request->query('tahun', $years->first());
        abort_unless($years->contains($tahun), 404);

        $types = $anggarans
            ->filter(fn ($anggaran) => (int) $anggaran->tahun === $tahun)
            ->map(fn ($anggaran) => $roundingService->normalizeType($anggaran->singkatan))
            ->filter()
            ->unique()
            ->values();
        $jenis = $roundingService->normalizeType((string) $request->query('jenis', SchoolPriceRoundingService::ALL_TYPES));
        abort_unless($jenis === SchoolPriceRoundingService::ALL_TYPES || $types->contains($jenis), 404);

        $configuration = $roundingService->forSettings($sekolah->id, $tahun, $jenis);
        $hasExactConfiguration = $configuration['source'] === 'selected';
        $sourceLabel = match ($configuration['source']) {
            'all' => 'Saat ini mengikuti aturan semua jenis anggaran. Simpan untuk membuat aturan khusus jenis ini.',
            'default' => 'Belum ada aturan tersimpan. Nilai awal mengikuti pembulatan bawaan.',
            default => 'Aturan khusus ini sedang digunakan.',
        };

        return view('sekolah.pembulatan', compact(
            'years',
            'types',
            'tahun',
            'jenis',
            'configuration',
            'hasExactConfiguration',
            'sourceLabel'
        ));
    }

    public function update(Request $request, SchoolPriceRoundingService $roundingService)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'anggaran_type' => ['required', 'string', 'max:50'],
            'fallback_increment' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'fallback_method' => ['required', 'in:floor,nearest,ceil'],
            'rules' => ['nullable', 'array', 'max:20'],
            'rules.*.min_price' => ['required', 'integer', 'min:0'],
            'rules.*.max_price' => ['nullable', 'integer', 'min:0'],
            'rules.*.increment' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'rules.*.method' => ['required', 'in:floor,nearest,ceil'],
        ]);

        $sekolah = $this->school();
        $this->validateScope($sekolah, $data['tahun'], $data['anggaran_type'], $roundingService);
        $this->validateRanges($data['rules'] ?? []);

        $roundingService->save(
            $sekolah->id,
            (int) $data['tahun'],
            $data['anggaran_type'],
            $data
        );

        return redirect()->route('sekolah.pembulatan', [
            'tahun' => $data['tahun'],
            'jenis' => $data['anggaran_type'],
        ])->with('success', 'Pengaturan pembulatan harga berhasil disimpan.');
    }

    public function destroy(Request $request, SchoolPriceRoundingService $roundingService)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'anggaran_type' => ['required', 'string', 'max:50'],
        ]);

        $sekolah = $this->school();
        $this->validateScope($sekolah, $data['tahun'], $data['anggaran_type'], $roundingService);

        SchoolPriceRounding::where('sekolah_id', $sekolah->id)
            ->where('tahun', $data['tahun'])
            ->where('anggaran_type', $data['anggaran_type'])
            ->delete();

        return redirect()->route('sekolah.pembulatan', [
            'tahun' => $data['tahun'],
            'jenis' => $data['anggaran_type'],
        ])->with('success', 'Aturan khusus dihapus. Sistem kembali menggunakan aturan bersama atau bawaan.');
    }

    private function school(): Sekolah
    {
        $sekolah = auth()->user()->sekolah;
        abort_unless($sekolah, 404);

        return $sekolah;
    }

    private function validateScope(
        Sekolah $sekolah,
        int $tahun,
        string $jenis,
        SchoolPriceRoundingService $roundingService
    ): void {
        $types = $sekolah->anggarans()
            ->where('tahun', $tahun)
            ->pluck('singkatan')
            ->map(fn ($type) => $roundingService->normalizeType($type));

        if ($types->isEmpty()) {
            throw ValidationException::withMessages([
                'tahun' => 'Tahun anggaran tidak tersedia pada sekolah ini.',
            ]);
        }

        if ($jenis !== SchoolPriceRoundingService::ALL_TYPES && ! $types->contains($jenis)) {
            throw ValidationException::withMessages([
                'anggaran_type' => 'Jenis anggaran tidak tersedia pada sekolah dan tahun tersebut.',
            ]);
        }
    }

    private function validateRanges(array $rules): void
    {
        $sortedRules = collect($rules)->sortBy('min_price');
        $previousMax = null;
        $previousIndex = null;

        foreach ($sortedRules as $index => $rule) {
            $max = $rule['max_price'] ?? null;

            if ($max !== null && (int) $max < (int) $rule['min_price']) {
                throw ValidationException::withMessages([
                    "rules.{$index}.max_price" => 'Batas akhir harus sama dengan atau lebih besar dari batas awal.',
                ]);
            }

            if ($previousIndex !== null && ($previousMax === null || (int) $rule['min_price'] <= $previousMax)) {
                throw ValidationException::withMessages([
                    "rules.{$index}.min_price" => 'Rentang harga tidak boleh tumpang tindih.',
                ]);
            }

            $previousMax = $max === null ? null : (int) $max;
            $previousIndex = $index;
        }
    }
}
