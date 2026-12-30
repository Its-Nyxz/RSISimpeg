<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_atasan_cutis', function (Blueprint $table) {
            $table->foreignId('approver_jabatan_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::table('pengaturan_atasan_cutis')
            ->whereNull('approver_jabatan_id')
            ->exists()) {
            throw new RuntimeException(
                'Tidak bisa rollback: masih ada approver_jabatan_id yang bernilai NULL.'
            );
        }

        Schema::table('pengaturan_atasan_cutis', function (Blueprint $table) {
            $table->foreignId('approver_jabatan_id')
                ->nullable(false)
                ->change();
        });
    }
};