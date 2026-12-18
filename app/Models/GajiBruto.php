<?php

namespace App\Models;

use App\Models\User;
use App\Models\Potongan;
use Illuminate\Database\Eloquent\Model;

class GajiBruto extends Model
{
    protected $table = "gaji_bruto";
    protected $guarded = ['id'];

    protected $casts = [
        'split_unit_tukin' => 'array',
    ];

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

    /**
     * Daftar segmen split unit tukin yang valid (jika ada).
     */
    public function getTukinSplitsAttribute(): array
    {
        $splits = $this->split_unit_tukin;

        return is_array($splits) ? array_values($splits) : [];
    }

    /**
     * Penanda apakah data gaji bruto memiliki rincian split unit tukin.
     */
    public function getHasSplitUnitTukinAttribute(): bool
    {
        return count($this->tukin_splits) > 0;
    }

    /**
     * Hitung rekap Tukin dari beberapa segmen unit dalam satu bulan.
     *
     * @param  array<int, array<string, mixed>>  $segments
     * @return array<string, mixed>
     */
    public static function calculateSplitTukin(
        array $segments,
        float $pendapatanRs,
        float $kpi,
        int $daysInMonth,
        int $potonganTukin = 0
    ): array {
        $daysInMonth = max(1, $daysInMonth);
        $pendapatanRs = max(0.0, $pendapatanRs);
        $kpi = max(0.0, $kpi);
        $potonganTukin = max(0, $potonganTukin);

        $normalized = [];
        $totalHari = 0.0;
        $weightedPersenSum = 0.0;
        $totalSebelumPotongan = 0.0;

        foreach ($segments as $segment) {
            $unit = trim((string) ($segment['unit'] ?? ''));
            $hari = round(max(0.0, (float) ($segment['hari'] ?? 0)), 2);
            $persenTukin = round(max(0.0, (float) ($segment['persen_tukin'] ?? 0)), 4);

            $exactNominal = $pendapatanRs
                * ($persenTukin / 100)
                * ($kpi / 100)
                * ($hari / $daysInMonth);

            $normalized[] = [
                'unit' => $unit,
                'hari' => $hari,
                'persen_tukin' => $persenTukin,
                'nominal' => (int) round($exactNominal),
            ];

            $totalHari += $hari;
            $weightedPersenSum += ($hari * $persenTukin);
            $totalSebelumPotongan += $exactNominal;
        }

        $totalHari = round($totalHari, 2);
        $weightedPersen = $totalHari > 0
            ? round($weightedPersenSum / $totalHari, 4)
            : 0.0;
        $prosentaseHariAktif = round(($totalHari / $daysInMonth) * 100, 4);
        $tukinSebelumPotongan = (int) round($totalSebelumPotongan);
        $tukinDiterima = (int) max(0, round($totalSebelumPotongan - $potonganTukin));

        return [
            'segments' => $normalized,
            'hari_aktif' => $totalHari,
            'jumlah_hari_bulan' => $daysInMonth,
            'prosentase_hari_aktif' => $prosentaseHariAktif,
            'prosentase_tukin' => $weightedPersen,
            'potongan_tukin' => $potonganTukin,
            'tukin_sebelum_potongan' => $tukinSebelumPotongan,
            'nom_tukin_diterima' => $tukinDiterima,
        ];
    }
}
