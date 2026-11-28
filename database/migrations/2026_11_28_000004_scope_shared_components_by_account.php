<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('komponen_manuals', function (Blueprint $table) {
            $table->dropUnique('komponen_manuals_school_id_id_komponen_unique');
            $table->unique(
                ['school_id', 'korek_id', 'id_komponen'],
                'komponen_manuals_school_korek_component_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('komponen_manuals', function (Blueprint $table) {
            $table->dropUnique('komponen_manuals_school_korek_component_unique');
            $table->unique(['school_id', 'id_komponen']);
        });
    }
};
