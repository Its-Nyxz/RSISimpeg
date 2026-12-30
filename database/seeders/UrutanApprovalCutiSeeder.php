<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UrutanApprovalCutiSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | NORMALISASI NAMA
        |--------------------------------------------------------------------------
        */

        $normalisasiNama = function ($nama) {
            $nama = mb_strtolower(trim($nama));
            $nama = preg_replace('/[^\p{L}\p{N}\s]/u', '', $nama);
            return preg_replace('/\s+/', ' ', trim($nama));
        };

        /*
        |--------------------------------------------------------------------------
        | AMBIL USER BERDASARKAN NAMA SERVER
        |--------------------------------------------------------------------------
        */

        $ambilUser = function ($nama) use ($normalisasiNama) {
            $namaDicari = $normalisasiNama($nama);

            $users = DB::table('users')
                ->select('id', 'name', 'jabatan_id', 'unit_id')
                ->get()
                ->filter(function ($user) use ($namaDicari, $normalisasiNama) {
                    return $normalisasiNama($user->name) === $namaDicari;
                })
                ->values();

            // Nama harus ditemukan tepat satu kali.
            if ($users->count() !== 1) {
                return null;
            }

            $user = $users->first();

            /*
            |--------------------------------------------------------------------------
            | TENTUKAN KATEGORI JABATAN
            |--------------------------------------------------------------------------
            */

            $kategoriId = null;

            if ($user->jabatan_id) {
                // Kemungkinan pertama: jabatan_id langsung mengarah
                // ke kategori_jabatans.
                $kategoriId = DB::table('kategori_jabatans')
                    ->where('id', $user->jabatan_id)
                    ->value('id');

                // Kemungkinan kedua: jabatan_id mengarah ke master_jabatan.
                if (!$kategoriId) {
                    $kategoriId = DB::table('master_jabatan')
                        ->where('id', $user->jabatan_id)
                        ->value('katjab_id');
                }
            }

            /*
            |--------------------------------------------------------------------------
            | FALLBACK RIWAYAT JABATAN AKTIF
            |--------------------------------------------------------------------------
            */

            if (!$kategoriId) {
                $kategoriAktif = DB::table('riwayat_jabatans')
                    ->where('user_id', $user->id)
                    ->whereNull('tanggal_selesai')
                    ->whereNotNull('kategori_jabatan_id')
                    ->distinct()
                    ->pluck('kategori_jabatan_id');

                if ($kategoriAktif->count() === 1) {
                    $kategoriId = $kategoriAktif->first();
                } elseif (
                    $normalisasiNama($user->name) === 'daryanto' &&
                    $kategoriAktif->contains(12)
                ) {
                    // Data server Daryanto memiliki lebih dari satu
                    // kategori aktif. Berdasarkan data Excel server,
                    // kategori yang digunakan adalah Penata Anastesi.
                    $kategoriId = 12;
                }
            }

            if (!$kategoriId) {
                return null;
            }

            // Pastikan kategori benar-benar tersedia.
            $kategoriValid = DB::table('kategori_jabatans')
                ->where('id', $kategoriId)
                ->exists();

            if (!$kategoriValid) {
                return null;
            }

            /*
            |--------------------------------------------------------------------------
            | TENTUKAN UNIT KERJA
            |--------------------------------------------------------------------------
            */

            $unitId = $user->unit_id;

            // Wadir menggunakan unit DIREKSI.
            if (in_array((int) $kategoriId, [2, 119, 120], true)) {
                $unitId = DB::table('unit_kerjas')
                    ->whereRaw('UPPER(TRIM(nama)) = ?', ['DIREKSI'])
                    ->value('id');
            }

            if (!$unitId) {
                return null;
            }

            $unitValid = DB::table('unit_kerjas')
                ->where('id', $unitId)
                ->exists();

            if (!$unitValid) {
                return null;
            }

            return [
                'id' => (int) $user->id,
                'nama' => $user->name,
                'jabatan_id' => (int) $kategoriId,
                'unit_id' => (int) $unitId,
            ];
        };

        /*
        |--------------------------------------------------------------------------
        | DAFTAR KELOMPOK APPROVAL CUTI
        |--------------------------------------------------------------------------
        |
        | Semua nama di bawah menggunakan nama yang sudah dicocokkan
        | dengan nama karyawan pada database server.
        |
        | Jika terdapat beberapa atasan dalam satu kelompok,
        | salah satu atasan dapat melakukan persetujuan.
        |
        */

        $kelompok = [

            // 1. DIREKTUR
            [
                'atasan' => ['dr. H, Arif Fadlullah Chonar'],
                'bawahan' => [
                    'dr. Dedi Pujo Purnomo.,Sp An',
                    'dr. Ardhi Oemar Agustjik, M.M.',
                    'dr. Kartiko Sumartoyo.,Sp U',
                    'Ari Fitria',
                    'Tatun Parjiati',
                    'Ediy Santosa',
                    'M Azhar Nur Cholid',
                ],
            ],

            // 2. WADIR PELAYANAN
            [
                'atasan' => ['dr. Dedi Pujo Purnomo.,Sp An'],
                'bawahan' => [
                    'Slamet Supratomo',
                    'dr. Syarif Hadi',
                    'Suyatno',
                    'Uniek Setyawardani',
                    'Fuandraeni Faslihatun',
                    'Nurul Ulfah Kh',
                ],
            ],

            // 3. WADIR UMUM
            [
                'atasan' => ['dr. Ardhi Oemar Agustjik, M.M.'],
                'bawahan' => [
                    'Asri Dian Premitasari',
                    'A Imam Muttaqin',
                ],
            ],

            // 4. WADIR KEUANGAN
            [
                'atasan' => ['dr. Kartiko Sumartoyo.,Sp U'],
                'bawahan' => [
                    'Gonggo Iswahyudi., SH',
                    'Endah Lestari Dwi Mulyanti',
                    'Wiwit Setia Bekti',
                    'Mister',
                ],
            ],

            // 5. KEPALA BAGIAN / UNIT
            [
                'atasan' => ['Asri Dian Premitasari'],
                'bawahan' => [
                    'Wigati',
                ],
            ],

            // 6. MANAJER FASILITAS
            [
                'atasan' => ['A Imam Muttaqin'],
                'bawahan' => [
                    'Rudi Abri Wismanto',
                    'Sarwidi',
                    'Eko Pranoto',
                ],
            ],

            // 7. MANAJER UMUM DAN ASET
            [
                'atasan' => ['Gonggo Iswahyudi., SH'],
                'bawahan' => [
                    'Ratih Titis Pamungkas',
                    'Bani Akbar Dhira Y',
                    'Shinta Yunita Sari',
                ],
            ],

            // 8. BAWAHAN BANI AKBAR
            [
                'atasan' => ['Bani Akbar Dhira Y'],
                'bawahan' => [
                    'Lutfian Prisnandika',
                ],
            ],

            // 9. BAWAHAN ENDAH LESTARI
            [
                'atasan' => ['Endah Lestari Dwi Mulyanti'],
                'bawahan' => [
                    'Nur Chalifah',
                    'Nur Aini Octaviana',
                    'Erlita Puspitasari',
                ],
            ],

            // 10. BAWAHAN WIWIT SETIA BEKTI
            [
                'atasan' => ['Wiwit Setia Bekti'],
                'bawahan' => [
                    'Purwanto, S.Kom',
                    'Adi Setyadi',
                ],
            ],

            // 11. BAWAHAN MISTER
            [
                'atasan' => ['Mister'],
                'bawahan' => [
                    'Rudiati',
                    'Diana Melisawati',
                    'Riris Afianto, S. Kep',
                ],
            ],

            // 12. BAWAHAN SLAMET SUPRATOMO
            [
                'atasan' => ['Slamet Supratomo'],
                'bawahan' => [
                    'Desi Norma Wijayanti',
                    'Puji Yuliati',
                    'Slamet Budi Santosa',
                ],
            ],

            // 13. BAWAHAN SUYATNO
            [
                'atasan' => ['Suyatno'],
                'bawahan' => [
                    'Sulis Setiyanto',
                    'Daryanto',
                ],
            ],

            // 14. BAWAHAN UNIEK SETYAWARDANI
            [
                'atasan' => ['Uniek Setyawardani'],
                'bawahan' => [
                    'Ruslan',
                ],
            ],

            // 15. BAWAHAN NURUL ULFah
            [
                'atasan' => ['Nurul Ulfah Kh'],
                'bawahan' => [
                    'Nuzul Ayu Pangestika',
                    'Wisnu Kuncahyo',
                    'Joko Sugiharto',
                    'Pujiningsih',
                    'Arif Suhendra',
                    'Wingit Bayu Herwanti',
                    'Ali Muakhor',
                ],
            ],

            // 16. APPROVER HANIFAN DAN FUANDRAENI (OR)
            [
                'atasan' => [
                    'dr. Hanifan Danu Wijaya.,Sp.PD',
                    'Fuandraeni Faslihatun',
                ],
                'bawahan' => [
                    'Ahmad Nur Banjari',
                    'Latifah',
                    'Widanti Kusuma',
                    'Ariyanti Retno Astuti',
                    'Siti Markhamah',
                    'Wahyu Puspitasari',
                    'Andang Pramana',
                    'Ika Sari Sholehati',
                    'Susilo Rudatin',
                    'Ifa Fitria',
                    'Agus Suprihanto',
                    'Umu Hani',
                    'Tzalis Ubaidilah Pamungkas',
                ],
            ],

            // 17. BAWAHAN INDRI SETIANI
            [
                'atasan' => ['dr. Indri Setiani'],
                'bawahan' => [
                    'Siti Zaenab',
                ],
            ],
        ];

        /*
|--------------------------------------------------------------------------
| VALIDASI DATA SEBELUM SEEDING
|--------------------------------------------------------------------------
*/

$masalah = [];
$daftarKombinasiBawahan = [];

$jumlahAtasanValid = 0;
$jumlahBawahanValid = 0;

foreach ($kelompok as $index => $item) {
    $nomorKelompok = $index + 1;

    // Validasi atasan
    foreach ($item['atasan'] as $namaAtasan) {
        $user = $ambilUser($namaAtasan);

        if (!$user) {
            $masalah[] = [
                'kelompok' => $nomorKelompok,
                'jenis' => 'Atasan',
                'nama' => $namaAtasan,
                'keterangan' => 'Tidak ditemukan atau jabatan/unit tidak valid',
            ];

            continue;
        }

        $jumlahAtasanValid++;
    }

    // Validasi bawahan
    foreach ($item['bawahan'] as $namaBawahan) {
        $user = $ambilUser($namaBawahan);

        if (!$user) {
            $masalah[] = [
                'kelompok' => $nomorKelompok,
                'jenis' => 'Bawahan',
                'nama' => $namaBawahan,
                'keterangan' => 'Tidak ditemukan atau jabatan/unit tidak valid',
            ];

            continue;
        }

        $kombinasi = $user['jabatan_id'] . '-' . $user['unit_id'];

        if (isset($daftarKombinasiBawahan[$kombinasi])) {
            $masalah[] = [
                'kelompok' => $nomorKelompok,
                'jenis' => 'Duplikasi bawahan',
                'nama' => $namaBawahan,
                'keterangan' => 'Kombinasi jabatan-unit sudah digunakan kelompok ' .
                    $daftarKombinasiBawahan[$kombinasi],
            ];

            continue;
        }

        $daftarKombinasiBawahan[$kombinasi] = $nomorKelompok;

        $jumlahBawahanValid++;
    }
}

dump([
    'total_kelompok' => count($kelompok),
    'jumlah_atasan_valid' => $jumlahAtasanValid,
    'jumlah_bawahan_valid' => $jumlahBawahanValid,
    'jumlah_masalah' => count($masalah),
    'detail_masalah' => $masalah,
]);

if (!empty($masalah)) {
    throw new RuntimeException(
        'Validasi gagal. Seeding dibatalkan agar konfigurasi tidak berubah.'
    );
}

// Hentikan sementara setelah validasi.
// Ubah menjadi false setelah hasil validasi diperiksa.
$modeValidasiSaja = false;

if ($modeValidasiSaja) {
    return;
}

        /*
        |--------------------------------------------------------------------------
        | HASIL PROSES
        |--------------------------------------------------------------------------
        */

        $hasil = [
            'jumlah_kelompok_diproses' => count($kelompok),
            'jumlah_pengaturan_berhasil' => 0,
            'jumlah_approver' => 0,
            'jumlah_detail' => 0,
            'berhasil' => [],
            'dilewati' => [],
        ];

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DUPLIKASI BAWAHAN
        |--------------------------------------------------------------------------
        */

        $daftarKombinasiBawahan = [];

        foreach ($kelompok as $index => $item) {
            $nomorKelompok = $index + 1;

            foreach ($item['bawahan'] as $namaBawahan) {
                $user = $ambilUser($namaBawahan);

                if (!$user) {
                    continue;
                }

                $kombinasi = $user['jabatan_id'] . '-' . $user['unit_id'];

                if (isset($daftarKombinasiBawahan[$kombinasi])) {
                    throw new RuntimeException(
                        "Duplikasi bawahan: {$namaBawahan}. " .
                        "Kombinasi jabatan-unit sudah digunakan kelompok " .
                        $daftarKombinasiBawahan[$kombinasi] .
                        " dan ditemukan lagi di kelompok {$nomorKelompok}."
                    );
                }

                $daftarKombinasiBawahan[$kombinasi] = $nomorKelompok;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PENGATURAN APPROVAL
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $kelompok,
            $ambilUser,
            &$hasil
        ) {
            // Menghapus konfigurasi sebelumnya pada database uji.
            DB::table('detail_pengaturan_atasan_cutis')->delete();

            DB::table('approver_pengaturan_atasan_cutis')->delete();

            DB::table('pengaturan_atasan_cutis')->delete();

            foreach ($kelompok as $index => $item) {
                $nomorKelompok = $index + 1;

                /*
                |--------------------------------------------------------------------------
                | AMBIL APPROVER
                |--------------------------------------------------------------------------
                */

                $daftarApprover = [];

                foreach ($item['atasan'] as $namaAtasan) {
                    $user = $ambilUser($namaAtasan);

                    if (!$user) {
                        $hasil['dilewati'][] = [
                            'kelompok' => $nomorKelompok,
                            'nama' => $namaAtasan,
                            'jenis' => 'Atasan tidak ditemukan atau data tidak valid',
                        ];

                        continue;
                    }

                    $kombinasi = $user['jabatan_id'] . '-' . $user['unit_id'];

                    $daftarApprover[$kombinasi] = $user;
                }

                /*
                |--------------------------------------------------------------------------
                | AMBIL BAWAHAN
                |--------------------------------------------------------------------------
                */

                $daftarBawahan = [];

                foreach ($item['bawahan'] as $namaBawahan) {
                    $user = $ambilUser($namaBawahan);

                    if (!$user) {
                        $hasil['dilewati'][] = [
                            'kelompok' => $nomorKelompok,
                            'nama' => $namaBawahan,
                            'jenis' => 'Bawahan tidak ditemukan atau data tidak valid',
                        ];

                        continue;
                    }

                    $kombinasi = $user['jabatan_id'] . '-' . $user['unit_id'];

                    $daftarBawahan[$kombinasi] = $user;
                }

                /*
                |--------------------------------------------------------------------------
                | PASTIKAN DATA KELOMPOK LENGKAP
                |--------------------------------------------------------------------------
                */

                if (empty($daftarApprover) || empty($daftarBawahan)) {
                    $hasil['dilewati'][] = [
                        'kelompok' => $nomorKelompok,
                        'jenis' => 'Kelompok dilewati karena approver atau bawahan kosong',
                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | BUAT PENGATURAN UTAMA
                |--------------------------------------------------------------------------
                */

                $approverPertama = reset($daftarApprover);

                $sekarang = now();

                $pengaturanId = DB::table('pengaturan_atasan_cutis')
                    ->insertGetId([
                        'approver_jabatan_id' => $approverPertama['jabatan_id'],
                        'approver_unit_id' => $approverPertama['unit_id'],
                        'aktif' => 1,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);

                /*
                |--------------------------------------------------------------------------
                | SIMPAN SEMUA APPROVER
                |--------------------------------------------------------------------------
                |
                | Jika ada dua approver, keduanya disimpan dalam satu
                | pengaturan. Salah satunya dapat melakukan approval.
                |
                */

                foreach ($daftarApprover as $approver) {
                    DB::table('approver_pengaturan_atasan_cutis')
                        ->insert([
                            'pengaturan_atasan_cuti_id' => $pengaturanId,
                            'approver_jabatan_id' => $approver['jabatan_id'],
                            'approver_unit_id' => $approver['unit_id'],
                            'created_at' => $sekarang,
                            'updated_at' => $sekarang,
                        ]);

                    $hasil['jumlah_approver']++;
                }

                /*
                |--------------------------------------------------------------------------
                | SIMPAN DETAIL BAWAHAN
                |--------------------------------------------------------------------------
                */

                foreach ($daftarBawahan as $bawahan) {
                    DB::table('detail_pengaturan_atasan_cutis')
                        ->insert([
                            'pengaturan_atasan_cuti_id' => $pengaturanId,
                            'pemohon_jabatan_id' => $bawahan['jabatan_id'],
                            'pemohon_unit_id' => $bawahan['unit_id'],
                            'created_at' => $sekarang,
                            'updated_at' => $sekarang,
                        ]);

                    $hasil['jumlah_detail']++;
                }

                $hasil['jumlah_pengaturan_berhasil']++;

                $hasil['berhasil'][] = [
                    'kelompok' => $nomorKelompok,
                    'approver' => collect($daftarApprover)
                        ->pluck('nama')
                        ->values()
                        ->all(),
                    'jumlah_bawahan' => count($daftarBawahan),
                ];
            }
        });

        /*
        |--------------------------------------------------------------------------
        | TAMPILKAN HASIL
        |--------------------------------------------------------------------------
        */

        dump($hasil);
    }
}