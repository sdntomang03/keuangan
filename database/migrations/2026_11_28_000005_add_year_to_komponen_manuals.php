<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('komponen_manuals', function (Blueprint $table) {
            $table->dropUnique('komponen_manuals_school_korek_component_unique');
            $table->unsignedSmallInteger('tahun')->default(0)->after('id_komponen');
            $table->unique(
                ['school_id', 'korek_id', 'id_komponen', 'tahun'],
                'komponen_manuals_school_korek_component_year_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('komponen_manuals', function (Blueprint $table) {
            $table->dropUnique('komponen_manuals_school_korek_component_year_unique');
            $table->dropColumn('tahun');
            $table->unique(
                ['school_id', 'korek_id', 'id_komponen'],
                'komponen_manuals_school_korek_component_unique'
            );
        });
    }
};
