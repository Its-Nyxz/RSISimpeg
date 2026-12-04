<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UploadKelengkapanKaryawanPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionName = 'upload-kelengkapan-karyawan';

        $permission = Permission::firstOrCreate([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);

        // Khusus Super Admin dan role Kepegawaian (termasuk PJ Adm Kepegawaian / Staf Adm Kepeg)
        foreach (Role::where('guard_name', 'web')->get() as $role) {
            $isSuperAdminOrKepegawaian = $role->name === 'Super Admin'
                || str_contains(strtolower($role->name), 'kepeg');

            if ($isSuperAdminOrKepegawaian) {
                if (! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            } elseif ($role->hasPermissionTo($permission)) {
                $role->revokePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
