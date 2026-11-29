<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('komponen_manuals', 'keterangan')) {
            Schema::table('komponen_manuals', function (Blueprint $table) {
                $table->dropColumn('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('komponen_manuals', 'keterangan')) {
            Schema::table('komponen_manuals', function (Blueprint $table) {
                $table->text('keterangan')->nullable()->after('spesifikasi');
            });
        }
    }
};
