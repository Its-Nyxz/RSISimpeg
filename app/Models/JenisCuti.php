<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisCuti extends Model
{
    /** @use HasFactory<\Database\Factories\JenisCutiFactory> */
    use HasFactory;

    protected $table = "jenis_cutis";
    protected $guarded = [
        'id',
    ];

    public function perluFoto(): bool
{
    return strtolower(trim($this->nama_cuti ?? '')) !== 'cuti tahunan';
}
}
