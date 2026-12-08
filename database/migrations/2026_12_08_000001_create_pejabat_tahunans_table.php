<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pejabat_tahunans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sekolah_id')->constrained('sekolahs')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('jabatan', 30);
            $table->string('nama');
            $table->string('nip', 50)->nullable();
            $table->string('bank')->nullable();
            $table->string('no_rekening', 100)->nullable();
            $table->timestamps();

            $table->unique(['sekolah_id', 'tahun', 'jabatan']);
        });

        $sekolahs = DB::table('sekolahs')->get([
            'id',
            'nama_kepala_sekolah',
            'nip_kepala_sekolah',
            'nama_bendahara',
            'nip_bendahara',
            'anggaran_id_aktif',
        ]);
        $hasBankBendahara = Schema::hasColumn('sekolahs', 'bank_bendahara');
        $hasNoRekening = Schema::hasColumn('sekolahs', 'no_rekening');

        foreach ($sekolahs as $sekolah) {
            $years = DB::table('anggarans')
                ->where('sekolah_id', $sekolah->id)
                ->orderByDesc('tahun')
                ->pluck('tahun')
                ->unique();

            if ($years->isEmpty()) {
                continue;
            }

            foreach ($years as $year) {
                DB::table('pejabat_tahunans')->insert([
                    [
                        'sekolah_id' => $sekolah->id,
                        'tahun' => (int) $year,
                        'jabatan' => 'kepala_sekolah',
                        'nama' => $sekolah->nama_kepala_sekolah,
                        'nip' => $sekolah->nip_kepala_sekolah,
                        'bank' => null,
                        'no_rekening' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'sekolah_id' => $sekolah->id,
                        'tahun' => (int) $year,
                        'jabatan' => 'bendahara',
                        'nama' => $sekolah->nama_bendahara,
                        'nip' => $sekolah->nip_bendahara,
                        'bank' => $hasBankBendahara ? DB::table('sekolahs')->where('id', $sekolah->id)->value('bank_bendahara') : null,
                        'no_rekening' => $hasNoRekening ? DB::table('sekolahs')->where('id', $sekolah->id)->value('no_rekening') : null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pejabat_tahunans');
    }
};
