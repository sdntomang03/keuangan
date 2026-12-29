<?php

namespace App\Services;

use App\Imports\BarangImport;
use App\Models\Barang;
use App\Support\JsonArrayStreamReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use UnexpectedValueException;

class BarangImportService
{
    public function import(string $filePath, string $fileName, int $tahun): void
    {
        ini_set('max_execution_time', 1100);
        ini_set('memory_limit', '512M');

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        DB::transaction(function () use ($extension, $filePath, $tahun): void {
            if ($extension === 'json') {
                $rows = [];
                $validRows = 0;
                $reader = new JsonArrayStreamReader;

                foreach ($reader->items(Storage::disk('local')->path($filePath)) as $item) {
                    $row = $this->formatBarangRow($item, $tahun);

                    if ($row === null) {
                        continue;
                    }

                    $rows[] = $row;
                    $validRows++;

                    if (count($rows) === 500) {
                        $this->upsertBarangRows($rows);
                        $rows = [];
                    }
                }

                if ($rows !== []) {
                    $this->upsertBarangRows($rows);
                }

                if ($validRows === 0) {
                    throw new UnexpectedValueException('Tidak ada data barang valid yang bisa diproses.');
                }

                return;
            }

            if (! in_array($extension, ['xlsx', 'xls', 'csv'], true)) {
                throw new UnexpectedValueException('Format file tidak didukung.');
            }

            Excel::import(new BarangImport($tahun), Storage::disk('local')->path($filePath));
        });
    }

    private function formatBarangRow(array $item, int $tahun): ?array
    {
        $idBarang = $item['id_barang'] ?? $item['ID Barang'] ?? null;

        if (empty($idBarang)) {
            return null;
        }

        return [
            'id_barang' => (string) $idBarang,
            'tahun' => $tahun,
            'kode_rekening' => (string) ($item['kode_rekening'] ?? $item['Kode Rekening'] ?? null),
            'nama_rekening' => (string) ($item['nama_rekening'] ?? $item['Nama Rekening'] ?? null),
            'nama_barang' => (string) ($item['nama_barang'] ?? $item['Nama Barang'] ?? null),
            'satuan' => (string) ($item['satuan'] ?? $item['Satuan'] ?? null),
            'harga_barang' => (int) ($item['harga_barang'] ?? $item['Harga Barang'] ?? 0),
            'harga_minimal' => (int) ($item['harga_minimal'] ?? $item['Harga Minimal'] ?? 0),
            'harga_maksimal' => (int) ($item['harga_maksimal'] ?? $item['Harga Maksimal'] ?? 0),
            'kode_belanja' => (string) ($item['kode_belanja'] ?? $item['Kode Belanja'] ?? null),
            'kategori' => (string) ($item['kategori'] ?? $item['Kategori'] ?? '-'),
            'digunakan_rkas' => filter_var($item['digunakan_rkas'] ?? $item['Digunakan RKAS'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    private function upsertBarangRows(array $rows): void
    {
        Barang::upsert($rows, ['id_barang', 'tahun'], [
            'kode_rekening', 'nama_rekening', 'nama_barang', 'satuan',
            'harga_barang', 'harga_minimal', 'harga_maksimal',
            'kode_belanja', 'kategori', 'digunakan_rkas',
        ]);
    }
}
