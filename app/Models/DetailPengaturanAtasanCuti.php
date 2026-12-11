<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPengaturanAtasanCuti extends Model
{
    protected $table = 'detail_pengaturan_atasan_cutis';

    protected $fillable = [
        'pengaturan_atasan_cuti_id',
        'pemohon_jabatan_id',
        'pemohon_unit_id',
    ];

    public function pengaturanAtasan(): BelongsTo
    {
        return $this->belongsTo(
            PengaturanAtasanCuti::class,
            'pengaturan_atasan_cuti_id'
        );
    }

    public function pemohonJabatan(): BelongsTo
    {
        return $this->belongsTo(
            KategoriJabatan::class,
            'pemohon_jabatan_id'
        );
    }

    public function pemohonUnit(): BelongsTo
    {
        return $this->belongsTo(
            UnitKerja::class,
            'pemohon_unit_id'
        );
    }
}
