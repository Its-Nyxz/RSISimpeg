<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('urutan_approval_cutis', function (Blueprint $table) {
            $table->dropColumn('urutan');
        });
    }

    public function down(): void
    {
        Schema::table('urutan_approval_cutis', function (Blueprint $table) {
            $table->unsignedInteger('urutan')->default(1);
        });
    }
};
