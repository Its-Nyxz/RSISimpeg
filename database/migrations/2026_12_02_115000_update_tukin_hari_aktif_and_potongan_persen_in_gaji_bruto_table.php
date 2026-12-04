<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom hari_aktif, jumlah_hari_bulan, dan potongan_tukin_persen pada tabel gaji_bruto.
     */
    public function up(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            if (! Schema::hasColumn('gaji_bruto', 'hari_aktif')) {
                $table->decimal('hari_aktif', 5, 2)->nullable()->after('KPI');
            }
            if (! Schema::hasColumn('gaji_bruto', 'jumlah_hari_bulan')) {
                $table->unsignedTinyInteger('jumlah_hari_bulan')->nullable()->after('hari_aktif');
            }
            if (! Schema::hasColumn('gaji_bruto', 'potongan_tukin_persen')) {
                $table->decimal('potongan_tukin_persen', 8, 4)->default(0)->after('prosentase_hari_aktif');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('gaji_bruto', 'hari_aktif') ? 'hari_aktif' : null,
                Schema::hasColumn('gaji_bruto', 'jumlah_hari_bulan') ? 'jumlah_hari_bulan' : null,
                Schema::hasColumn('gaji_bruto', 'potongan_tukin_persen') ? 'potongan_tukin_persen' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
