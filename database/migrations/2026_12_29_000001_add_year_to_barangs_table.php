<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->default((int) date('Y'))->after('id_barang');
            $table->dropUnique('barangs_id_barang_unique');
            $table->unique(['id_barang', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            $table->dropUnique(['id_barang', 'tahun']);
            $table->dropColumn('tahun');
            $table->unique('id_barang');
        });
    }
};
