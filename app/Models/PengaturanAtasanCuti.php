<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanAtasanCuti extends Model
{
    protected $table = 'pengaturan_atasan_cutis';

    protected $fillable = [
        'approver_jabatan_id',
        'approver_unit_id',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function bawahan(): HasMany
    {
        return $this->hasMany(
            DetailPengaturanAtasanCuti::class,
            'pengaturan_atasan_cuti_id'
        );
    }

    public function approvers(): HasMany
    {
        return $this->hasMany(
            ApproverPengaturanAtasanCuti::class,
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
