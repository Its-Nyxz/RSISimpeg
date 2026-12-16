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
    Schema::create('urutan_approval_cutis', function (Blueprint $table) {
        $table->id();

        // Jabatan dan unit pegawai yang mengajukan cuti
       $table->foreignId('pemohon_jabatan_id')
    ->constrained('master_jabatan');

$table->foreignId('pemohon_unit_id')
    ->nullable()
    ->constrained('unit_kerjas');

        // Jabatan dan unit pejabat yang menyetujui
       $table->foreignId('approver_jabatan_id')
    ->constrained('master_jabatan');

$table->foreignId('approver_unit_id')
    ->nullable()
    ->constrained('unit_kerjas');

        // Urutan tahap persetujuan
        $table->unsignedInteger('urutan');

        $table->boolean('aktif')->default(true);

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
   public function down(): void
{
    Schema::dropIfExists('urutan_approval_cutis');
}
};
