<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pengaturan_atasan_cutis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengaturan_atasan_cuti_id')
                ->constrained('pengaturan_atasan_cutis')
                ->cascadeOnDelete();

            $table->foreignId('pemohon_jabatan_id')
                ->constrained('kategori_jabatans');

            $table->foreignId('pemohon_unit_id')
                ->nullable()
                ->constrained('unit_kerjas');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pengaturan_atasan_cutis');
    }
};
