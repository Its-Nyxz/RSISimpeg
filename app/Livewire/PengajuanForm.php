<?php

namespace App\Livewire;

use App\Models\CutiKaryawan;
use App\Models\DetailPengaturanAtasanCuti;
use App\Models\IzinKaryawan;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\MasterJatahCuti;
use App\Models\Shift;
use App\Models\SisaCutiTahunan;
use App\Models\TukarJadwal;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\PengaturanAtasanCuti;
use App\Notifications\UserNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class PengajuanForm extends Component
{
    use WithFileUploads;

    public $id;

    public $tipe;

    public $judul;

    public $deskripsi;

    public $kategori_cuti = 'tahunan';

    public $tanggal_mulai;

    public $tanggal_selesai;

    public $tanggal;

    public $keterangan;

    /** @var TemporaryUploadedFile|null */
    public $bukti_izin;

    /** @var TemporaryUploadedFile|null */
    public $bukti_cuti;

    public $jenis_cuti_id;

    public $jenis_cutis;

    public $durasi_default;

    public $jenis_izins_id;

    public $jenis_izins;

    public $shift_id;

    public $shifts;

    public $userid;

    public $karyawans = [];

    // Untuk menerima tipe dari controller
    public function mount($tipe, $userid = null)
    {
        $this->tipe = $tipe;
        $this->userid = $userid;

        if ($tipe === 'cuti') {
            $this->judul = 'Pengajuan Cuti';
            $this->deskripsi = 'Silakan isi form untuk mengajukan cuti.';
            $this->jenis_cutis = JenisCuti::all();

            if ($this->userid !== null) {
                $this->karyawans = User::find($this->userid);
            } else {
                $this->userid = auth()->id();
                $this->karyawans = auth()->user();
            }
        } elseif ($tipe === 'ijin') {
            $this->judul = 'Pengajuan Izin';
            $this->deskripsi = 'Silakan isi form untuk mengajukan izin.';
            $this->jenis_izins = JenisIzin::all();
        } elseif ($tipe === 'tukar_jadwal') {
            $this->judul = 'Pengajuan Tukar Jadwal';
            $this->deskripsi = 'Silakan isi form untuk menukar jadwal.';
        }
    }

    private function cekMasaKerjaBolehCuti($user)
    {
        // Kalau data masa_kerja kosong/null, default dianggap belum boleh cuti
        if (! $user->masa_kerja) {
            return false;
        }

        return $user->masa_kerja >= 12;
    }

    /**
     * Menentukan apakah jenis cuti yang dipilih perlu melampirkan foto.
     * Cuti tahunan, melahirkan, keguguran, dan pernikahan TIDAK perlu foto
     * (input foto disembunyikan di form).
     * Dicocokkan lewat nama jenis cuti (tidak peka huruf besar/kecil).
     */
    public function perluFotoCuti(): bool
    {
        $nama = strtolower(
            JenisCuti::find($this->jenis_cuti_id)?->nama_cuti ?? ''
        );

        $tanpaFoto = ['tahunan'];

        foreach ($tanpaFoto as $kata) {
            if (str_contains($nama, $kata)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Menentukan apakah jenis izin yang dipilih perlu melampirkan foto.
     * Izin pernikahan, anak/suami/istri opname, anggota keluarga meninggal,
     * istri karyawan melahirkan/persalinan, dan menghitankan anak TIDAK perlu foto
     * (input foto disembunyikan di form).
     * Dicocokkan lewat nama jenis izin (tidak peka huruf besar/kecil).
     */
public function perluFotoIzin(): bool
{
    return JenisIzin::find($this->jenis_izins_id)?->perluFoto() ?? true;
}

    // Jenis izin yang tidak perlu foto: buang foto yang sempat dipilih
    public function updatedJenisIzinsId()
    {
        if (! $this->perluFotoIzin()) {
            $this->bukti_izin = null;
            $this->resetErrorBag('bukti_izin');
        }
    }

    // Jika jenis cuti dipilih, ambil durasi default dan hitung tanggal selesai
    public function updatedJenisCutiId()
    {
        $cuti = JenisCuti::find($this->jenis_cuti_id);

        if ($cuti) {
            // Jika cuti tahunan, abaikan durasi default
            if ($cuti->nama_cuti === 'Cuti Tahunan') {
                $this->durasi_default = null;
                $this->tanggal_selesai = null;
            } else {
                $this->durasi_default = $cuti->durasi_default;
                $this->hitungTanggalSelesai();
            }
        }

        // Jenis cuti yang tidak perlu foto: buang foto yang sempat dipilih
        if (! $this->perluFotoCuti()) {
            $this->bukti_cuti = null;
            $this->resetErrorBag('bukti_cuti');
        }
    }

    // Jika tanggal mulai diubah, hitung tanggal selesai (kecuali cuti tahunan)
    public function updatedTanggalMulai()
    {
        $cuti = JenisCuti::find($this->jenis_cuti_id);

        if ($cuti && $cuti->nama_cuti !== 'Cuti Tahunan') {
            $this->hitungTanggalSelesai();
        }
    }

    private function hitungTanggalSelesai()
    {
        if ($this->tanggal_mulai && $this->durasi_default) {
            $this->tanggal_selesai = date(
                'Y-m-d',
                strtotime(
                    $this->tanggal_mulai.
                    " +{$this->durasi_default} days -1"
                )
            );
        }
    }

    // Jika tanggal diubah, ambil shift berdasarkan unit user
    public function updatedTanggal()
    {
        if ($this->tipe === 'tukar_jadwal') {
            $this->ambilShiftsBerdasarkanUnitUser();
        }
    }

    // Ambil shift berdasarkan unit user
    private function ambilShiftsBerdasarkanUnitUser()
    {
        $user = auth()->user();

        if ($user) {
            $this->shifts = Shift::where('unit_id', $user->unit_id)
                ->get();
        }
    }

private function findNextApproversWithSkip($targetUser)
{
    $kategoriJabatanId = $targetUser->kategori_jabatan_cuti_id;

    if (!$kategoriJabatanId) {
        return collect();
    }

    // Cari konfigurasi aktif berdasarkan kategori dan unit pemohon.
    // Unit NULL berlaku lintas unit.
    $pengaturan = PengaturanAtasanCuti::query()
        ->where('aktif', true)
        ->whereHas('bawahan', function ($query) use ($targetUser, $kategoriJabatanId) {
            $query->where('pemohon_jabatan_id', $kategoriJabatanId)
                ->where(function ($unitQuery) use ($targetUser) {
                    $unitQuery->where('pemohon_unit_id', $targetUser->unit_id)
                        ->orWhereNull('pemohon_unit_id');
                });
        })
        ->with(['bawahan', 'approvers'])
        ->get();

    // Prioritaskan konfigurasi unit spesifik.
    $aturanSpesifik = $pengaturan->filter(function ($item) use ($targetUser, $kategoriJabatanId) {
        return $targetUser->unit_id !== null
            && $item->bawahan->contains(function ($detail) use ($targetUser, $kategoriJabatanId) {
                return (int) $detail->pemohon_jabatan_id === (int) $kategoriJabatanId
                    && $detail->pemohon_unit_id !== null
                    && (int) $detail->pemohon_unit_id === (int) $targetUser->unit_id;
            });
    });

    if ($aturanSpesifik->isNotEmpty()) {
        $pengaturan = $aturanSpesifik;
    } else {
        // Gunakan konfigurasi lintas unit jika tidak ada aturan spesifik.
        $pengaturan = $pengaturan->filter(function ($item) use ($kategoriJabatanId) {
            return $item->bawahan->contains(function ($detail) use ($kategoriJabatanId) {
                return (int) $detail->pemohon_jabatan_id === (int) $kategoriJabatanId
                    && $detail->pemohon_unit_id === null;
            });
        });
    }

    // Pastikan hanya ada satu kelompok konfigurasi yang cocok.
    if ($pengaturan->count() !== 1) {
        return collect();
    }

    $aturan = $pengaturan->first();
    $daftarApprover = collect();

    // Ambil seluruh approver dari pivot.
    foreach ($aturan->approvers as $konfigurasi) {
        if (!$konfigurasi->approver_jabatan_id) {
            continue;
        }

        $query = User::query()
            ->where('id', '!=', $targetUser->id);

        if ($konfigurasi->approver_unit_id !== null) {
            $query->where('unit_id', $konfigurasi->approver_unit_id);
        }

        $calonApprover = $query->get()->filter(function ($user) use ($konfigurasi) {
            return (int) $user->kategori_jabatan_cuti_id
                === (int) $konfigurasi->approver_jabatan_id;
        });

        // Setiap konfigurasi harus menemukan tepat satu user.
        if ($calonApprover->count() !== 1) {
            return collect();
        }

        $daftarApprover = $daftarApprover->merge($calonApprover);
    }

    return $daftarApprover
        ->unique('id')
        ->values();
}

    public function save()
    {
        $user = $this->userid
            ? User::find($this->userid)
            : auth()->user();

        $unitKepegawaianId = UnitKerja::where(
            'nama',
            'KEPEGAWAIAN'
        )->value('id');

        $kepegawaianUsers = User::where(
            'unit_id',
            $unitKepegawaianId
        )->get();

        if ($this->tipe === 'cuti') {
            // Foto wajib hanya untuk jenis cuti di luar tahunan, melahirkan,
            // keguguran, dan pernikahan (empat jenis itu tidak perlu foto)
            $perluFoto = $this->perluFotoCuti();

            $this->validate([
                'jenis_cuti_id' => 'required|exists:jenis_cutis,id',
                'kategori_cuti' => 'required|in:tahunan,tambahan',
                'tanggal_mulai' => $this->userid
                    ? 'required|date'
                    : 'required|date|after_or_equal:today',
                'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
                'keterangan' => 'nullable|string|max:255',
                'bukti_cuti' => $perluFoto
                    ? 'required|file|mimes:jpg,jpeg,png,pdf|max:2048'
                    : 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            ], [
                'bukti_cuti.required' => 'Foto surat cuti wajib dilampirkan untuk jenis cuti ini.',
            ]);

            $user = $this->userid
                ? User::find($this->userid)
                : auth()->user();

            $unitKepegawaianId = 87;

// Ambil ID status Dibatalkan.
$statusBatalId = \App\Models\StatusCuti::where(
    'nama_status',
    'Dibatalkan'
)->value('id');

// Validasi bentrok tanggal cuti.
$cekCutiSama = CutiKaryawan::where('user_id', $user->id)
    ->whereNotIn('status_cuti_id', array_filter([
        2, // Ditolak
        $statusBatalId, // Dibatalkan
    ]))
    ->whereDate('tanggal_mulai', '<=', $this->tanggal_selesai)
    ->whereDate('tanggal_selesai', '>=', $this->tanggal_mulai)
    ->exists();

if ($cekCutiSama) {
    $this->dispatch(
        'swal:modal',
        icon: 'error',
        title: 'Pengajuan Gagal',
        text: 'Anda sudah memiliki pengajuan cuti pada rentang tanggal tersebut.'
    );

    return;
}


            if ($this->jenis_cuti_id == 1) {
                if ($user->jenis_id != 1 || empty($user->jenis_id)) {
                    // Jika semua data kosong
                    if (
                        empty($user->jenis_id) &&
                        empty($user->tmt_masuk) &&
                        empty($user->tmt)
                    ) {
                        $this->dispatch(
                            'swal:modal',
                            icon: 'error',
                            title: 'Pengajuan Ditolak',
                            text: 'Data Jenis Karyawan & TMT belum terisi'
                        );

                        return;
                    }

                    // Jika jenis karyawan kosong
                    if (empty($user->jenis_id)) {
                        $this->dispatch(
                            'swal:modal',
                            icon: 'error',
                            title: 'Pengajuan Ditolak',
                            text: 'Data Jenis Karyawan belum terisi'
                        );

                        return;
                    }

                    // Jika TMT masuk kosong
                    if (empty($user->tmt_masuk)) {
                        $this->dispatch(
                            'swal:modal',
                            icon: 'error',
                            title: 'Pengajuan Ditolak',
                            text: 'Data TMT masuk belum terisi'
                        );

                        return;
                    }

                    // Jika TMT kosong
                    if (empty($user->tmt)) {
                        $this->dispatch(
                            'swal:modal',
                            icon: 'error',
                            title: 'Pengajuan Ditolak',
                            text: 'Data TMT belum terisi'
                        );

                        return;
                    }

                    // Cek masa kerja karyawan kontrak
                    $now = now('Asia/Jakarta');
                    $tmt = Carbon::parse($user->tmt, 'Asia/Jakarta');
                    $targetTanggal = $tmt->copy()->addMonths(12);

                    if ($user->jenis_id === 3) {
                        if (! $now->greaterThanOrEqualTo($targetTanggal)) {
                            $sisaBulan = ceil(
                                $now->floatDiffInMonths($targetTanggal)
                            );

                            $this->dispatch(
                                'swal:modal',
                                icon: 'error',
                                title: 'Pengajuan Ditolak',
                                text: "Maaf, karyawan kontrak baru bisa cuti setelah 12 bulan. Sisa masa tunggu: $sisaBulan bulan lagi."
                            );

                            return;
                        } else {
                            $tahunCuti = Carbon::parse($this->tanggal_mulai)->year;

                            // Ambil jatah cuti dari master, default 12
                            $jatahCuti = MasterJatahCuti::where(
                                'tahun',
                                $tahunCuti
                            )->value('jumlah_cuti') ?? 12;

                            // Buat sisa cuti jika belum ada
                            SisaCutiTahunan::firstOrCreate(
                                [
                                    'user_id' => $user->id,
                                    'tahun' => $tahunCuti,
                                ],
                                [
                                    'sisa_cuti' => $jatahCuti,
                                ]
                            );
                        }
                    }
                }

                // Validasi masa kerja karyawan kontrak
                if (
                    $user->jenis_id === 3 &&
                    ! $this->cekMasaKerjaBolehCuti($user)
                ) {
                    $this->dispatch(
                        'swal:modal',
                        icon: 'error',
                        title: 'Pengajuan Ditolak',
                        text: 'Karyawan kontrak belum memenuhi masa kerja minimal 12 bulan.'
                    );

                    return;
                }

                // Inisialisasi saldo cuti jika belum ada untuk tahun pelaksanaan cuti
                $tahunCuti = Carbon::parse($this->tanggal_mulai)->year;
                $jatahCuti = MasterJatahCuti::where('tahun', $tahunCuti)->value('jumlah_cuti') ?? 12;
                SisaCutiTahunan::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'tahun' => $tahunCuti,
                    ],
                    [
                        'sisa_cuti' => $jatahCuti,
                    ]
                );
            }

// Cari approver berdasarkan aturan konfigurasi
$approvers = $this->findNextApproversWithSkip($user);

// Pastikan minimal ada satu approver
if ($approvers->isEmpty()) {
    $this->dispatch(
        'swal:modal',
        icon: 'error',
        title: 'Pengajuan Gagal',
        text: 'Approver belum ditemukan atau aturan approval belum valid. Silakan hubungi Kepegawaian.'
    );

    return;
}

$approver = $approvers->first();
// Hitung jumlah hari cuti
$jumlah_hari = (
    strtotime($this->tanggal_selesai) -
    strtotime($this->tanggal_mulai)
) / 86400 + 1;

// Simpan lampiran cuti jika diperlukan
$buktiCuti = null;

if (
    $perluFoto &&
    $this->bukti_cuti instanceof TemporaryUploadedFile
) {
    $fileName = $this->bukti_cuti->store(
        'photos/bukti-cuti',
        'public'
    );

    $buktiCuti = basename($fileName);
}

// Simpan pengajuan cuti
$statusCuti = $user->hasRole('Kepala Instalasi') ? 4 : 3;
$cuti = CutiKaryawan::create([
    'user_id' => $user->id,
    'jenis_cuti_id' => $this->jenis_cuti_id,
    'status_cuti_id' => $statusCuti,
    'approver_user_id' => $approver->id,
    'kategori_cuti' => $this->kategori_cuti,
    'tanggal_mulai' => $this->tanggal_mulai,
    'tanggal_selesai' => $this->tanggal_selesai,
    'jumlah_hari' => $jumlah_hari,
    'keterangan' => $this->keterangan,
    'bukti_cuti' => $buktiCuti,
]);

// Buat pesan notifikasi
$jenis_cuti = JenisCuti::find($this->jenis_cuti_id);

$message = 'Pengajuan Cuti <b>'.e($user->name).'</b> '.
    'mulai <b>'.e($this->tanggal_mulai).
    '</b> sampai <b>'.e($this->tanggal_selesai).'</b> '.
    '('.e(optional($jenis_cuti)->nama_cuti ?? '-').') '.
    'dengan keterangan: "'.e($this->keterangan).
    '" membutuhkan persetujuan Anda.';

// Kirim notifikasi kepada semua approver
Notification::send(
    $approvers,
    new UserNotification($message, '/approvalcuti')
);

session()->flash(
    'success',
    'Pengajuan cuti berhasil diajukan.'
);

return redirect()->route('pengajuan.index', 'cuti');

        } elseif ($this->tipe === 'ijin') {
            // Foto wajib hanya untuk jenis izin di luar daftar tanpa foto
            $perluFotoIzin = $this->perluFotoIzin();

            // Validasi pengajuan izin
            $this->validate([
                'jenis_izins_id' => 'required|exists:jenis_izins,id',
                'tanggal_mulai' => 'required|date',
                'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
                'keterangan' => 'nullable|string|max:255',
                'bukti_izin' => $perluFotoIzin
                    ? 'required|file|mimes:jpg,jpeg,png,pdf|max:2048'
                    : 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            ], [
                'bukti_izin.required' => 'Foto surat izin wajib dilampirkan untuk jenis izin ini.',
            ]);

            $jumlah_hari = (
                strtotime($this->tanggal_selesai) -
                strtotime($this->tanggal_mulai)
            ) / 86400 + 1;

            // Simpan file hanya jika berupa TemporaryUploadedFile
            $buktiIzin = null;

            if ($perluFotoIzin && $this->bukti_izin instanceof TemporaryUploadedFile) {
                $fileName = $this->bukti_izin->store(
                    'photos/bukti-izin',
                    'public'
                );

                $buktiIzin = basename($fileName);
            }

            IzinKaryawan::create([
                'user_id' => auth()->id(),
                'jenis_izin_id' => $this->jenis_izins_id,
                'status_izin_id' => 3,
                'tanggal_mulai' => $this->tanggal_mulai,
                'tanggal_selesai' => $this->tanggal_selesai,
                'jumlah_hari' => $jumlah_hari,
                'keterangan' => $this->keterangan,
                'bukti_izin' => $buktiIzin,
            ]);

            $user = auth()->user();

            // Ambil jenis izin
            $jenis_izin = JenisIzin::find($this->jenis_izins_id);

            $nextUser = User::where('unit_id', $user->unit_id)
                ->whereHas(
                    'roles',
                    fn ($q) => $q->where('name', 'LIKE', '%Kepala%')
                )
                ->first();

            $message = 'Pengajuan Izin '.auth()->user()->name.
                ' mulai <span class="font-bold">'.$this->tanggal_mulai.
                ' sampai '.$this->tanggal_selesai.
                '</span> '.
                ($jenis_izin
                    ? $jenis_izin->nama_izin
                    : 'Tidak Diketahui').
                ' dengan keterangan '.$this->keterangan.
                ' membutuhkan persetujuan Anda.';

            $url = '/approvalizin';

            if ($nextUser) {
                Notification::send(
                    $nextUser,
                    new UserNotification($message, $url)
                );
            }

            return redirect()
                ->route('pengajuan.index', 'ijin')
                ->with('success', 'Pengajuan Izin berhasil di ajukan!');
        } elseif ($this->tipe === 'tukar_jadwal') {
            // Validasi tukar jadwal
            $this->validate([
                'tanggal' => 'required|date|after_or_equal:today',
                'shift_id' => 'required|exists:shifts,id',
                'keterangan' => 'nullable|string|max:255',
            ]);

            // Simpan pengajuan tukar jadwal
            $tukarJadwal = TukarJadwal::create([
                'user_id' => auth()->id(),
                'shift_id' => $this->shift_id,
                'tanggal' => $this->tanggal,
                'keterangan' => $this->keterangan,
            ]);

            $user = auth()->user();

            // Ambil nama shift
            $nama_shift = Shift::where('unit_id', $user->unit_id)
                ->where('id', $this->shift_id)
                ->first();

            // Cari kepala unit
            $nextUser = User::where('unit_id', $user->unit_id)
                ->whereHas(
                    'roles',
                    fn ($q) => $q->where('name', 'LIKE', '%Kepala%')
                )
                ->first();

            $message = 'Pengajuan Tukar Jadwal atau Shift '.
                auth()->user()->name.
                ' <span class="font-bold">'.$this->tanggal.
                '</span> ke '.
                ($nama_shift
                    ? $nama_shift->nama_shift
                    : 'Tidak Diketahui').
                ' dengan keterangan '.$this->keterangan.
                ' membutuhkan persetujuan Anda.';

            $messageKepegawaian = 'Pengajuan Tukar Jadwal atau Shift '.
                auth()->user()->name.
                ' pada tanggal <span class="font-bold">'.
                $this->tanggal.'</span> '.
                ($nama_shift
                    ? $nama_shift->nama_shift
                    : 'Tidak Diketahui').
                ' dengan keterangan '.$this->keterangan.
                ' memerlukan perhatian Anda.';

            $url = '/approvaltukar';

            if ($nextUser) {
                Notification::send(
                    $nextUser,
                    new UserNotification($message, $url)
                );

                Notification::send(
                    $kepegawaianUsers,
                    new UserNotification($messageKepegawaian, $url)
                );
            }

            session()->flash(
                'message',
                'Pengajuan tukar jadwal berhasil diajukan.'
            );
        }

        // Reset input setelah pengajuan berhasil
        $this->reset([
            'jenis_cuti_id',
            'jenis_izins_id',
            'tanggal_mulai',
            'tanggal_selesai',
            'tanggal',
            'keterangan',
            'shift_id',
            'bukti_cuti',
            'bukti_izin',
        ]);
    }

    public function render()
    {
        return view('livewire.pengajuan-form');
    }
}