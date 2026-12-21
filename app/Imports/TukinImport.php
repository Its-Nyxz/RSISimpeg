<?php

namespace App\Imports;

use App\Models\GajiBruto;
use App\Support\ExcelNameResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use stdClass;

class TukinImport implements WithMultipleSheets
{
    public stdClass $summary;

    public function __construct(protected int $bulan, protected int $tahun)
    {
        $this->summary = (object) [
            'imported' => 0,
            'unmatched' => [],
            'pendapatan_rs' => 0,
            'total_diterima' => 0,
        ];
    }

    public function sheets(): array
    {
        // Hanya proses sheet pertama (misal "DESEMBER 2026"), abaikan sheet pendukung/pengingat.
        return [
            0 => new TukinFirstSheetImport($this->bulan, $this->tahun, $this->summary),
        ];
    }
}

class TukinFirstSheetImport implements ToCollection, WithCalculatedFormulas
{
    use ExcelNameResolver;

    public function __construct(
        protected int $bulan,
        protected int $tahun,
        protected stdClass $summary
    ) {}

    public function collection(Collection $rows)
    {
        if ($rows->isEmpty()) {
            throw new \RuntimeException('File Excel Tukin kosong.');
        }

        // 1. Cari baris header secara dinamis di 15 baris pertama
        $headerIdx = null;
        $colMap = [];

        foreach ($rows->take(15) as $idx => $row) {
            $slugs = collect($row)->map(fn ($v) => Str::slug(trim((string) ($v ?? ''))));
            $hasNama = $slugs->contains(fn ($s) => $s === 'nama' || $s === 'nama-lengkap');
            $hasTukinCol = $slugs->contains(fn ($s) => in_array($s, ['prosentase-anggaran', 'tukin', 'penerimaan', 'tukin-diterima']));

            if ($hasNama && $hasTukinCol) {
                $headerIdx = (int) $idx;
                foreach ($slugs as $cIdx => $slug) {
                    if ($slug !== '') {
                        $colMap[$slug] = (int) $cIdx;
                    }
                }
                break;
            }
        }

        if ($headerIdx === null) {
            throw new \RuntimeException('Format header Excel Tukin tidak dikenali (pastikan ada kolom NAMA, PROSENTASE ANGGARAN, KPI, PENERIMAAN, TUKIN DITERIMA).');
        }

        $colLevel = $colMap['level'] ?? 0;
        $colKet = $colMap['ket'] ?? ($colMap['keterangan'] ?? 2);
        $colNama = $colMap['nama'] ?? ($colMap['nama-lengkap'] ?? 4);
        $colPct = $colMap['prosentase-anggaran'] ?? ($colMap['tukin'] ?? 5);
        $colKpi = $colMap['kpi'] ?? 6;
        $colPenerimaan = $colMap['penerimaan'] ?? 7;
        $colWadirPelayanan = $colMap['wadir-pelayanan'] ?? 8;
        $colWadirFasilitas = $colMap['wadir-fasilitas'] ?? 9;
        $colWadirUmum = $colMap['wadir-umum'] ?? 10;
        $colHariAktif = $colMap['hari-aktif'] ?? 11;
        $colPotongan = $colMap['potongan-tukin'] ?? 12;
        $colDiterima = $colMap['tukin-diterima'] ?? 13;

        // 2. Ambil nilai Pendapatan RS dari sel di atas header pada kolom PENERIMAAN (misal $H$3)
        $pendapatanRs = 0;
        for ($i = 0; $i < $headerIdx; $i++) {
            $candidate = $this->parseNumericCell($rows[$i][$colPenerimaan] ?? null);
            if ($candidate !== null && $candidate > 0) {
                $pendapatanRs = (int) round($candidate);
            }
        }
        $this->summary->pendapatan_rs = $pendapatanRs;

        $lookup = $this->buildUserLookupMaps();
        $usersBySlug = $lookup['usersBySlug'];
        $usersByExportedName = $lookup['usersByExportedName'];
        $usersByName = $lookup['usersByName'];

        $divisor = GajiBruto::TUKIN_HARI_DIVISOR;
        $currentLevel = null;

        DB::transaction(function () use (
            $rows,
            $headerIdx,
            $colLevel,
            $colKet,
            $colNama,
            $colPct,
            $colKpi,
            $colPenerimaan,
            $colWadirPelayanan,
            $colWadirFasilitas,
            $colWadirUmum,
            $colHariAktif,
            $colPotongan,
            $colDiterima,
            $pendapatanRs,
            $divisor,
            $usersBySlug,
            $usersByExportedName,
            $usersByName,
            &$currentLevel
        ) {
            foreach ($rows->slice($headerIdx + 1) as $row) {
                $rawLevel = $row[$colLevel] ?? null;
                $firstCellUpper = strtoupper(trim((string) ($rawLevel ?? '')));
                $namaExcel = trim((string) ($row[$colNama] ?? ''));
                $namaUpper = strtoupper($namaExcel);

                if (in_array($firstCellUpper, ['JUMLAH', 'TOTAL']) || in_array($namaUpper, ['JUMLAH', 'TOTAL'])) {
                    break;
                }

                $parsedLevel = $this->parseNumericCell($rawLevel);
                if ($parsedLevel !== null && $parsedLevel > 0) {
                    $currentLevel = (int) round($parsedLevel);
                }

                if ($namaExcel === '') {
                    continue;
                }

                $user = $this->resolveUserFromExcelName(
                    $namaExcel,
                    $usersBySlug,
                    $usersByExportedName,
                    $usersByName
                );

                if (! $user) {
                    $this->summary->unmatched[] = $namaExcel;
                    continue;
                }

                $prosentaseTukin = round($this->parsePercentCell($row[$colPct] ?? null, true), 4);
                $kpi = round($this->parsePercentCell($row[$colKpi] ?? null, false), 1);

                $rawHari = $this->parseNumericCell($row[$colHariAktif] ?? null);
                $hariAktif = $rawHari !== null
                    ? round(max(0.0, min((float) $divisor, $rawHari)), 2)
                    : (float) $divisor;
                $prosentaseHariAktif = round(($hariAktif / $divisor) * 100, 4);

                $rawPenerimaan = $this->parseNumericCell($row[$colPenerimaan] ?? null);
                $penerimaanCalc = (int) max(0, round($pendapatanRs * ($prosentaseTukin / 100) * ($kpi / 100)));
                $penerimaan = $rawPenerimaan !== null
                    ? (int) max(0, round($rawPenerimaan))
                    : $penerimaanCalc;

                $rawPotongan = $this->parseNumericCell($row[$colPotongan] ?? null);
                $rawDiterima = $this->parseNumericCell($row[$colDiterima] ?? null);

                if ($rawDiterima !== null && ($rawDiterima > 0 || $penerimaan === 0 || $kpi == 0.0 || $hariAktif == 0.0)) {
                    $tukinDiterima = (int) max(0, round($rawDiterima));
                } else {
                    $potManual = $rawPotongan !== null ? (int) max(0, round($rawPotongan)) : 0;
                    $tukinDiterima = (int) max(0, round(($penerimaan * ($hariAktif / $divisor)) - $potManual));
                }

                $potonganTukin = $rawPotongan !== null && $rawPotongan > 0
                    ? (int) round($rawPotongan)
                    : max(0, $penerimaan - $tukinDiterima);

                $ketRaw = trim((string) ($row[$colKet] ?? ''));
                $keterangan = $ketRaw !== '' ? $ketRaw : null;

                $wadir = null;
                if (($this->parseNumericCell($row[$colWadirPelayanan] ?? null) ?? 0) > 0) {
                    $wadir = 'pelayanan';
                } elseif (($this->parseNumericCell($row[$colWadirFasilitas] ?? null) ?? 0) > 0) {
                    $wadir = 'fasilitas';
                } elseif (($this->parseNumericCell($row[$colWadirUmum] ?? null) ?? 0) > 0) {
                    $wadir = 'umum';
                }

                $existing = GajiBruto::with(['potongan', 'netto'])
                    ->where('user_id', $user->id)
                    ->where('bulan_penggajian', $this->bulan)
                    ->where('tahun_penggajian', $this->tahun)
                    ->first();

                if ($existing) {
                    $nonTukinBruto = (int) $existing->nom_gapok
                        + (int) $existing->nom_fungsi
                        + (int) $existing->nom_jabatan
                        + (int) $existing->nom_umum
                        + (int) $existing->nom_makan
                        + (int) $existing->nom_transport
                        + (int) $existing->nom_poskes
                        + (int) $existing->nom_lainnya
                        + (int) $existing->nom_lembur;

                    $totalBruto = $nonTukinBruto + $tukinDiterima;

                    $existing->update([
                        'level_jabatan' => $currentLevel ?? $existing->level_jabatan,
                        'nom_pendapatan_rs' => $pendapatanRs > 0 ? $pendapatanRs : $existing->nom_pendapatan_rs,
                        'prosentase_tukin' => $prosentaseTukin,
                        'KPI' => $kpi,
                        'nom_tukin_penerimaan' => $penerimaan,
                        'hari_aktif' => $hariAktif,
                        'jumlah_hari_bulan' => $divisor,
                        'prosentase_hari_aktif' => $prosentaseHariAktif,
                        'potongan_tukin_persen' => 0.0,
                        'potongan_tukin' => $potonganTukin,
                        'tukin_keterangan' => $keterangan,
                        'tukin_wadir' => $wadir ?? $existing->tukin_wadir,
                        'split_unit_tukin' => null,
                        'nom_tukin_diterima' => $tukinDiterima,
                        'total_bruto' => $totalBruto,
                    ]);

                    if ($existing->netto) {
                        $totalPotongan = (int) $existing->potongan->sum('nominal');
                        $existing->netto->update([
                            'total_netto' => max(0, $totalBruto - $totalPotongan),
                        ]);
                    }
                } else {
                    GajiBruto::create([
                        'user_id' => $user->id,
                        'bulan_penggajian' => $this->bulan,
                        'tahun_penggajian' => $this->tahun,
                        'nom_gapok' => 0,
                        'nom_jabatan' => 0,
                        'nom_fungsi' => 0,
                        'nom_umum' => 0,
                        'nom_makan' => 0,
                        'nom_transport' => 0,
                        'nom_lainnya' => 0,
                        'nom_poskes' => 0,
                        'nom_lembur' => 0,
                        'level_jabatan' => $currentLevel,
                        'nom_pendapatan_rs' => $pendapatanRs,
                        'prosentase_tukin' => $prosentaseTukin,
                        'KPI' => $kpi,
                        'nom_tukin_penerimaan' => $penerimaan,
                        'hari_aktif' => $hariAktif,
                        'jumlah_hari_bulan' => $divisor,
                        'prosentase_hari_aktif' => $prosentaseHariAktif,
                        'potongan_tukin_persen' => 0.0,
                        'potongan_tukin' => $potonganTukin,
                        'tukin_keterangan' => $keterangan,
                        'tukin_wadir' => $wadir,
                        'split_unit_tukin' => null,
                        'nom_tukin_diterima' => $tukinDiterima,
                        'total_bruto' => $tukinDiterima,
                        'created_at' => now(),
                    ]);
                }

                $this->summary->imported++;
                $this->summary->total_diterima += $tukinDiterima;
            }
        });
    }
}
