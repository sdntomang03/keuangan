<?php

namespace App\Services;

use App\Models\Anggaran;
use App\Models\SchoolPriceRounding;
use Illuminate\Support\Facades\DB;

class SchoolPriceRoundingService
{
    public const ALL_TYPES = '*';

    public function forAnggaran(int $sekolahId, Anggaran $anggaran): array
    {
        $type = $this->normalizeType($anggaran->singkatan);
        $configuration = SchoolPriceRounding::with('ranges')
            ->where('sekolah_id', $sekolahId)
            ->where('tahun', $anggaran->tahun)
            ->where('anggaran_type', $type)
            ->first();
        $source = $configuration ? 'selected' : 'default';

        if (! $configuration) {
            $configuration = SchoolPriceRounding::with('ranges')
                ->where('sekolah_id', $sekolahId)
                ->where('tahun', $anggaran->tahun)
                ->where('anggaran_type', self::ALL_TYPES)
                ->first();

            if ($configuration) {
                $source = 'all';
            }
        }

        return $this->toArray($configuration, $source);
    }

    public function forSettings(int $sekolahId, int $tahun, string $type): array
    {
        $configuration = SchoolPriceRounding::with('ranges')
            ->where('sekolah_id', $sekolahId)
            ->where('tahun', $tahun)
            ->where('anggaran_type', $type)
            ->first();

        $source = $configuration ? 'selected' : 'default';

        if (! $configuration && $type !== self::ALL_TYPES) {
            $configuration = SchoolPriceRounding::with('ranges')
                ->where('sekolah_id', $sekolahId)
                ->where('tahun', $tahun)
                ->where('anggaran_type', self::ALL_TYPES)
                ->first();

            if ($configuration) {
                $source = 'all';
            }
        }

        return $this->toArray($configuration, $source);
    }

    public function save(int $sekolahId, int $tahun, string $type, array $data): void
    {
        DB::transaction(function () use ($sekolahId, $tahun, $type, $data) {
            $configuration = SchoolPriceRounding::updateOrCreate(
                [
                    'sekolah_id' => $sekolahId,
                    'tahun' => $tahun,
                    'anggaran_type' => $type,
                ],
                [
                    'fallback_increment' => $data['fallback_increment'],
                    'fallback_method' => $data['fallback_method'],
                ]
            );

            $configuration->ranges()->delete();
            $configuration->ranges()->createMany($data['rules'] ?? []);
        });
    }

    public function defaultConfiguration(): array
    {
        return [
            'fallback' => ['increment' => 10000, 'method' => 'floor'],
            'rules' => [
                ['min_price' => 0, 'max_price' => 999, 'increment' => 100, 'method' => 'floor'],
                ['min_price' => 1000, 'max_price' => 99999, 'increment' => 1000, 'method' => 'floor'],
                ['min_price' => 100000, 'max_price' => null, 'increment' => 10000, 'method' => 'floor'],
            ],
        ];
    }

    public function roundAmount(float $amount, array $configuration): float
    {
        $rule = collect($configuration['rules'] ?? [])->first(
            fn (array $candidate) => $amount >= (float) $candidate['min_price']
                && ($candidate['max_price'] === null || $amount <= (float) $candidate['max_price'])
        );
        $rounding = $rule ?? ($configuration['fallback'] ?? ['increment' => 10000, 'method' => 'floor']);
        $increment = (float) ($rounding['increment'] ?? 0);

        if ($amount < 0 || $increment <= 0) {
            return $amount;
        }

        $units = $amount / $increment;

        return match ($rounding['method'] ?? 'floor') {
            'ceil' => ceil($units) * $increment,
            'nearest' => round($units, 0, PHP_ROUND_HALF_UP) * $increment,
            default => floor($units) * $increment,
        };
    }

    public function normalizeType(string $type): string
    {
        return mb_strtoupper(trim($type));
    }

    private function toArray(?SchoolPriceRounding $configuration, string $source): array
    {
        if (! $configuration) {
            return $this->defaultConfiguration() + ['source' => 'default'];
        }

        return [
            'fallback' => [
                'increment' => (int) $configuration->fallback_increment,
                'method' => $configuration->fallback_method,
            ],
            'rules' => $configuration->ranges->map(fn ($range) => [
                'min_price' => (int) $range->min_price,
                'max_price' => $range->max_price === null ? null : (int) $range->max_price,
                'increment' => (int) $range->increment,
                'method' => $range->method,
            ])->all(),
            'source' => $source,
        ];
    }
}
