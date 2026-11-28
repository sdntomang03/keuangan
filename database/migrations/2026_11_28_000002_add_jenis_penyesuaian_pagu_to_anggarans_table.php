<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggarans', function (Blueprint $table) {
            $table->string('jenis_penyesuaian_pagu')->nullable()->after('is_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('anggarans', function (Blueprint $table) {
            $table->dropColumn('jenis_penyesuaian_pagu');
        });
    }
};
