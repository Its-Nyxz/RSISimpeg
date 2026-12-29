<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approver_pengaturan_atasan_cutis', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengaturan_atasan_cuti_id');
            $table->foreign('pengaturan_atasan_cuti_id', 'apc_parent_fk')
                ->references('id')
                ->on('pengaturan_atasan_cutis')
                ->cascadeOnDelete();

            $table->foreignId('approver_jabatan_id')
                ->constrained('kategori_jabatans');

            $table->foreignId('approver_unit_id')
                ->nullable()
                ->constrained('unit_kerjas')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['pengaturan_atasan_cuti_id', 'approver_jabatan_id', 'approver_unit_id'],
                'unique_pengaturan_approver_jabatan_unit'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approver_pengaturan_atasan_cutis');
    }
};
