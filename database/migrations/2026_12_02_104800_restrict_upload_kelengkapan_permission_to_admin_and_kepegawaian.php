<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Batasi permission upload-kelengkapan-karyawan hanya untuk Super Admin
     * dan role Kepegawaian (termasuk ADM KEPEGAWAIAN / PJ Adm Kepegawaian / Staf Adm Kepeg).
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => 'upload-kelengkapan-karyawan',
            'guard_name' => 'web',
        ]);

        foreach (Role::where('guard_name', 'web')->get() as $role) {
            $allowed = $role->name === 'Super Admin'
                || str_contains(strtolower($role->name), 'kepeg');

            if ($allowed) {
                if (! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            } elseif ($role->hasPermissionTo($permission)) {
                $role->revokePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Kembalikan permission ke role atasan unit jika di-rollback.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::where('name', 'upload-kelengkapan-karyawan')->first();
        if (! $permission) {
            return;
        }

        $roles = [
            'Administrator',
            'Manager',
            'Kepala Unit',
            'Kepala Sub Unit',
            'Kepala Instalasi',
            'Kepala Ruang',
            'Kepala Seksi',
            'Penanggung Jawab',
            'Koordinator',
        ];

        foreach ($roles as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role && ! $role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
