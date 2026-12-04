<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Tambahkan kolom atasan_cuti_id untuk routing approval cuti lintas unit
     * (Manajer Fasilitas A. Imam Mutaqin -> PJ Laundry/Housekeeping, PJ Sarpras, PJ Peml Lingkungan).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'atasan_cuti_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('atasan_cuti_id')->nullable()->after('unit_id')->index();
            });
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Pastikan role Manager memiliki akses melihat & approve cuti/izin
        $managerRole = Role::where('name', 'Manager')->first();
        if ($managerRole) {
            $managerPermissions = Permission::whereIn('name', [
                'approval-cuti',
                'approval-izin',
                'approval-tukar-jadwal',
                'view-kepegawaian',
            ])->get();
            $managerRole->givePermissionTo($managerPermissions);
        }

        // Hubungkan 3 PJ di bawah Manajer Fasilitas (A Imam Mutaqin)
        $imam = User::find(338) ?? User::where('name', 'like', '%Imam Mutaqin%')->first();
        if ($imam) {
            $subordinateIds = User::whereIn('id', [489, 486, 465])
                ->orWhere(function ($q) {
                    $q->where('name', 'like', '%Rudi Abri%')
                        ->orWhere('name', 'like', '%Sarwidi%')
                        ->orWhere('name', 'like', '%Eko Pranoto%');
                })
                ->pluck('id')
                ->toArray();

            if (! empty($subordinateIds)) {
                User::whereIn('id', $subordinateIds)->update(['atasan_cuti_id' => $imam->id]);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Kembalikan perubahan ke kondisi semula.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'atasan_cuti_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('atasan_cuti_id');
            });
        }
    }
};
