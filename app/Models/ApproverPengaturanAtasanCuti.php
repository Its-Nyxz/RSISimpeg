<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApproverPengaturanAtasanCuti extends Model
{
    protected $table = 'approver_pengaturan_atasan_cutis';

    protected $fillable = [
        'pengaturan_atasan_cuti_id',
        'approver_jabatan_id',
        'approver_unit_id',
    ];

    public function pengaturan(): BelongsTo
    {
        return $this->belongsTo(
            PengaturanAtasanCuti::class,
            'pengaturan_atasan_cuti_id'
        );
    }

    public function approverJabatan(): BelongsTo
    {
        return $this->belongsTo(
            KategoriJabatan::class,
            'approver_jabatan_id'
        );
    }

    public function approverUnit(): BelongsTo
    {
        return $this->belongsTo(
            UnitKerja::class,
            'approver_unit_id'
        );
    }
}