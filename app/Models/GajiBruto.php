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
     * Format ringkas hari aktif dalam jumlah hari (misal: "24/30 hari" tanpa persen).
     */
    public function getHariAktifLabelAttribute(): string
    {
        if ($this->hari_aktif !== null && $this->jumlah_hari_bulan) {
            $hari = rtrim(rtrim(number_format((float) $this->hari_aktif, 2, ',', '.'), '0'), ',');

            return "{$hari}/{$this->jumlah_hari_bulan} hari";
        }

        if ($this->bulan_penggajian && $this->tahun_penggajian) {
            $daysInMonth = \Carbon\Carbon::createFromDate((int) $this->tahun_penggajian, (int) $this->bulan_penggajian, 1)->daysInMonth;
            $persen = (float) ($this->prosentase_hari_aktif ?? 100);
            $hari = rtrim(rtrim(number_format(round(($persen / 100) * $daysInMonth, 2), 2, ',', '.'), '0'), ',');

            return "{$hari}/{$daysInMonth} hari";
        }

        return '-';
    }

    /**
     * Format label potongan tukin dalam mata uang Rupiah.
     */
    public function getPotonganTukinLabelAttribute(): string
    {
        $nominal = (int) ($this->potongan_tukin ?? 0);

        if ($nominal > 0) {
            return '- Rp ' . number_format($nominal, 0, ',', '.');
        }

        return 'Rp 0';
    }
}
