<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            $table->decimal('prosentase_hari_aktif', 8, 4)->nullable()->default(100.0000)->after('KPI');
            $table->bigInteger('potongan_tukin')->nullable()->default(0)->after('prosentase_hari_aktif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            $table->dropColumn(['prosentase_hari_aktif', 'potongan_tukin']);
        });
    }
};
