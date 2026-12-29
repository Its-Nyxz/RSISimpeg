<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Gapok;
use App\Models\GajiBruto;
use App\Models\UnitKerja;
use App\Models\MasterTrans;
use App\Models\Penyesuaian;
use Illuminate\Support\Str;
use App\Models\MasterFungsi;
use App\Models\MasterKhusus;
use App\Models\JadwalAbsensi;
use App\Models\MasterJabatan;
use App\Models\KategoriJabatan;
use App\Models\MasterPendidikan;
use App\Models\JenisFile;
use App\Models\SourceFile;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = [
        'id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->slug = Str::slug($model->name);
        });

        // Jika ingin memperbarui slug saat nama berubah:
        static::updating(function ($model) {
            $model->slug = Str::slug($model->name);
        });
    }

    public function getNamaBersihAttribute()
    {
        $name = $this->name;

        // Hapus awalan gelar
        $name = preg_replace('/^(drg\.?|dr\.?|drs\.?|drh\.?)\s+/i', '', $name);

        // Hapus gelar belakang berbasis spasi atau singkatan tanpa koma
        $name = preg_replace('/\s+(Sp\.\w+|M\.\w+|S\.\w+|MKes|M\.Kes|SKp)$/i', '', $name);

        // Hapus gelar dengan koma di akhir, fleksibel terhadap titik dan spasi
        $name = preg_replace(
            '/,\s*(A(\.?)(Md)?\.?\s*Kep\.?|Amd\.?Kep\.?|SE|S\.Sos|Sp\.An|Sp\.Rad|Sp\s*U|Sp\s*PK|S\.KM|S\.Farm\s*Apt)\.?/i',
            '',
            $name
        );

        return trim($name);
    }

    /**
     * Relasi ke MasterFungsi.
     */
    public function golongan()
    {
        return $this->belongsTo(MasterGolongan::class, 'gol_id');
    }
    public function fungsi()
    {
        return $this->belongsTo(MasterFungsi::class, 'fungsi_id');
    }
    public function jabatan()
    {
        return $this->belongsTo(MasterJabatan::class, 'jabatan_id');
    }
    public function umums()
    {
        return $this->belongsTo(MasterUmum::class, 'umum_id');
    }
    public function kategorijabatan()
    {
        return $this->belongsTo(KategoriJabatan::class, 'jabatan_id');
    }
    public function kategorifungsional()
    {
        return $this->belongsTo(KategoriJabatan::class, 'fungsi_id');
    }
    public function kategoriumum()
    {
        return $this->belongsTo(KategoriJabatan::class, 'umum_id');
    }
    public function trans()
    {
        return $this->belongsTo(MasterTrans::class, 'trans_id');
    }
    public function khusus()
    {
        return $this->belongsTo(MasterKhusus::class, 'khusus_id');
    }

    public function pendidikanUser()
    {
        return $this->belongsTo(MasterPendidikan::class, 'kategori_pendidikan');
    }
    public function jenis()
    {
        return $this->belongsTo(JenisKaryawan::class, 'jenis_id');
    }
    public function penyesuaians()
    {
        return $this->hasMany(Penyesuaian::class, 'user_id');
    }
    /**
     * Relasi ke GajiBruto.
     */
    public function gajiBruto()
    {
        return $this->hasMany(GajiBruto::class, 'user_id');
    }

    public function kategoriPPH()
    {
        return $this->belongsTo(Kategoripph::class, 'kategori_id');
    }
    public function kategoriPphInduk()
    {
        return $this->kategoriPPH?->parent ?? $this->kategoriPPH;
    }

    public function historyPendidikan()
    {
        return $this->hasMany(HistoryPendidikan::class, 'user_id');
    }

    public function historyGapok()
    {
        return $this->hasMany(Gapok::class, 'user_id');
    }

    public function pendingGolonganGapok()
    {
        return $this->hasOne(Gapok::class)
            ->where('jenis_kenaikan', 'golongan')
            ->where('status', false)
            ->latestOfMany();
    }

    public function jadwalabsensi()
    {
        return $this->hasMany(JadwalAbsensi::class, 'user_id');
    }
    public function unitKerja()
    {
        return $this->belongsTo(UnitKerja::class, 'unit_id');
    }

    /**
     * Memeriksa hak khusus untuk persetujuan akhir cuti.
     */
    public function canApproveFinalCuti(): bool
    {
        return $this->isKepegawaian();
    }

    /**
     * Memeriksa apakah user berhak mengakses halaman Approval Cuti.
     */

    public function canAccessApprovalCuti(): bool
    {
        // Hak akses khusus Kepegawaian dan permission eksplisit.
        if ($this->canApproveFinalCuti() || $this->can('approval-cuti')) {
            return true;
        }

        $kategoriId = $this->kategori_jabatan_cuti_id;

        if (!$kategoriId) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table(
            'approver_pengaturan_atasan_cutis as apc'
        )
            ->join(
                'pengaturan_atasan_cutis as pac',
                'pac.id',
                '=',
                'apc.pengaturan_atasan_cuti_id'
            )
            ->where('pac.aktif', 1)
            ->where('apc.approver_jabatan_id', $kategoriId)
            ->where(function ($query) {
                $query->whereNull('apc.approver_unit_id')
                    ->orWhere('apc.approver_unit_id', $this->unit_id);
            })
            ->whereExists(function ($query) {
                $query->select(
                    \Illuminate\Support\Facades\DB::raw(1)
                )
                    ->from('detail_pengaturan_atasan_cutis as detail')
                    ->whereColumn(
                        'detail.pengaturan_atasan_cuti_id',
                        'pac.id'
                    );
            })
            ->exists();
    }

    /**
     * Mengambil kategori jabatan untuk kebutuhan approval cuti.
     */
    public function getKategoriJabatanCutiIdAttribute(): ?int
    {
        // Prioritas 1: jabatan_id langsung menunjuk kategori jabatan.
        if ($this->jabatan_id) {
            $kategoriId = \Illuminate\Support\Facades\DB::table('kategori_jabatans')
                ->where('id', $this->jabatan_id)
                ->value('id');

            if ($kategoriId) {
                return (int) $kategoriId;
            }

            // Prioritas 2: jabatan_id menunjuk master_jabatan.
            $kategoriId = \Illuminate\Support\Facades\DB::table('master_jabatan')
                ->where('id', $this->jabatan_id)
                ->value('katjab_id');

            if ($kategoriId) {
                return (int) $kategoriId;
            }
        }

        // Prioritas 3: riwayat jabatan aktif.
        $kategoriAktif = \Illuminate\Support\Facades\DB::table('riwayat_jabatans')
            ->where('user_id', $this->id)
            ->whereNull('tanggal_selesai')
            ->whereNotNull('kategori_jabatan_id')
            ->distinct()
            ->pluck('kategori_jabatan_id');

        if ($kategoriAktif->count() === 1) {
            return (int) $kategoriAktif->first();
        }

        // Daryanto: jabatan berdasarkan Excel server adalah Penata Anastesi.
        if (
            strtolower(trim($this->name)) === 'daryanto'
            && $kategoriAktif->contains(12)
        ) {
            return 12;
        }

        return null;
    }

    public function absen()
    {
        return $this->hasMany(Absen::class, 'user_id');
    }

    public function izinKaryawan()
    {
        return $this->hasMany(IzinKaryawan::class, 'user_id');
    }

    public function cutiKaryawan()
    {
        return $this->hasMany(CutiKaryawan::class, 'user_id');
    }

    public function sisaCutiTahunan()
    {
        return $this->hasOne(SisaCutiTahunan::class);
    }

    public function potonganBulanan()
    {
        return $this->hasMany(Potongan::class);
    }

    public function riwayatJabatan()
    {
        return $this->hasMany(RiwayatJabatan::class, 'user_id');
    }

    public function sourceFiles()
    {
        return $this->hasMany(SourceFile::class);
    }

    public function urutanKeuangan()
    {
        return $this->hasOne(UrutanKeuanganUser::class, 'user_id');
    }

    public function kpiPenilaians()
    {
        return $this->hasMany(KpiPenilaian::class, 'user_id');
    }

    /**
     * Mendapatkan daftar data profil dan dokumen yang belum diisi atau diupload.
     *
     * @param \Illuminate\Database\Eloquent\Collection|null $allJenisFiles
     * @return array
     */
    public function getIncompleteData($allJenisFiles = null): array
    {
        $missing = [];

        $isEmpty = function ($val) {
            return $val === null || trim((string) $val) === '';
        };

        // 1. Data Profil / Biodata
        if ($isEmpty($this->photo)) {
            $missing[] = ['type' => 'profil', 'label' => 'Foto Profil'];
        }
        if ($isEmpty($this->nip)) {
            $missing[] = ['type' => 'profil', 'label' => 'NIP'];
        }
        if ($isEmpty($this->no_ktp)) {
            $missing[] = ['type' => 'profil', 'label' => 'No. KTP'];
        }
        if ($isEmpty($this->no_hp)) {
            $missing[] = ['type' => 'profil', 'label' => 'No. WhatsApp / HP'];
        }
        if ($isEmpty($this->no_rek)) {
            $missing[] = ['type' => 'profil', 'label' => 'No. Rekening'];
        }
        if ($isEmpty($this->tempat)) {
            $missing[] = ['type' => 'profil', 'label' => 'Tempat Lahir'];
        }
        if ($isEmpty($this->tanggal_lahir)) {
            $missing[] = ['type' => 'profil', 'label' => 'Tanggal Lahir'];
        }
        if ($this->jk === null || $this->jk === '') {
            $missing[] = ['type' => 'profil', 'label' => 'Jenis Kelamin'];
        }
        if ($isEmpty($this->alamat)) {
            $missing[] = ['type' => 'profil', 'label' => 'Alamat'];
        }
        if ($isEmpty($this->kategori_pendidikan) && $isEmpty($this->pendidikan)) {
            $missing[] = ['type' => 'profil', 'label' => 'Pendidikan Terakhir'];
        }
        if ($isEmpty($this->institusi)) {
            $missing[] = ['type' => 'profil', 'label' => 'Institusi Pendidikan'];
        }
        if ($isEmpty($this->unit_id)) {
            $missing[] = ['type' => 'profil', 'label' => 'Unit Kerja'];
        }
        if ($isEmpty($this->jabatan_id) && $isEmpty($this->fungsi_id)) {
            $missing[] = ['type' => 'profil', 'label' => 'Jabatan'];
        }

        // 2. Dokumen / Berkas Upload
        if ($allJenisFiles === null) {
            $allJenisFiles = JenisFile::all();
        }

        $uploadedJenisIds = $this->relationLoaded('sourceFiles')
            ? $this->sourceFiles->pluck('jenis_file_id')->filter()->unique()->toArray()
            : $this->sourceFiles()->pluck('jenis_file_id')->filter()->unique()->toArray();

        foreach ($allJenisFiles as $jenis) {
            if (!in_array($jenis->id, $uploadedJenisIds)) {
                $missing[] = [
                    'type' => 'dokumen',
                    'label' => 'Berkas ' . $jenis->name,
                ];
            }
        }

        return $missing;
    }

    public function getIncompleteDataAttribute(): array
    {
        return $this->getIncompleteData();
    }

    /**
     * Memeriksa apakah user adalah bagian dari tim Kepegawaian (HRD/Super Admin) untuk Final Approval.
     * Tidak menggunakan ID statis agar kebal terhadap perbedaan ID database server vs lokal.
     * Kepala Ruang / Kepala Unit di luar Kepegawaian selalu bernilai FALSE sehingga hanya
     * dapat menyetujui staf bawahannya sendiri (approval tingkat 1).
     */
    public function isKepegawaian(): bool
    {
        // 0. Permission eksplisit (Standar Spatie: jika ada role yang diberi permission khusus ini)
        if ($this->can('approval-cuti-final') || $this->can('approval-kepegawaian')) {
            return true;
        }

        // 1. Super Admin selalu punya hak approval final
        if ($this->hasRole('Super Admin') || $this->roles->pluck('name')->contains('Super Admin')) {
            return true;
        }

        // 2. Cek nama Role khusus Kepegawaian (misal: 'PJ Adm Kepegawaian', 'Staf Adm Kepegawaian', 'Adm Kepeg')
        foreach ($this->roles as $role) {
            $rName = strtolower($role->name ?? '');
            if (str_contains($rName, 'kepeg')) {
                return true;
            }
        }

        // 3. Cek Unit Kerja user (Kode 'AK' / 'PGW', atau nama unit mengandung 'kepeg' seperti 'ADM KEPEGAWAIAN')
        $unit = $this->unitKerja;
        if ($unit) {
            $unitKode = strtoupper($unit->kode ?? '');
            if (in_array($unitKode, ['AK', 'PGW'])) {
                return true;
            }
            $uNama = strtolower($unit->nama ?? '');
            if (str_contains($uNama, 'kepeg')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah user berhak membantu mengunggah / mengunduh berkas kelengkapan karyawan lain.
     * Hanya berlaku untuk Super Admin dan tim Kepegawaian (ADM KEPEGAWAIAN / role kepeg),
     * atau role yang secara eksplisit memiliki permission upload-kelengkapan-karyawan.
     */
    public function canUploadKelengkapanKaryawan(): bool
    {
        return $this->hasRole('Super Admin')
            || $this->isKepegawaian()
            || $this->can('upload-kelengkapan-karyawan');
    }

    /**
     * Mengambil seluruh user tim Kepegawaian (untuk notifikasi verifikator final atau fallback approver)
     */
    public static function getKepegawaianUsers()
    {
        return static::whereHas('roles', function ($q) {
                $q->where('name', 'Super Admin')
                  ->orWhere('name', 'like', '%kepeg%');
            })
            ->orWhereHas('unitKerja', function ($q) {
                $q->whereIn('kode', ['AK', 'PGW'])
                  ->orWhere('nama', 'like', '%kepeg%');
            })
            ->get()
            ->unique('id');
    }
}
