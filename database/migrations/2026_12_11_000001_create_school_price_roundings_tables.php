<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_price_roundings')) {
            Schema::create('school_price_roundings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sekolah_id')->constrained('sekolahs')->cascadeOnDelete();
                $table->unsignedSmallInteger('tahun');
                $table->string('anggaran_type', 50);
                $table->unsignedBigInteger('fallback_increment')->default(10000);
                $table->string('fallback_method', 16)->default('floor');
                $table->timestamps();

                $table->unique(['sekolah_id', 'tahun', 'anggaran_type']);
            });
        }

        if (! Schema::hasTable('school_price_rounding_ranges')) {
            Schema::create('school_price_rounding_ranges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_price_rounding_id')
                    ->constrained('school_price_roundings')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('min_price');
                $table->unsignedBigInteger('max_price')->nullable();
                $table->unsignedBigInteger('increment');
                $table->string('method', 16);
                $table->timestamps();
            });
        }

        if (! Schema::hasIndex('school_price_rounding_ranges', 'rounding_range_parent_min_idx')) {
            Schema::table('school_price_rounding_ranges', function (Blueprint $table) {
                $table->index(
                    ['school_price_rounding_id', 'min_price'],
                    'rounding_range_parent_min_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_price_rounding_ranges');
        Schema::dropIfExists('school_price_roundings');
    }
};
