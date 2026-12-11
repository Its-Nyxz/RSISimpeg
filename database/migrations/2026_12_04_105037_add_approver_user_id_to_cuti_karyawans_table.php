<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuti_karyawans', function (Blueprint $table) {
            $table->foreignId('approver_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cuti_karyawans', function (Blueprint $table) {
            $table->dropForeign(['approver_user_id']);
            $table->dropColumn('approver_user_id');
        });
    }
};
