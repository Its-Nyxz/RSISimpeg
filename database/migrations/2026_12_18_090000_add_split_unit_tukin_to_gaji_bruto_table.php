<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom split_unit_tukin (JSON) pada tabel gaji_bruto untuk rincian Tukin multi-unit.
     */
    public function up(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            if (! Schema::hasColumn('gaji_bruto', 'split_unit_tukin')) {
                $table->json('split_unit_tukin')->nullable()->after('potongan_tukin_persen');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            if (Schema::hasColumn('gaji_bruto', 'split_unit_tukin')) {
                $table->dropColumn('split_unit_tukin');
            }
        });
    }
};
