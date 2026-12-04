<?php

namespace App\Models;

use App\Models\User;
use App\Models\Potongan;
use Illuminate\Database\Eloquent\Model;

class GajiBruto extends Model
{
    protected $table = "gaji_bruto";
    protected $guarded = ['id'];

    /**
     * Relasi ke User.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Potongan.
     */
    public function potongan()
    {
        return $this->hasMany(Potongan::class, 'bruto_id');
    }

    public function netto()
    {
        return $this->hasOne(GajiNetto::class, 'bruto_id');
    }

    /**
     * Format ringkas hari aktif (misal: "24/30 hari (80,0%)" atau "100,0%" untuk data lama).
     */
    public function getHariAktifLabelAttribute(): string
    {
        $persen = number_format((float) ($this->prosentase_hari_aktif ?? 100), 1, ',', '.');

        if ($this->hari_aktif !== null && $this->jumlah_hari_bulan) {
            $hari = rtrim(rtrim(number_format((float) $this->hari_aktif, 2, ',', '.'), '0'), ',');

            return "{$hari}/{$this->jumlah_hari_bulan} hari ({$persen}%)";
        }

        return "{$persen}%";
    }

    /**
     * Format label potongan tukin dalam persen (+ nominal rupiah jika ada).
     */
    public function getPotonganTukinLabelAttribute(): string
    {
        $persen = (float) ($this->potongan_tukin_persen ?? 0);
        $nominal = (int) ($this->potongan_tukin ?? 0);

        if ($persen > 0) {
            $persenFmt = number_format($persen, 1, ',', '.');

            return $nominal > 0
                ? "{$persenFmt}% (- Rp " . number_format($nominal, 0, ',', '.') . ')'
                : "{$persenFmt}%";
        }

        if ($nominal > 0) {
            return '- Rp ' . number_format($nominal, 0, ',', '.');
        }

        return '0,0%';
    }
}
