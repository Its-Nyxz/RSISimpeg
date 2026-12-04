<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class JenisIzin extends Model
{
    use HasFactory;

    protected $table = "jenis_izins";
    protected $guarded = ['id'];

public function perluFoto(): bool
{
    $nama = strtolower($this->nama_izin ?? '');

    $tanpaFoto = [
        'pernikahan', 'menikah',
        'opname', 'rawat inap',
        'meninggal',
        'melahirkan', 'persalinan', 'bersalin',
        'khitan', 'sunat', 'menghitankan',
    ];

    foreach ($tanpaFoto as $kata) {
        if (str_contains($nama, $kata)) {
            return false;
        }
    }

    return true;
}
}


