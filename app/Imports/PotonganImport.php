<?php

namespace App\Imports;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Potongan;
use App\Models\GajiBruto;
use App\Models\TaxBracket;
use Illuminate\Support\Str;
use App\Models\MasterPotongan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use App\Support\ExcelNameResolver;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

class PotonganImport implements ToCollection, WithCalculatedFormulas
{
    use ExcelNameResolver;

    public function __construct(protected int $bulan, protected int $tahun) {}

    public function collection(Collection $rows)
    {
        // 1. Mengambil baris pertama sebagai header
        $headerAtas = $rows[3] ?? [];
        $headerBawah = $rows[4] ?? [];

        $header = collect($headerBawah)->map(function ($value, $index) use ($headerAtas) {
            // Jika baris bawah kosong (karena rowspan), ambil dari baris atasnya
            return (is_null($value) || $value === '') ? ($headerAtas[$index] ?? null) : $value;
        })->toArray();


        // 2. Persiapan Master Data
        $masterPotongans = MasterPotongan::aktifTerurut()->get();
        $mapPotongans = $masterPotongans->keyBy('slug');

        // 3. Mapping Header Potongan (Deteksi dinamis template baru 20 kolom atau lama 18 kolom)
        $allHeaderSlugs = collect($header)->map(fn($h) => $h ? Str::slug(trim($h)) : null);
        $isNewTemplate = $allHeaderSlugs->contains(fn($s) => str_contains($s ?? '', 'hari-aktif'))
            || $allHeaderSlugs->contains(fn($s) => str_contains($s ?? '', 'potongan-tukin'));
        $potonganStartOffset = $isNewTemplate ? 20 : 18;

        $headerSlugs = collect($header)
            ->slice(offset: $potonganStartOffset)
            ->map(fn($h) => $h ? Str::slug(trim($h)) : null)
            ->values();

        // dd($header);
        logger()->info("SLUGS dari HEADER:", $headerSlugs->toArray());

        $lookup = $this->buildUserLookupMaps();
        $usersBySlug = $lookup['usersBySlug'];
        $usersByExportedName = $lookup['usersByExportedName'];
        $usersByName = $lookup['usersByName'];

        foreach ($rows->slice(5) as $row) {
            // $namaMentah = trim($row[1] ?? '');
            // $namaBersih = new User(['name' => $namaMentah]);
            // $slug = Str::slug($namaBersih->nama_bersih);
            // $user = User::where('slug', $slug)->with(['jenis', 'kategorijabatan', 'kategorifungsional'])->first();
            // if (!$user) {
                //     // Log::warning("PotonganImport: User dengan slug '{$slug}' tidak ditemukan.");
                //     continue;
                // }
                
            // 4. Identifikasi User (Slug ada di indeks 1) -> 'slug' dihapus, row[1] = nama lengkap di excel
            $namaExcel = trim((string) ($row[1] ?? ''));

            $user = $this->resolveUserFromExcelName(
                $namaExcel,
                $usersBySlug,
                $usersByExportedName,
                $usersByName
            );

            if (!$user) {
                logger()->warning('User tidak ditemukan saat import potongan', [
                    'nama_excel' => $namaExcel,
                    'slug_excel' => Str::slug($namaExcel),
                ]);
                continue;
            }

            // dd($row[4]);
            // 5. Ekstraksi Komponen Gaji (Indeks bergeser +1 karena kolom 'No')
            $gapok            = (int) ($row[3]  ?? 0);
            $nom_fungsi       = (int) ($row[4]  ?? 0);
            $nom_jabatan      = (int) ($row[5]  ?? 0);
            $nom_umum         = (int) ($row[6]  ?? 0);
            $nom_makan         = (int) ($row[7]  ?? 0);
            $nom_transport     = (int) ($row[8]  ?? 0);
            $nom_poskes        = (int) ($row[9] ?? 0);
            $nom_lainnya       = (int) ($row[10] ?? 0);
            $nom_lembur        = (int) ($row[11] ?? 0);
            $level_jabatan     = (int) ($row[12] ?? 0);
            $nom_pendapatan_rs = (int) ($row[13] ?? 0);

            $prosentase_tukin   = (float) ($row[14] ?? 0) * 100;
            $KPI                = (float) ($row[15] ?? 0) * 100;

            $divisor = GajiBruto::TUKIN_HARI_DIVISOR;
            $nom_tukin_penerimaan = (int) max(0, round($nom_pendapatan_rs * ($prosentase_tukin / 100) * ($KPI / 100)));

            if ($isNewTemplate) {
                // Kolom Q (16): Jumlah Hari Aktif (misal 24 dari 30 hari, default full 30 sesuai Excel)
                $rawHariAktif = isset($row[16]) && $row[16] !== '' ? (float) $row[16] : (float) $divisor;
                $hariAktif = round(max(0.0, min((float) $divisor, $rawHariAktif)), 2);
                $prosentase_hari_aktif = round(($hariAktif / $divisor) * 100, 4);

                // Kolom R (17): Potongan Sanksi/Tambahan Tukin dalam Rupiah (Rp)
                $potonganSanksiRp = isset($row[17]) && $row[17] !== ''
                    ? (int) max(0, round((float) $row[17]))
                    : 0;
                $potongan_tukin_persen = 0.0;

                $tukinSetelahHari = $nom_tukin_penerimaan * ($hariAktif / $divisor);
                $calculatedTukin = (int) max(0, round($tukinSetelahHari - $potonganSanksiRp));

                $nom_tukin_diterima = isset($row[18]) && is_numeric($row[18]) && ((int) $row[18] > 0 || $calculatedTukin === 0)
                    ? (int) max(0, round((float) $row[18]))
                    : $calculatedTukin;
                $potongan_tukin = max(0, $nom_tukin_penerimaan - $nom_tukin_diterima);
            } else {
                $hariAktif = (float) $divisor;
                $prosentase_hari_aktif = 100.0;
                $potongan_tukin_persen = 0.0;
                $nom_tukin_diterima = (int) ($row[16] ?? $nom_tukin_penerimaan);
                $potongan_tukin = max(0, $nom_tukin_penerimaan - $nom_tukin_diterima);
            }

            // Hitung ulang bruto untuk memastikan validitas
            $total_bruto = $gapok + $nom_fungsi + $nom_jabatan + $nom_umum + $nom_poskes + $nom_lainnya + $nom_lembur + $nom_makan + $nom_transport;

            // Jika Anda ingin TOTAL AKHIR (termasuk Tukin Diterima)
            $total_akhir_bruto = $total_bruto + $nom_tukin_diterima;

            $existingBruto = GajiBruto::where('user_id', $user->id)
                ->where('bulan_penggajian', $this->bulan)
                ->where('tahun_penggajian', $this->tahun)
                ->first();

            // 6. Simpan/Update Gaji Bruto
            $bruto = GajiBruto::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'bulan_penggajian' => $this->bulan,
                    'tahun_penggajian' => $this->tahun,
                ],
                [
                    'nom_gapok'              => $gapok,
                    'nom_jabatan'            => $nom_jabatan,
                    'nom_fungsi'             => $nom_fungsi,
                    'nom_umum'               => $nom_umum,
                    'nom_makan'              => $nom_makan,
                    'nom_transport'          => $nom_transport,
                    'nom_lainnya'            => $nom_lainnya,
                    'nom_poskes'             => $nom_poskes,
                    'nom_lembur'             => $nom_lembur,
                    'level_jabatan'          => $level_jabatan,
                    'nom_pendapatan_rs'      => $nom_pendapatan_rs,
                    'prosentase_tukin'       => $prosentase_tukin,
                    'KPI'                    => $KPI,
                    'nom_tukin_penerimaan'   => $nom_tukin_penerimaan,
                    'hari_aktif'             => $hariAktif,
                    'jumlah_hari_bulan'      => $divisor,
                    'prosentase_hari_aktif'  => $prosentase_hari_aktif,
                    'potongan_tukin_persen'  => $potongan_tukin_persen,
                    'potongan_tukin'         => $potongan_tukin,
                    'tukin_keterangan'       => $existingBruto?->tukin_keterangan,
                    'tukin_wadir'            => $existingBruto?->tukin_wadir,
                    'split_unit_tukin'       => null,
                    'nom_tukin_diterima'     => $nom_tukin_diterima,
                    'total_bruto'            => $total_akhir_bruto,
                    'created_at'             => now(),
                ]
            );

            // Gunakan total bruto hasil hitung sistem
            $brutoNominal = $bruto->total_bruto;

            // 7. Proses Potongan yang ada di Kolom Excel
            foreach ($headerSlugs as $i => $slugKey) {
                $colIndex = $i + $potonganStartOffset;
                $val = $row[$colIndex] ?? null;
                $originalHeader = $header[$colIndex] ?? 'UNKNOWN';

                $master = $mapPotongans[$slugKey] ?? null;
                if (!$master) {
                    // Log::warning("PotonganImport: Master untuk '{$originalHeader}' tidak ditemukan.");
                    continue;
                }

                $cleanVal = (int) $this->cleanRupiah($val);
                
                if ($cleanVal <= 0) {
                    Potongan::updateOrCreate([
                        'bruto_id' => $bruto->id,
                        'master_potongan_id' => $master->id,
                        'bulan_penggajian' => $this->bulan,
                        'tahun_penggajian' => $this->tahun,
                    ], [
                        'nominal' => 0
                    ]);
                } else {
                    Potongan::updateOrCreate([
                        'bruto_id' => $bruto->id,
                        'master_potongan_id' => $master->id,
                        'bulan_penggajian' => $this->bulan,
                        'tahun_penggajian' => $this->tahun,
                    ], [
                        'nominal' => $cleanVal
                    ]);
                }
            }

            // 8. Hitung Potongan Otomatis (Jika tidak ada di Excel)
            /*
            $tunjangan = $nom_jabatan + $nom_fungsi + $nom_umum;
            $makanTransport = $nom_makan + $nom_transport;

            foreach ($masterPotongans as $master) {
                $key = $master->slug;

                // Cek apakah potongan ini sudah masuk dari Excel tadi
                $existing = Potongan::where([
                    'bruto_id' => $bruto->id,
                    'master_potongan_id' => $master->id,
                    'bulan_penggajian' => $this->bulan,
                    'tahun_penggajian' => $this->tahun,
                ])->exists();

                if ($existing) continue;

                $nom = 0;

                // Logika PPh21
                if (Str::contains($key, 'pph')) {
                    $kategoriInduk = $user->kategoriPphInduk();
                    $tax = $kategoriInduk
                        ? TaxBracket::where('kategoripph_id', $kategoriInduk->id)
                        ->where('upper_limit', '>=', $brutoNominal)
                        ->orderBy('upper_limit')->first()
                        : null;
                    $nom = round($brutoNominal * ($tax?->persentase ?? 0));
                }
               // Logika BPJS Tenaga Kerja (3%)
                elseif (Str::contains($key, 'tenaga-kerja')) {
                    $nom = $this->betterRound(0.03 * ($gapok + $tunjangan));
                }
                // Logika BPJS Kesehatan Ortu (1%)
                elseif (Str::contains($key, 'bpjs-kesehatan-ortu')) {
                    $nom = $user->bpjs_ortu ? $this->betterRound(0.01 * ($gapok + $tunjangan + $makanTransport)) : 0;
                    // $nom = $user->bpjs_ortu ? round(0.01 * ($gapok + $tunjangan + $makanTransport)) : 0;
                    // $nom = $user->bpjs_ortu ? round(0.01 * ($gapok + $tunjangan)) : 0;
                }
                // Logika BPJS Kesehatan Standar (1%)
                elseif (Str::contains($key, 'bpjs-kesehatan') && !Str::contains($key, ['ortu', 'rekonsiliasi'])) {
                    $nom = $this->betterRound(0.01 * ($gapok + $tunjangan + $makanTransport));
                    // $nom = round(0.01 * ($gapok + $tunjangan + $makanTransport));
                    // $nom = round(0.01 * ($gapok + $tunjangan));
                }

                // Logika Organisasi Profesi (IDI / PPNI)
                $jabatanKategori = strtolower($user->kategorijabatan?->nama ?? '');
                $jabatanFungsional = strtolower($user->kategorifungsional?->nama ?? '');
                $isDokter = Str::contains($jabatanKategori, 'dokter') || Str::contains($jabatanFungsional, 'dokter');
                $isBidan  = Str::contains($jabatanKategori, 'bidan')  || Str::contains($jabatanFungsional, 'bidan');

                if ($key === 'idi' && $isDokter && $master->nominal > 0) {
                    $nom = $master->nominal;
                } elseif ($key === 'ppni' && $isBidan && $master->nominal > 0) {
                    $nom = $master->nominal;
                }

                // Simpan jika ada nominal yang dihasilkan
                if ($nom > 0) {
                    Potongan::create([
                        'bruto_id' => $bruto->id,
                        'master_potongan_id' => $master->id,
                        'bulan_penggajian' => $this->bulan,
                        'tahun_penggajian' => $this->tahun,
                        'nominal' => $nom,
                    ]);
                }
            } */
        }
    }

    public function betterRound($value): int
    {
        $decimal_part = $value - floor($value);
        if ($decimal_part >= 0.5) {
            $result = ceil($value);
        } else {
            $result = floor($value);
        }
        return $result;
    }
}
