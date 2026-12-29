<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arkas_ai_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rkas_id')->unique()->constrained('rkas')->cascadeOnDelete();
            $table->string('barang_id');
            $table->unsignedSmallInteger('barang_tahun');
            $table->string('nama_barang');
            $table->string('satuan')->nullable();
            $table->decimal('harga_maksimal', 15, 2);
            $table->decimal('ppn_persen', 5, 2);
            $table->text('alasan')->nullable();
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('selected_at')->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'barang_tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arkas_ai_suggestions');
    }
};
