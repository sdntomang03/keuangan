<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyesuaian_pagu_bulanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyesuaian_pagu_id')->constrained('penyesuaian_pagus')->cascadeOnDelete();
            $table->string('idblrinci');
            $table->string('namakomponen')->nullable();
            $table->string('satuan')->nullable();
            $table->unsignedTinyInteger('bulan');
            $table->decimal('qty_awal', 15, 2)->default(0);
            $table->decimal('qty_akhir', 15, 2)->default(0);
            $table->decimal('pagu_awal', 15, 2)->default(0);
            $table->decimal('pagu_akhir', 15, 2)->default(0);
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->unsignedTinyInteger('ppn_persen')->default(0);
            $table->timestamps();

            $table->unique(['penyesuaian_pagu_id', 'idblrinci', 'bulan'], 'penyesuaian_pagu_bulanan_unik');
            $table->index(['idblrinci', 'bulan']);
        });

        $this->backfillExistingAdjustments();
    }

    public function down(): void
    {
        Schema::dropIfExists('penyesuaian_pagu_bulanans');
    }

    private function backfillExistingAdjustments(): void
    {
        DB::table('penyesuaian_pagus')->orderBy('id')->each(function ($header) {
            $changes = DB::table('penyesuaian_pagu_rincis')
                ->where('penyesuaian_pagu_id', $header->id)
                ->get()
                ->groupBy('idblrinci');

            if ($changes->isEmpty()) {
                return;
            }

            $ids = $changes->keys();
            $rkasItems = DB::table('rkas')
                ->where('anggaran_id', $header->anggaran_id)
                ->whereIn('idblrinci', $ids)
                ->get()
                ->keyBy('idblrinci');
            $akbBulanan = DB::table('akb_rincis')
                ->where('anggaran_id', $header->anggaran_id)
                ->whereIn('idblrinci', $ids)
                ->select('idblrinci', 'bulan')
                ->selectRaw('SUM(volume) as qty_awal, SUM(nominal) as pagu_awal')
                ->groupBy('idblrinci', 'bulan')
                ->get()
                ->groupBy('idblrinci')
                ->map(fn ($items) => $items->keyBy('bulan'));

            foreach ($changes as $idblrinci => $componentChanges) {
                $rkas = $rkasItems->get($idblrinci);
                $akbPerBulan = $akbBulanan->get($idblrinci, collect());
                $changesPerBulan = $componentChanges->keyBy('bulan');
                $createdAt = now();
                $snapshots = [];

                foreach (range(1, 12) as $bulan) {
                    $akb = $akbPerBulan->get($bulan);
                    $change = $changesPerBulan->get($bulan);
                    $qtyAwal = (float) ($akb->qty_awal ?? 0);
                    $qtyAkhir = $change ? (float) $change->volume_setelah : $qtyAwal;
                    $hargaSatuan = (float) ($change->harga_satuan ?? $rkas->hargasatuan ?? 0);
                    $ppnPersen = (int) ($change->ppn_persen ?? ((float) ($rkas->totalpajak ?? 0) > 0 ? 12 : 0));
                    $pengaliPajak = 1 + ($ppnPersen / 100);
                    $paguAwal = isset($akb->pagu_awal)
                        ? (float) $akb->pagu_awal
                        : $qtyAwal * $hargaSatuan * $pengaliPajak;

                    $snapshots[] = [
                        'penyesuaian_pagu_id' => $header->id,
                        'idblrinci' => $idblrinci,
                        'namakomponen' => $change->namakomponen ?? $rkas->namakomponen ?? null,
                        'satuan' => $change->satuan ?? $rkas->satuan ?? null,
                        'bulan' => $bulan,
                        'qty_awal' => $qtyAwal,
                        'qty_akhir' => $qtyAkhir,
                        'pagu_awal' => $paguAwal,
                        'pagu_akhir' => $qtyAkhir * $hargaSatuan * $pengaliPajak,
                        'harga_satuan' => $hargaSatuan,
                        'ppn_persen' => $ppnPersen,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ];
                }

                DB::table('penyesuaian_pagu_bulanans')->insert($snapshots);
            }
        });
    }
};
