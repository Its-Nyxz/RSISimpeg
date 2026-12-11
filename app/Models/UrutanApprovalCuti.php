<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UrutanApprovalCuti extends Model
{
    protected $table = 'urutan_approval_cutis';

    protected $fillable = [
        'pemohon_jabatan_id',
        'pemohon_unit_id',
        'approver_jabatan_id',
        'approver_unit_id',
        'aktif',
    ];

    public function pemohonJabatan(): BelongsTo
    {
        return $this->belongsTo(KategoriJabatan::class, 'pemohon_jabatan_id');
    }

    public function pemohonUnit(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'pemohon_unit_id');
    }

    public function approverJabatan(): BelongsTo
    {
        return $this->belongsTo(KategoriJabatan::class, 'approver_jabatan_id');
    }

    public function approverUnit(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'approver_unit_id');
    }
}
