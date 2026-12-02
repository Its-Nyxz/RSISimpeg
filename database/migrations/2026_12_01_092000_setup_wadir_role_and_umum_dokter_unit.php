<?php

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Setup role Wadir, unit kerja UMUM / DOKTER, dan 2 role (Wadir + Kepala Unit) untuk dr. Kartiko.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Pastikan role Wadir tersedia beserta permission dasarnya
        $wadirRole = Role::firstOrCreate(['name' => 'Wadir', 'guard_name' => 'web']);
        $wadirPermissions = Permission::whereIn('name', [
            'timer',
            'list-history',
            'detail-data-karyawan',
            'approval-cuti',
            'approval-izin',
            'approval-tukar-jadwal',
            'view-kepegawaian',
            'upload-kelengkapan-karyawan',
        ])->get();
        $wadirRole->syncPermissions($wadirPermissions);

        // 2. Rename unit DOKTER UMUM FULL TIME (ID 54) menjadi UMUM / DOKTER
        //    agar menaungi dr. Kartiko + dokter non-double-job serta mempertahankan shift yang sudah ada.
        $umumDokterUnit = UnitKerja::find(54);
        if ($umumDokterUnit) {
            $umumDokterUnit->update(['nama' => 'UMUM / DOKTER']);
        } else {
            $umumDokterUnit = UnitKerja::firstOrCreate(['nama' => 'UMUM / DOKTER']);
        }

        // Jadikan DOKTER SPESIALIS PART TIME (ID 52) sebagai child unit dari UMUM / DOKTER
        $spesialisPartTime = UnitKerja::find(52);
        if ($spesialisPartTime && $umumDokterUnit) {
            $spesialisPartTime->update(['parent_id' => $umumDokterUnit->id]);
        }

        // 3. Pindahkan Dr. Kartiko ke unit UMUM / DOKTER dan berikan 2 role: Wadir & Kepala Unit
        $kartiko = User::find(426) ?? User::where('name', 'like', '%Kartiko%')->first();
        if ($kartiko && $umumDokterUnit) {
            $kartiko->update(['unit_id' => $umumDokterUnit->id]);
            $kartiko->syncRoles(['Wadir', 'Kepala Unit']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Kembalikan perubahan ke kondisi semula.
     */
    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Kembalikan Dr. Kartiko ke unit KEUANGAN (ID 38) dan role Staf Keuangan
        $kartiko = User::find(426) ?? User::where('name', 'like', '%Kartiko%')->first();
        if ($kartiko) {
            $kartiko->update(['unit_id' => 38]);
            $kartiko->syncRoles(['Staf Keuangan']);
        }

        // 2. Kembalikan parent_id DOKTER SPESIALIS PART TIME (ID 52) ke NULL
        $spesialisPartTime = UnitKerja::find(52);
        if ($spesialisPartTime) {
            $spesialisPartTime->update(['parent_id' => null]);
        }

        // 3. Kembalikan nama unit ID 54 menjadi DOKTER UMUM FULL TIME
        $umumDokterUnit = UnitKerja::find(54);
        if ($umumDokterUnit) {
            $umumDokterUnit->update(['nama' => 'DOKTER UMUM FULL TIME']);
        }

        // 4. Hapus role Wadir jika ada
        $wadirRole = Role::where('name', 'Wadir')->first();
        if ($wadirRole) {
            $wadirRole->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
