<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom penerimaan kotor Tukin, keterangan (KET), dan jajaran Wadir pada tabel gaji_bruto.
     */
    public function up(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            if (! Schema::hasColumn('gaji_bruto', 'nom_tukin_penerimaan')) {
                $table->bigInteger('nom_tukin_penerimaan')->nullable()->default(0)->after('KPI');
            }
            if (! Schema::hasColumn('gaji_bruto', 'tukin_keterangan')) {
                $table->text('tukin_keterangan')->nullable()->after('potongan_tukin');
            }
            if (! Schema::hasColumn('gaji_bruto', 'tukin_wadir')) {
                $table->string('tukin_wadir', 40)->nullable()->after('tukin_keterangan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gaji_bruto', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('gaji_bruto', 'nom_tukin_penerimaan') ? 'nom_tukin_penerimaan' : null,
                Schema::hasColumn('gaji_bruto', 'tukin_keterangan') ? 'tukin_keterangan' : null,
                Schema::hasColumn('gaji_bruto', 'tukin_wadir') ? 'tukin_wadir' : null,
            ]));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
