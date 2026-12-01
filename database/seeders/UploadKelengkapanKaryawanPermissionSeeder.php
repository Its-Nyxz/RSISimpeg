<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class UploadKelengkapanKaryawanPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Bersihkan cache permission
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Nama permission baru untuk upload kelengkapan karyawan
        $permissionName = 'upload-kelengkapan-karyawan';

        // Buat permission jika belum tersedia
        $permission = Permission::firstOrCreate([
            'name' => $permissionName,
            'guard_name' => 'web',
        ]);

        // Daftar role yang berhak membantu mengunggah berkas kelengkapan karyawan
        $rolesPenerima = [
            'Super Admin',
            'Administrator',
            'Kepala Seksi Kepegawaian',
            'Staf Kepegawaian',
            'Manager',
            'Kepala Unit',
            'Kepala Sub Unit',
            'Kepala Instalasi',
            'Kepala Ruang',
            'Kepala Seksi',
            'Penanggung Jawab',
            'Koordinator',
        ];

        foreach ($rolesPenerima as $roleName) {
            $role = Role::where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role && !$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        // Bersihkan cache setelah penambahan
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
