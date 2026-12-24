<?php

namespace App\Models;

use App\Models\User;
use App\Models\Potongan;
use Illuminate\Database\Eloquent\Model;

class GajiBruto extends Model
{
    public const TUKIN_HARI_DIVISOR = 30;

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
        $pembagi = (int) ($this->jumlah_hari_bulan ?: self::TUKIN_HARI_DIVISOR);

        if ($this->hari_aktif !== null) {
            $hari = rtrim(rtrim(number_format((float) $this->hari_aktif, 2, ',', '.'), '0'), ',');

            return "{$hari}/{$pembagi} hari";
        }

        if ($this->bulan_penggajian && $this->tahun_penggajian) {
            $persen = (float) ($this->prosentase_hari_aktif ?? 100);
            $hari = rtrim(rtrim(number_format(round(($persen / 100) * $pembagi, 2), 2, ',', '.'), '0'), ',');

            return "{$hari}/{$pembagi} hari";
        }

        return '-';
    }

    /**
     * Penerimaan Tukin kotor sebelum potongan hari aktif maupun sanksi.
     */
    public function getPenerimaanTukinAttribute(): int
    {
        if ($this->nom_tukin_penerimaan !== null && (int) $this->nom_tukin_penerimaan > 0) {
            return (int) $this->nom_tukin_penerimaan;
        }

        $calc = (int) round(
            (float) ($this->nom_pendapatan_rs ?? 0)
            * ((float) ($this->prosentase_tukin ?? 0) / 100)
            * ((float) ($this->KPI ?? 0) / 100)
        );

        if ($calc > 0) {
            return $calc;
        }

        return (int) ($this->nom_tukin_diterima ?? 0) + (int) ($this->potongan_tukin ?? 0);
    }

    /**
     * Total potongan Tukin (selisih hari aktif + potongan sanksi/komplain dalam Rp).
     */
    public function getPotonganTukinTotalAttribute(): int
    {
        $stored = (int) ($this->potongan_tukin ?? 0);
        $diff = max(0, $this->penerimaan_tukin - (int) ($this->nom_tukin_diterima ?? 0));

        return max($stored, $diff);
    }

    /**
     * Potongan tambahan/sanksi di luar selisih hari aktif (untuk kolom input R di Template Gaji).
     */
    public function getPotonganTukinSanksiAttribute(): int
    {
        $pembagi = max(1, (int) ($this->jumlah_hari_bulan ?: self::TUKIN_HARI_DIVISOR));
        $hariAktif = $this->hari_aktif !== null ? (float) $this->hari_aktif : (float) $pembagi;
        $setelahHari = (int) round($this->penerimaan_tukin * ($hariAktif / $pembagi));
        $diterima = (int) ($this->nom_tukin_diterima ?? 0);

        return max(0, $setelahHari - $diterima);
    }

    /**
     * Format label potongan tukin dalam mata uang Rupiah.
     */
    public function getPotonganTukinLabelAttribute(): string
    {
        $nominal = $this->potongan_tukin_total;

        if ($nominal > 0) {
            return '- Rp ' . number_format($nominal, 0, ',', '.');
        }

        return 'Rp 0';
    }

    /**
     * Tentukan jajaran Wadir karyawan untuk pengelompokan kolom Wadir di Excel Tukin.
     */
    public function resolveWadirCategory(?User $user = null): string
    {
        if (filled($this->tukin_wadir)) {
            return strtolower((string) $this->tukin_wadir);
        }

        $targetUser = $user ?? $this->user;
        $text = strtolower(trim(
            ($targetUser?->unitKerja?->nama ?? '') . ' ' .
            ($targetUser?->kategorijabatan?->nama ?? '') . ' ' .
            ($targetUser?->jabatan?->nama ?? '')
        ));

        if ($text === '') {
            return 'pelayanan';
        }

        if (str_contains($text, 'wadir fasilitas')
            || str_contains($text, 'manajer it')
            || str_contains($text, 'manajer fasilitas')
            || str_contains($text, 'sim rs')
            || str_contains($text, 'simrs')
            || str_contains($text, 'rekam medik')
            || str_contains($text, 'rme')
            || str_contains($text, 'pendaftaran')
            || str_contains($text, 'front office')
            || str_contains($text, 'sarpras')
            || str_contains($text, 'laundry')
            || str_contains($text, 'housekeeping')
            || str_contains($text, 'lingkungan')
            || str_contains($text, 'sanitarian')
            || str_contains($text, 'ipal')
            || str_contains($text, 'alkes')
            || str_contains($text, 'elektromedik')
            || str_contains($text, 'hardware')
            || str_contains($text, 'keamanan')
            || str_contains($text, 'duta jkn')
            || str_contains($text, 'asembling')
            || str_contains($text, 'coding')
            || str_contains($text, 'cs')
        ) {
            return 'fasilitas';
        }

        if (str_contains($text, 'direktur')
            || str_contains($text, 'wadir umum')
            || str_contains($text, 'keuangan')
            || str_contains($text, 'akuntansi')
            || str_contains($text, 'casemix')
            || str_contains($text, 'sdm')
            || str_contains($text, 'hrd')
            || str_contains($text, 'kepegawaian')
            || str_contains($text, 'diklat')
            || str_contains($text, 'pemasaran')
            || str_contains($text, 'humas')
            || str_contains($text, 'sales')
            || str_contains($text, 'pengadaan')
            || str_contains($text, 'logistik')
            || str_contains($text, 'aset')
            || str_contains($text, 'adm umum')
            || str_contains($text, 'sekretariat')
            || str_contains($text, 'spi')
            || str_contains($text, 'mutu')
            || str_contains($text, 'kasir')
            || str_contains($text, 'pendapatan')
            || str_contains($text, 'pengeluaran')
            || str_contains($text, 'pajak')
            || str_contains($text, 'koder')
            || str_contains($text, 'kerjasama')
        ) {
            return 'umum';
        }

        return 'pelayanan';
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
        $penerimaanKotor = $totalHari > 0
            ? (int) round($pendapatanRs * ($weightedPersen / 100) * ($kpi / 100))
            : 0;
        $tukinSebelumPotongan = (int) round($totalSebelumPotongan);
        $tukinDiterima = (int) max(0, round($totalSebelumPotongan - $potonganTukin));
        $totalPotonganRp = max(0, $penerimaanKotor - $tukinDiterima);

        return [
            'segments' => $normalized,
            'hari_aktif' => $totalHari,
            'jumlah_hari_bulan' => $daysInMonth,
            'prosentase_hari_aktif' => $prosentaseHariAktif,
            'prosentase_tukin' => $weightedPersen,
            'potongan_tukin' => $potonganTukin,
            'potongan_tukin_total' => $totalPotonganRp,
            'nom_tukin_penerimaan' => $penerimaanKotor,
            'tukin_sebelum_potongan' => $tukinSebelumPotongan,
            'nom_tukin_diterima' => $tukinDiterima,
        ];
    }
}
