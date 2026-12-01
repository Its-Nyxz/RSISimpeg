<?php

namespace App\Livewire;

use Carbon\Carbon;
use App\Models\User;
use Livewire\Component;
use App\Models\UnitKerja;
use App\Models\MasterUmum;
use App\Models\Kategoripph;
use Illuminate\Support\Str;
use App\Models\MasterFungsi;
use App\Models\MasterKhusus;
use App\Models\JenisKaryawan;
use App\Models\MasterJabatan;
use App\Models\MasterGolongan;
use App\Models\RiwayatJabatan;
use App\Models\KategoriJabatan;
use App\Models\MasterJatahCuti;
use App\Models\SisaCutiTahunan;
use App\Models\MasterPendidikan;
use App\Models\Penyesuaian;
use App\Models\UrutanKeuanganUser;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB; // sementara

class KaryawanForm extends Component
{
    use WithFileUploads;
    public $karyawan;
    public $user;
    public $user_id;
    public $id;
    public $nama;
    public $namapendidikan;
    public $institusi;
    public $username;
    public $nip;
    public $no_ktp;
    public $no_hp;
    public $email;
    public $units;
    public $jabatans;
    public $fungsionals;
    public $fungsi;
    public $fungsis;
    public $umum;
    public $umums;
    public $formasi;
    public $trans;
    public $khusus;
    public $katjab;
    public $jeniskaryawan;
    public $jenisKaryawanNama;
    public $selectedJenisKaryawan; //untuk select jenis karyawan
    public $gol;
    public $golongans;
    public $jk;
    public $tempat;
    public $tanggal_lahir;
    public $photo;
    public $currentPhoto;
    public $alamat;
    public $pendidikans;
    public $no_rek;
    public $kategori;
    public $selectedPph;
    public $parentPphs;
    public $childPphs;
    public $tmt;
    public $tmt_masuk;
    public $masakerja;
    public $roles;
    public $typeShift;
    public $selectedRoles = '';
    public $selectedRoleOpsional = '';
    public $selectedPendidikan; // ID pendidikan yang dipilih
    public $filteredGolongans = []; // Golongan yang difilter berdasarkan pendidikan
    public $filteredKhusus = [];
    public $selectedGolongan; // ID golongan yang dipilih otomatis
    public string $selectedGolonganNama; // Nama golongan yang ditampilkan di input
    public $jabatan;
    public $bpjsOrtu;
    public $sisa_cuti; // nilai sisa cuti tahunan yang bisa diubah
    public $cuti_tambahan; // nilai jatah cuti tambahan
    public $fungsional;
    public $jabatanAwal;
    public $fungsionalAwal;
    public $umumAwal;
    public $jabatanChanged = false;
    public $fungsionalChanged = false;
    public $umumChanged = false;
    public $unit; // Input untuk unit kerja
    public $suggestions = [
        'jabatan' => [],
        'fungsional' => [],
        'umum' => [],
        'unit' => [],
    ];
    protected $listeners = ['savekaryawan'];

    public function fetchSuggestions($field, $value)
    {
        $this->suggestions[$field] = [];

        // if ($value) {
        if ($field === 'jabatan') {
            $categories = KategoriJabatan::where('nama', 'like', "%$value%")
                ->where('tunjangan', 'jabatan') // hanya ambil jabatan tunjangan kabatan & umum
                ->get()
                ->groupBy('tunjangan');

            foreach ($categories as $tunjangan => $katjabList) {
                $this->suggestions[$field][$tunjangan] = $katjabList->pluck('nama')->toArray();
            }
        } elseif ($field === 'fungsional') {
            $categories = KategoriJabatan::where('nama', 'like', "%$value%")
                // ->whereIn('tunjangan', ['fungsi', 'umum']) // Filter hanya yang tunjangan = 'fungsi'
                // ->get()
                // ->groupBy('tunjangan');
                ->where('tunjangan', 'fungsi') // hanya ambil jabatan tunjangan kabatan & umum
                ->get()
                ->groupBy('tunjangan');

            foreach ($categories as $tunjangan => $katjabList) {
                $this->suggestions[$field][$tunjangan] = $katjabList->pluck('nama')->toArray();
            }
        } elseif ($field === 'umum') {
            $categories = KategoriJabatan::where('nama', 'like', "%$value%")
                // ->whereIn('tunjangan', ['fungsi', 'umum']) // Filter hanya yang tunjangan = 'fungsi'
                // ->get()
                // ->groupBy('tunjangan');
                ->where('tunjangan', 'umum') // hanya ambil jabatan tunjangan kabatan & umum
                ->get()
                ->groupBy('tunjangan');


            foreach ($categories as $tunjangan => $katjabList) {
                $this->suggestions[$field][$tunjangan] = $katjabList->pluck('nama')->toArray();
            }
        } elseif ($field === 'unit') {
            $this->suggestions[$field] = UnitKerja::where('nama', 'like', "%$value%")->pluck('nama')->toArray();
        }
    }

    public function selectSuggestion($field, $value)
    {
        if ($field === 'jabatan') {
            if ($this->jabatanAwal !== $value) {
                $this->dispatch('confirmJabatanChange');
            }
            $this->jabatan = $value;
        } elseif ($field === 'fungsional') {
            if ($this->fungsionalAwal !== $value) {
                $this->dispatch('confirmFungsionalChange');
            }
            $this->fungsional = $value;
        } elseif ($field === 'umum') {
            if ($this->umumAwal !== $value) {
                $this->dispatch('confirmUmumChange');
            }
            $this->umum = $value;
        } elseif ($field === 'unit') {
            $this->unit = $value;
        }

        $this->suggestions[$field] = [];
    }


    public function hideSuggestions($field)
    {
        $this->suggestions[$field] = [];
    }

    public function updatedSelectedPendidikan($pendidikanId)
    {
        $pendidikan = MasterPendidikan::with(['minimGolongan', 'maximGolongan'])->find($pendidikanId);

        if ($pendidikan) {
            $this->filteredGolongans = MasterGolongan::where('id', '>=', $pendidikan->minim_gol)
                ->where('id', '<=', $pendidikan->maxim_gol)
                ->get();

            $baseGolonganId = $pendidikan->minim_gol;
            $maxGolonganId = $pendidikan->maxim_gol;

            $jenis = JenisKaryawan::find($this->selectedJenisKaryawan)?->nama;

            // Golongan tetap dihitung pakai tahun walau kontrak
            $masaKerjaDalamTahun = $this->masakerja;

            if (strtolower($jenis) === 'kontrak') {
                $masaKerjaDalamTahun = floor($this->masakerja / 12); // convert bulan → tahun
            }

            if ($masaKerjaDalamTahun !== null) {
                $increment = min(floor($masaKerjaDalamTahun / 4), 4);
                $calculatedGolonganId = $baseGolonganId + $increment;
                $this->selectedGolongan = $calculatedGolonganId <= $maxGolonganId ? $calculatedGolonganId : $maxGolonganId;
                $this->selectedGolonganNama = MasterGolongan::find($this->selectedGolongan)?->nama ?? '';
            } else {
                $this->selectedGolongan = $baseGolonganId;
                $this->selectedGolonganNama = MasterGolongan::find($baseGolonganId)?->nama ?? '';
            }
        } else {
            $this->filteredGolongans = [];
            $this->selectedGolongan = null;
            $this->selectedGolonganNama = '';
        }
    }

    public function selectGolongan()
    {
        if ($this->selectedPendidikan && $this->tmt) {
            $this->updatedSelectedPendidikan($this->selectedPendidikan);
            // dd($this->selectedGolonganNama);
        }
    }
    public function updatedMasakerja($value)
    {
        if ($this->selectedPendidikan) {
            $this->updatedSelectedPendidikan($this->selectedPendidikan);
        }
    }

    public function updatedFormasi($formasi)
    {
        // Periksa apakah formasi mengandung "fungsi_"
        if (str_starts_with($formasi, 'fungsi_')) {
            // Ambil ID fungsi dari formasi
            $fungsiId = str_replace('fungsi_', '', $formasi);

            // Cek apakah fungsi ID terkait dengan dokter
            $fungsi = MasterFungsi::find($fungsiId);

            if ($fungsi) {
                $namaFungsi = strtolower($fungsi->nama);

                if (str_contains($namaFungsi, 'dokter spesialis')) {
                    // Filter khusus untuk Dokter Spesialis + Dokter Penanggung Jawab
                    $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Dokter Spesialis%')
                        ->orWhere('nama', 'like', '%Dokter penanggungjawab%')
                        ->orWhere('nama', 'like', '%Tenaga Kesehatan%')
                        ->get();
                } elseif (str_contains($namaFungsi, 'dokter umum')) {
                    // Filter khusus untuk Dokter Umum + Dokter Penanggung Jawab
                    $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Dokter Umum%')
                        ->orWhere('nama', 'like', '%Dokter penanggungjawab%')
                        ->orWhere('nama', 'like', '%Tenaga Kesehatan%')
                        ->get();
                } elseif (str_contains($namaFungsi, 'dokter gigi')) {
                    // Filter khusus untuk Dokter Gigi + Dokter Penanggung Jawab
                    $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Dokter Gigi%')
                        ->orWhere('nama', 'like', '%Dokter penanggungjawab%')
                        ->orWhere('nama', 'like', '%Tenaga Kesehatan%')
                        ->get();
                } else {
                    // Default untuk tenaga kesehatan
                    $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Tenaga Kesehatan%')->get();
                }
            } else {
                // Default jika fungsi tidak ditemukan
                $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Tenaga Kesehatan%')->get();
            }
        } else {
            // Jika bukan "fungsi_", gunakan default
            $this->filteredKhusus = MasterKhusus::where('nama', 'like', '%Tenaga Kesehatan%')->get();
        }
    }


    public function mount($user = null)
    {
        $this->user = $user;
        if ($user != null) {
            $this->user_id = $user->id;
            $this->nip = $user->nip;
            $this->nama = $user->name;
            $this->email = $user->email;
            $this->no_ktp = $user->no_ktp;
            $this->no_hp = $user->no_hp;
            $this->no_rek = $user->no_rek;
            $this->selectedPendidikan = $user->kategori_pendidikan;
            $this->namapendidikan = $user->pendidikan;
            $this->institusi = $user->institusi;
            $this->jk = $user->jk;
            $this->alamat = $user->alamat;
            $this->tempat = $user->tempat;
            $this->tanggal_lahir = $user->tanggal_lahir;
            $this->currentPhoto = $user->photo;
            $this->unit = $user->unitKerja->nama ?? '';
            $this->jabatan = $user->kategorijabatan->nama ?? null;
            $this->jabatanAwal = $this->jabatan; // Simpan nilai awal jabatan
            $this->jabatanChanged = false;
            $this->fungsional = $user->kategorifungsional->nama ?? null;
            $this->fungsionalAwal = $this->fungsional; // Simpan nilai awal jabatan
            $this->fungsionalChanged = false;
            $this->umum = $user->kategoriumum->nama ?? null;
            $this->umumAwal = $this->umum; // Simpan nilai awal jabatan
            $this->umumChanged = false;
            $this->selectedJenisKaryawan = $user->jenis_id;
            $this->tmt = $user->tmt;
            $this->tmt_masuk = $user->tmt_masuk;
            $this->masakerja = $user->masa_kerja;
            $this->selectedGolonganNama = $user->golongan->nama ?? '';
            $this->gol = $user->gol_id;
            $this->khusus = $user->khusus_id;
            $this->selectedPph = $user->kategori_id;
            $this->loadSelectedUserRoles($user);
            $this->typeShift = $user->type_shift;
            $this->bpjsOrtu = (bool) $user->bpjs_ortu;
            $this->jenisKaryawanNama = JenisKaryawan::find($this->selectedJenisKaryawan)?->nama;
            // Muat sisa cuti tahunan untuk tahun berjalan jika ada
            $currentYear = Carbon::now('Asia/Jakarta')->year;
            $sisaData = SisaCutiTahunan::where('user_id', $this->user_id)
                ->where('tahun', $currentYear)
                ->first();

            if ($sisaData) {
                $this->sisa_cuti = $sisaData->sisa_cuti;
                $this->cuti_tambahan = $sisaData->cuti_tambahan;
            }
        }

        $this->units = UnitKerja::all();
        $this->jeniskaryawan = JenisKaryawan::all();
        $this->pendidikans = MasterPendidikan::with(['minimGolongan', 'maximGolongan'])->get();
        $this->golongans = MasterGolongan::all();
        $this->jabatans = MasterJabatan::all();
        $this->fungsis = MasterFungsi::all();
        $this->umums = MasterUmum::all();
        $this->katjab = KategoriJabatan::all();
        $this->filteredKhusus = MasterKhusus::all();
        $this->selectedJenisKaryawan = $user->jenis_id ?? null;
        $this->jenisKaryawanNama = JenisKaryawan::find($this->selectedJenisKaryawan)?->nama;


        // Pisahkan antara Parent dan Child PPH
        $this->parentPphs = Kategoripph::whereNull('parent_id')->get();
        $this->childPphs = Kategoripph::whereNotNull('parent_id')->get();

        // Default value untuk child PPH yang dipilih
        $this->roles = Role::where('id', '>', '1')->get();
    }

    public function save()
    {
        // Validasi input
        $this->validate([
            'nama' => 'nullable|string|max:255|unique:users,name,' . ($this->user_id ?? 'NULL'),
            'nip' => 'nullable|max:50|unique:users,nip,' . ($this->user_id ?? 'NULL'),
            'email' => 'nullable|email|max:255|unique:users,email,' . ($this->user_id ?? 'NULL'),
            'no_ktp' => 'nullable|string|max:50',
            'no_hp' => 'nullable|string|max:15',
            'no_rek' => 'nullable',
            'selectedPendidikan' => 'nullable|exists:master_pendidikan,id',
            'namapendidikan' => 'nullable',
            'institusi' => 'nullable|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'tempat' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'unit' => 'nullable',
            'jabatan' => 'nullable',
            'fungsional' => 'nullable',
            'selectedJenisKaryawan' => 'nullable',
            'tmt' => 'nullable',
            'tmt_masuk' => 'nullable',
            'masakerja' => 'nullable',
            'selectedGolonganNama' => 'nullable',
            'khusus' => 'nullable',
            'selectedPph' => 'nullable',
            'selectedRoles' => 'nullable',
            'selectedRoleOpsional' => 'nullable',
            'typeShift' => 'nullable',
            'sisa_cuti' => 'nullable|numeric|min:0',
            'cuti_tambahan' => 'nullable|numeric|min:0',
        ]);

        $unit = UnitKerja::where('nama', $this->unit)->first(); // Cari ID berdasarkan nama unit
        $kategoriJabatan = KategoriJabatan::where('nama', $this->jabatan)->first(); // Cari ID berdasarkan nama kategori jabatan
        $kategoriFungsional = KategoriJabatan::where('nama', $this->fungsional)->first(); // Cari ID berdasarkan nama kategori jabatan
        $kategoriUmum = KategoriJabatan::where('nama', $this->umum)->first();
        // if (!$unit) {
        //     return back()->with('error', 'Unit tidak ditemukan.');
        // } elseif (!$kategoriJabatan) {
        //     return back()->with('error', 'Kategori Jabatan tidak ditemukan.');
        // }
        $jenis = JenisKaryawan::find($this->selectedJenisKaryawan)?->nama;

        if ($this->tmt) {
            $start = Carbon::parse($this->tmt);
            $now = Carbon::now();

            if (strtolower($jenis) === 'kontrak') {
                // Hitung dalam bulan
                $this->masakerja = floor($start->diffInMonths($now));
            } else {
                // Hitung dalam tahun (pembulatan bawah)
                $this->masakerja = floor($start->floatDiffInYears($now));
            }
        }


        $user = User::create([
            'name' => $this->nama ?? null,
            'slug' => Str::slug($this->nama) ?? null, // ← Tambahan
            'nip' => $this->nip ?? null,
            'email' => $this->email ?? null,
            'no_ktp' => $this->no_ktp ?? null,
            'no_hp' => $this->no_hp ?? null,
            'no_rek' => $this->no_rek ?? null,
            'kategori_pendidikan' => $this->selectedPendidikan ?? null,
            'pendidikan' => $this->namapendidikan ?? null,
            'institusi' => $this->institusi ?? null,
            'jk' => $this->jk ?? null,
            'alamat' => $this->alamat ?? null,
            'tempat' => $this->tempat ?? null,
            'tanggal_lahir' => $this->tanggal_lahir ?? null,
            'unit_id' => $unit->id ?? null,
            'jabatan_id' => $kategoriJabatan->id ?? null,
            'fungsi_id' => $kategoriFungsional->id ?? null,
            'umum_id' => $kategoriUmum->id ?? null,
            'jenis_id' => $this->selectedJenisKaryawan ?? null,
            'tmt' => $this->tmt ?? null,
            'tmt_masuk' => $this->tmt_masuk ?? null,
            'masa_kerja' => $this->masakerja ?? null,
            'gol_id' => $this->selectedGolongan ?? $this->gol ?? null,
            'khusus_id' => $this->khusus !== '' ? $this->khusus : null,
            'kategori_id' => $this->selectedPph ?? null,
            'type_shift' => $this->typeShift ?? null,
            'bpjs_ortu' =>  $this->bpjsOrtu ?? null,
            'password' => Hash::make('123'),
        ]);

        $maxUrutan = UrutanKeuanganUser::max('urutan');

        UrutanKeuanganUser::create(
            [
                'user_id' => $user->id,
                'urutan' => $maxUrutan + 1,
            ]
        );

        // Update roles jika user baru dibuat atau diperbarui
        $this->syncUserRoles($user);

        if (strtolower($jenis) === 'tetap') {
            $currentYear = Carbon::now('Asia/Jakarta')->year;

            $sudahAda = SisaCutiTahunan::where('user_id', $user->id)
                ->where('tahun', $currentYear)
                ->exists();

            if (!$sudahAda) {
                $jatahCuti = MasterJatahCuti::where('tahun', $currentYear)
                    ->value('jumlah_cuti') ?? 12;

                    // Jika user memasukkan nilai sisa_cuti manual, gunakan itu, jika tidak gunakan jatah default
                    $initialSisa = is_numeric($this->sisa_cuti) ? $this->sisa_cuti : $jatahCuti;

                    SisaCutiTahunan::create([
                        'user_id' => $user->id,
                        'tahun' => $currentYear,
                        'sisa_cuti' => $initialSisa,
                        'cuti_tambahan' => $this->cuti_tambahan ?? 0,
                    ]);
            }
        }

        // Tambahkan riwayat jabatan jika ada
        if ($kategoriJabatan) {
            RiwayatJabatan::create([
                'user_id' => $user->id,
                'kategori_jabatan_id' => $kategoriJabatan->id,
                'tunjangan' => $kategoriJabatan->tunjangan,
                'tanggal_mulai' => now(),
                'tanggal_selesai' => null,
            ]);
        }

        // Tambahkan riwayat fungsional jika ada
        if ($kategoriFungsional) {  
            RiwayatJabatan::create([
                'user_id' => $user->id,
                'kategori_jabatan_id' => $kategoriFungsional->id,
                'tunjangan' => $kategoriFungsional->tunjangan,
                'tanggal_mulai' => now(),
                'tanggal_selesai' => null,
            ]);
        }

        if ($kategoriUmum) {
            RiwayatJabatan::create([
                'user_id' => $user->id,
                'kategori_jabatan_id' => $kategoriUmum->id,
                'tunjangan' => $kategoriUmum->tunjangan,
                'tanggal_mulai' => now(),
                'tanggal_selesai' => null,
            ]);
        }

        return redirect()->route('datakaryawan.index')->with('success', 'Karyawan berhasil diTambah.');
    }

    public function updateKaryawan()
    {

        $this->validate([
            'nama' => 'nullable|string|max:255',
            'nip' => 'nullable|max:50|unique:users,nip,' .  ($this->user_id ?? 'NULL'),
            'email' => 'nullable|email|max:255|unique:users,email,' .  ($this->user_id ?? 'NULL'),
            'no_ktp' => 'nullable|string|max:50',
            'no_hp' => 'nullable|string|max:15',
            'no_rek' => 'nullable',
            'selectedPendidikan' => 'nullable|exists:master_pendidikan,id',
            'namapendidikan' => 'nullable',
            'institusi' => 'nullable|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'tempat' => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'unit' => 'nullable',
            'jabatan' => 'nullable',
            'fungsional' => 'nullable',
            'selectedJenisKaryawan' => 'nullable',
            'tmt' => 'nullable',
            'tmt_masuk' => 'nullable',
            'masakerja' => 'nullable',
            'selectedGolonganNama' => 'nullable',
            'khusus' => 'nullable',
            'selectedPph' => 'nullable',
            'selectedRoles' => 'nullable',
            'selectedRoleOpsional' => 'nullable',
            'typeShift' => 'nullable',
            'sisa_cuti' => 'nullable|numeric|min:0',
            'cuti_tambahan' => 'nullable|numeric|min:0',
            'photo' => 'nullable|image|max:2048'
        ]);
        $unit = UnitKerja::where('nama', $this->unit)->first(); // Cari ID berdasarkan nama unit
        $kategoriJabatan = KategoriJabatan::where('nama', $this->jabatan)->first();
        $kategoriFungsional = KategoriJabatan::where('nama', $this->fungsional)->first(); // Cari ID berdasarkan nama kategori jabatan
        $kategoriUmum = KategoriJabatan::where('nama', $this->umum)->first();
        // Cari ID berdasarkan nama kategori jabatan
        // if (!$unit) {
        //     return back()->with('error', 'Unit tidak ditemukan.');
        // } elseif (!$kategoriJabatan) {
        //     return back()->with('error', 'Kategori Jabatan tidak ditemukan.');
        // }



        $user = User::findOrFail($this->user_id);



        // jika karyawan tetap
        if (strtolower($this->selectedJenisKaryawan) == 1) {
            $currentYear = Carbon::now('Asia/Jakarta')->year;

            $sudahAda = SisaCutiTahunan::where('user_id', $user->id)
                ->where('tahun', $currentYear)
                ->exists();

            if (!$sudahAda) {
                $jatahCuti = MasterJatahCuti::where('tahun', $currentYear)
                    ->value('jumlah_cuti') ?? 12;

                SisaCutiTahunan::firstOrCreate([
                    'user_id' => $user->id,
                    'tahun' => $currentYear,
                    'sisa_cuti' => $jatahCuti,
                ]);
            }
        }


        if ($this->tmt) {

            // apakah tmt user dan tmt form tidak sama
            if ($user->tmt != $this->tmt) {

                // cek apakah mempunyai penyesuaian
                $penyesuaian = Penyesuaian::where('user_id', $this->user_id)
                    ->where('status_penyesuaian', 1)
                    ->latest('created_at')
                    ->exists();

                if ($penyesuaian) {
                    //    jika memiliki penyesuaian 
                    return redirect()->route('detailkaryawan.show', $this->user_id)
                        ->with('error', 'Karyawan memiliki penyesuaian, TMT tidak dapat di ubah');
                }
            }



            $start = Carbon::parse($this->tmt);
            $now = Carbon::now();

            $jenis = JenisKaryawan::find($this->selectedJenisKaryawan)?->nama;

            if (strtolower($jenis) === 'kontrak') {
                // Hitung dalam bulan
                $this->masakerja = floor($start->diffInMonths($now));
                if ($this->masakerja >= 12) {
                    $currentYear = now('Asia/Jakarta')->year;

                    // 1. Ambil jatah cuti dari master, default ke 12 jika tidak ada
                    $jatahCuti = MasterJatahCuti::where('tahun', $currentYear)->value('jumlah_cuti') ?? 12;

                    // 2. Gunakan firstOrCreate agar tidak terjadi duplikat saat di-refresh (Testing Friendly)
                    SisaCutiTahunan::firstOrCreate(
                        [
                            'user_id' => $this->user_id,
                            'tahun'   => $currentYear
                        ],
                        [
                            'sisa_cuti' => $jatahCuti
                        ]
                    );
                } else {
                    // JIKA MASA KERJA < 12 BULAN 
                    // Cek apakah ada sisa cuti di database
                    $cekSisaCuti = SisaCutiTahunan::where('user_id', $this->user_id)
                        ->where('tahun', now('Asia/Jakarta')->year)
                        ->first();

                    if ($cekSisaCuti) {
                        // Jika ditemukan, maka hapus (delete) agar menjadi null saat dipanggil nanti
                        $cekSisaCuti->delete();
                    }

                    // Jika tidak ada, ya sudah (lanjut saja)
                }
            } else {
                // Hitung dalam tahun (pembulatan bawah)
                $this->masakerja = floor($start->floatDiffInYears($now));
            }
        }

        // Ambil ID kategori jabatan aktif terakhir (yang belum selesai)
        $oldJabatanId = RiwayatJabatan::where('user_id', $user->id)
            ->where('tunjangan', 'jabatan')
            ->whereNull('tanggal_selesai')
            ->latest('tanggal_mulai')
            ->value('kategori_jabatan_id');

        $oldFungsionalId = RiwayatJabatan::where('user_id', $user->id)
            ->where('tunjangan', 'fungsi')
            ->whereNull('tanggal_selesai')
            ->latest('tanggal_mulai')
            ->value('kategori_jabatan_id');

        $oldUmumId = RiwayatJabatan::where('user_id', $user->id)
            ->where('tunjangan', 'umum')
            ->whereNull('tanggal_selesai')
            ->latest('tanggal_mulai')
            ->value('kategori_jabatan_id');

        // Update riwayat jabatan
        $this->updateRiwayatJabatan($user->id, $oldJabatanId, $kategoriJabatan, 'jabatan');
        $this->updateRiwayatJabatan($user->id, $oldFungsionalId, $kategoriFungsional, 'fungsi');
        $this->updateRiwayatJabatan($user->id, $oldUmumId, $kategoriUmum, 'umum');
        // dd($oldJabatanId, $oldFungsionalId, $oldUmumId);

        $dataUrutan = UrutanKeuanganUser::where('user_id', $user->id)->first();

        // Simpan jenis_id lama dan baru untuk perbandingan
        $jenisIdLama = $user->jenis_id;
        $jenisIdBaru = $this->selectedJenisKaryawan;

        // Cek apakah terjadi perpindahan jenis karyawan
        if ($jenisIdLama != $jenisIdBaru) {

            // Rapikan Kategori Lama (Tutup Lubang)
            // Jika dia punya urutan di kategori lama, semua yang di bawahnya harus naik (-1)
            if ($dataUrutan) {
                UrutanKeuanganUser::whereHas('user', function ($q) use ($jenisIdLama) {
                    $q->where('jenis_id', $jenisIdLama);
                })
                    ->where('urutan', '>', $dataUrutan->urutan)
                    ->decrement('urutan');
            }

            // Tentukan Urutan di Kategori Baru (Taruh di Paling Bawah)
            $maxUrutanBaru = UrutanKeuanganUser::whereHas('user', function ($q) use ($jenisIdBaru) {
                $q->where('jenis_id', $jenisIdBaru);
            })->max('urutan') ?? 0;

            // Eksekusi Update atau Create data urutan
            if ($dataUrutan) {
                $dataUrutan->update(['urutan' => $maxUrutanBaru + 1]);
            } else {
                UrutanKeuanganUser::create([
                    'user_id' => $user->id,
                    'urutan'  => $maxUrutanBaru + 1
                ]);
            }
        }

        $user = User::findOrFail($this->user_id);

        // PENTING: Ambil jenis_id lama SEBELUM diupdate
        $jenisIdLama = $user->getOriginal('jenis_id') ?? $user->jenis_id;
        $jenisIdBaru = $this->selectedJenisKaryawan;

        // Ambil data urutan saat ini
        $dataUrutan = UrutanKeuanganUser::where('user_id', $user->id)->first();

        // Jalankan Update User
        $unit = UnitKerja::where('nama', $this->unit)->first();
        $kategoriJabatan = KategoriJabatan::where('nama', $this->jabatan)->first();
        $kategoriFungsional = KategoriJabatan::where('nama', $this->fungsional)->first();
        $kategoriUmum = KategoriJabatan::where('nama', $this->umum)->first();

        if ($this->photo) {
            $fileName = $this->photo->store('photos', 'public');
            $user->photo = basename($fileName);
        }

        $user->update([
            'name' => $this->nama ?? null,
            'slug' => Str::slug($this->nama) ?? null, // ← Tambahan
            'nip' => $this->nip ?? null,
            'email' => $this->email ?? null,
            'no_ktp' => $this->no_ktp ?? null,
            'no_hp' => $this->no_hp ?? null,
            'no_rek' => $this->no_rek ?? null,
            'kategori_pendidikan' => $this->selectedPendidikan ?? null,
            'pendidikan' => $this->namapendidikan ?? null,
            'institusi' => $this->institusi ?? null,
            'jk' => $this->jk ?? null,
            'alamat' => $this->alamat ?? null,
            'tempat' => $this->tempat ?? null,
            'tanggal_lahir' => $this->tanggal_lahir ?? null,
            'unit_id' => $unit->id ?? null,
            'jabatan_id' => $kategoriJabatan->id ?? null,
            'fungsi_id' => $kategoriFungsional->id ?? null,
            'umum_id' => $kategoriUmum->id ?? null,
            'jenis_id' => $this->selectedJenisKaryawan ?? null,
            'tmt' => $this->tmt ?? null,
            'tmt_masuk' => $this->tmt_masuk ?? null,
            'masa_kerja' => $this->masakerja ?? null,
            'gol_id' => $this->selectedGolongan ?? $this->gol ?? null,
            'khusus_id' => $this->khusus !== '' ? $this->khusus : null,
            'kategori_id' => $this->selectedPph ?? null,
            'type_shift' => $this->typeShift ?? null,
            'bpjs_ortu' =>  $this->bpjsOrtu ?? null,
        ]);

        // Update atau buat record SisaCutiTahunan untuk tahun berjalan jika ada input
        $currentYear = Carbon::now('Asia/Jakarta')->year;
        if ($this->sisa_cuti !== null || $this->cuti_tambahan !== null) {
            SisaCutiTahunan::updateOrCreate(
                ['user_id' => $user->id, 'tahun' => $currentYear],
                [
                    'sisa_cuti' => $this->sisa_cuti ?? 0,
                    'cuti_tambahan' => $this->cuti_tambahan ?? 0
                ]
            );
        }

        if ($jenisIdLama != $jenisIdBaru) {
            // 1. RAPIKAN KATEGORI LAMA (Tutup Lubang)
            if ($dataUrutan) {
                UrutanKeuanganUser::whereHas('user', function ($q) use ($jenisIdLama) {
                    $q->where('jenis_id', $jenisIdLama);
                })
                    ->where('urutan', '>', $dataUrutan->urutan)
                    ->decrement('urutan');
            }

            // 2. PINDAHKAN KE KATEGORI BARU (Taruh paling bawah)
            // Kita hitung orang LAIN di kategori baru (kecuali si user ini sendiri)
            $totalOrangKategoriBaru = UrutanKeuanganUser::whereHas('user', function ($q) use ($jenisIdBaru) {
                $q->where('jenis_id', $jenisIdBaru);
            })
                ->where('user_id', '!=', $user->id) // Jangan hitung diri sendiri dulu
                ->count();

            $nomorUrutBaru = $totalOrangKategoriBaru + 1;

            UrutanKeuanganUser::updateOrCreate(
                ['user_id' => $user->id],
                ['urutan' => $nomorUrutBaru]
            );
        } else {
            // JIKA TIDAK PINDAH JENIS, tapi data urutan belum ada sama sekali (Kasus '-')
            if (!$dataUrutan) {
                $totalCount = UrutanKeuanganUser::whereHas('user', function ($q) use ($jenisIdBaru) {
                    $q->where('jenis_id', $jenisIdBaru);
                })->count();

                UrutanKeuanganUser::create([
                    'user_id' => $user->id,
                    'urutan'  => $totalCount + 1
                ]);
            }
        }

        $this->syncUserRoles($user);

        return redirect()->route('detailkaryawan.show', $this->user_id)
            ->with('success', 'Karyawan berhasil diupdate.');
    }

    private function updateRiwayatJabatan($userId, $oldId, $newKategori, $tunjangan)
    {
        $newId = $newKategori?->id;
        $tunjanganKey = $tunjangan;

        // Kalau sama-sama null, lanjut tetap tutup riwayat jika ada yang masih aktif
        if ($oldId === $newId && !is_null($newId)) {
            logger("Tidak ada perubahan nilai $tunjangan - user $userId - kategori_jabatan_id $newId");
            return;
        }

        // Tutup riwayat aktif jika: diubah atau dikosongkan
        $query = RiwayatJabatan::where('user_id', $userId)
            ->where('tunjangan', $tunjanganKey)
            ->whereNull('tanggal_selesai');

        if (!is_null($oldId)) {
            $query->where('kategori_jabatan_id', $oldId);
        }

        $updated = $query->update(['tanggal_selesai' => now('Asia/Jakarta')]);
        logger("Update selesai: $updated untuk $tunjanganKey - user $userId - kategori_jabatan_id " . ($oldId ?? 'null'));

        // Buat riwayat baru jika ada data baru yang berbeda
        if (!is_null($newId) && $oldId !== $newId) {
            RiwayatJabatan::create([
                'user_id' => $userId,
                'kategori_jabatan_id' => $newId,
                'tunjangan' => $tunjanganKey,
                'tanggal_mulai' => now('Asia/Jakarta'),
                'tanggal_selesai' => null,
            ]);
            logger("Riwayat baru ditambahkan untuk $tunjanganKey - user $userId - kategori_jabatan_id $newId");
        }
    }

    public function savekaryawan()
    {
        if ($this->jabatan !== $this->jabatanAwal) {
            $this->dispatch('confirmJabatanChange'); // Panggil event ke browser
            return; // Hentikan eksekusi agar tidak langsung menyimpan sebelum konfirmasi
        }
        if ($this->fungsional !== $this->fungsionalAwal) {
            $this->dispatch('confirmFungsionalChange'); // Panggil event ke browser
            return; // Hentikan eksekusi agar tidak langsung menyimpan sebelum konfirmasi
        }
        if ($this->umum !== $this->umumAwal) {
            $this->dispatch('confirmUmumChange'); // Panggil event ke browser
            return; // Hentikan eksekusi agar tidak langsung menyimpan sebelum konfirmasi
        }

        $this->updateKaryawan();
    }
    public function updateKaryawanConfirmed()
    {
        $this->jabatanChanged = false; // Reset perubahan
        $this->jabatanAwal = $this->jabatan; // Update nilai awal agar tidak terdeteksi perubahan lagi
        $this->fungsionalChanged = false; // Reset perubahan
        $this->fungsionalAwal = $this->fungsional; // Update nilai awal agar tidak terdeteksi perubahan lagi
        $this->umumChanged = false; // Reset perubahan
        $this->umumAwal = $this->umum; // Update nilai awal agar tidak terdeteksi perubahan lagi

        // Lanjutkan proses update karyawan seperti di updateKaryawan()
        $this->updateKaryawan();
    }

    public function updatedSelectedJenisKaryawan($id)
    {
        $this->jenisKaryawanNama = JenisKaryawan::find($id)?->nama;

        // Rehitung masa kerja berdasarkan jenis karyawan saat ini
        if ($this->tmt) {
            $start = Carbon::parse($this->tmt);
            $now = Carbon::now();

            if (strtolower($this->jenisKaryawanNama) === 'kontrak') {
                $this->masakerja = floor($start->diffInMonths($now)); // dalam bulan
            } else {
                $this->masakerja = floor($start->floatDiffInYears($now)); // dalam tahun
            }
        }
    }

    public function updatedTmt($value)
    {
        if (!$value) return;

        $start = Carbon::parse($value);
        $now = Carbon::now();

        if (strtolower($this->jenisKaryawanNama) === 'kontrak') {
            $this->masakerja = floor($start->diffInMonths($now));
        } else {
            $this->masakerja = floor($start->floatDiffInYears($now));
        }

        // Refresh golongan otomatis
        if ($this->selectedPendidikan) {
            $this->updatedSelectedPendidikan($this->selectedPendidikan);
        }
    }

    public function updatedSelectedRoles($value)
    {
        if ((string) $this->selectedRoleOpsional === (string) $value) {
            $this->selectedRoleOpsional = '';
        }
    }

    private function loadSelectedUserRoles(User $user): void
    {
        $priority = [
            'Super Admin',
            'Direktur',
            'Wadir',
            'Manager',
            'Kepala Seksi Kepegawaian',
            'Kepala Seksi Keuangan',
            'Kepala Seksi',
            'Kepala Unit',
            'Kepala Instalasi',
            'Kepala Ruang',
            'Kepala Sub Unit',
            'Penanggung Jawab',
            'Koordinator',
            'Staf Kepegawaian',
            'Staf Keuangan',
            'Staf',
        ];

        $sortedRoles = $user->roles->sortBy(function ($role) use ($priority) {
            $idx = array_search($role->name, $priority);

            return $idx === false ? 999 : $idx;
        })->values();

        $this->selectedRoles = isset($sortedRoles[0]) ? (string) $sortedRoles[0]->id : '';
        $this->selectedRoleOpsional = isset($sortedRoles[1]) ? (string) $sortedRoles[1]->id : '';
    }

    private function syncUserRoles(User $user): void
    {
        $authUser = auth()->user();
        if (! $authUser || (! $authUser->can('hak-akses') && ! $authUser->hasRole('Super Admin'))) {
            return;
        }

        $roleIds = array_values(array_unique(array_filter([
            $this->selectedRoles,
            $this->selectedRoleOpsional,
        ])));

        $roles = ! empty($roleIds)
            ? Role::whereIn('id', $roleIds)->pluck('name')->toArray()
            : [];

        $user->syncRoles($roles);
    }

    public function render()
    {
        return view('livewire.karyawan-form');
    }
}
