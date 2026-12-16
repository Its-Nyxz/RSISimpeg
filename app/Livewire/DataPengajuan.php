<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\TukarJadwal;
use App\Models\CutiKaryawan;
use App\Models\IzinKaryawan;
use App\Models\SisaCutiTahunan;
use App\Models\MasterJatahCuti;
use App\Models\Shift;
use App\Models\JadwalAbsensi;
use App\Models\Absen;
use App\Models\StatusCuti;
use App\Models\RiwayatApproval;
use App\Models\User;
use App\Notifications\UserNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DataPengajuan extends Component
{
    use WithPagination;

    public $tipe; // Menerima tipe dari blade
    public $judul;

    // Lifecycle hook untuk menerima parameter dari blade
    public function mount($tipe)
    {
        $this->tipe = $tipe;
    }

    public function delete($id, $tipe)
    {
        if ($tipe === 'cuti') {
            DB::transaction(function () use ($id) {
                $cuti = CutiKaryawan::with(['jenisCuti', 'statusCuti'])
                    ->where('user_id', Auth::id())
                    ->findOrFail($id);

                // Jangan memproses pembatalan dua kali.
                if (in_array($cuti->statusCuti->nama_status ?? '', ['Dibatalkan', 'Ditolak'])) {
                    abort(403, 'Pengajuan ini tidak dapat dibatalkan lagi.');
                }

                // Saldo hanya dikembalikan jika cuti sudah disetujui final.
                if (
                    $cuti->status_cuti_id == 1 &&
                    strtolower($cuti->jenisCuti->nama_cuti ?? '') === 'cuti tahunan'
                ) {
                    // Mengikuti tahun pelaksanaan cuti
                    $tahun = Carbon::parse($cuti->tanggal_mulai)->year;

                    if ($cuti->kategori_cuti === 'tambahan') {
                        $sisaCuti = SisaCutiTahunan::where('user_id', $cuti->user_id)
                            ->where('tahun', $tahun)
                            ->lockForUpdate()
                            ->first();

                        if ($sisaCuti) {
                            $sisaCuti->increment('cuti_tambahan', $cuti->jumlah_hari);
                        }
                    } else {
                        // Cuti Tahunan: Cek apakah ada kuota yang dikasbon dari tahun depan
                        $tahunDepan = $tahun + 1;
                        $sisaDepan = SisaCutiTahunan::where('user_id', $cuti->user_id)
                            ->where('tahun', $tahunDepan)
                            ->lockForUpdate()
                            ->first();

                        $jatahDepan = MasterJatahCuti::where('tahun', $tahunDepan)->value('jumlah_cuti') ?? 12;
                        $jumlahBalik = $cuti->jumlah_hari;

                        // Jika saldo tahun depan berkurang karena kasbon, pulihkan tahun depan terlebih dahulu
                        if ($sisaDepan && $sisaDepan->sisa_cuti < $jatahDepan) {
                            $defisit = $jatahDepan - $sisaDepan->sisa_cuti;
                            $kembaliDepan = min($jumlahBalik, $defisit);
                            $sisaDepan->increment('sisa_cuti', $kembaliDepan);
                            $jumlahBalik -= $kembaliDepan;
                        }

                        // Sisanya dikembalikan ke saldo tahun cuti tersebut
                        if ($jumlahBalik > 0) {
                            $sisaCuti = SisaCutiTahunan::where('user_id', $cuti->user_id)
                                ->where('tahun', $tahun)
                                ->lockForUpdate()
                                ->first();

                            if ($sisaCuti) {
                                $sisaCuti->increment('sisa_cuti', $jumlahBalik);
                            }
                        }
                    }
                }

                // Jika cuti yang pernah disetujui (status_cuti_id == 1) dibatalkan/dihapus:
                if ($cuti->status_cuti_id == 1) {
                    $shiftCutiIds = Shift::where('nama_shift', 'C')->pluck('id');

                    // Ambil jadwal absensi di rentang tanggal cuti yang shift-nya C
                    $jadwalCutis = JadwalAbsensi::where('user_id', $cuti->user_id)
                        ->whereBetween('tanggal_jadwal', [$cuti->tanggal_mulai, $cuti->tanggal_selesai])
                        ->whereIn('shift_id', $shiftCutiIds)
                        ->get();

                    $userUnitId = $cuti->user->unit_id ?? Auth::user()->unit_id;
                    $shiftLibur = Shift::firstOrCreate(
                        [
                            'unit_id' => $userUnitId,
                            'nama_shift' => 'L',
                            'jam_masuk' => null,
                            'jam_keluar' => null,
                        ],
                        ['keterangan' => 'Libur']
                    );

                    foreach ($jadwalCutis as $j) {
                        // Hapus presensi otomatis yang dibuat saat cuti disetujui
                        Absen::where('jadwal_id', $j->id)
                            ->where('user_id', $cuti->user_id)
                            ->delete();

                        // Kembalikan shift ke Libur (L) agar status C langsung hilang
                        $j->update(['shift_id' => $shiftLibur->id]);
                    }
                }

                // Simpan status sebelum dibatalkan.
$statusSebelumnya = $cuti->status_cuti_id;

// Ubah status menjadi Dibatalkan, bukan menghapus data.
$statusBatal = StatusCuti::firstOrCreate([
    'nama_status' => 'Dibatalkan',
]);

$cuti->update([
    'status_cuti_id' => $statusBatal->id,
]);

// Catat pembatalan oleh karyawan.
RiwayatApproval::create([
    'cuti_id' => $cuti->id,
    'approver_id' => null,
    'status_approval' => 'dibatalkan',
    'catatan' => 'Dibatalkan oleh karyawan pemohon.',
    'approve_at' => now(),
]);

// Siapkan penerima notifikasi.
$penerima = collect();

// Beri tahu atasan yang ditugaskan.
if ($cuti->approver_user_id) {
    $atasan = User::find($cuti->approver_user_id);

    if ($atasan) {
        $penerima->push($atasan);
    }
}

// Semua pembatalan juga diberitahukan kepada Kepegawaian.
$penerima = $penerima->merge(
    User::getKepegawaianUsers()
);

// Hindari notifikasi ganda.
$penerima = $penerima->unique('id')->values();

if ($penerima->isNotEmpty()) {
    Notification::send(
        $penerima,
        new UserNotification(
            'Karyawan ' . Auth::user()->name . ' telah membatalkan pengajuan cuti.',
            '/approvalcuti'
        )
    );
}
            });

           return redirect()->route('pengajuan.index', 'cuti')
    ->with('success', 'Pengajuan cuti berhasil dibatalkan.');
        }

        if ($tipe === 'ijin') {
            IzinKaryawan::findOrFail($id)->delete();

            return redirect()->route('pengajuan.index', 'ijin')
                ->with('success', 'Pengajuan Izin berhasil dihapus.');
        }

        if ($tipe === 'tukar_jadwal') {
            TukarJadwal::findOrFail($id)->delete();

            return redirect()->route('pengajuan.index', 'tukar_jadwal')
                ->with('success', 'Pengajuan Tukar Jadwal berhasil dihapus.');
        }

        // Tipe tidak valid
        abort(404);
    }

public function hapusRiwayat($id)
{
    $cuti = CutiKaryawan::where('user_id', Auth::id())
        ->whereNull('hidden_at')
        ->findOrFail($id);

    // Hanya pengajuan yang sudah dibatalkan yang boleh disembunyikan.
    if (($cuti->statusCuti->nama_status ?? '') !== 'Dibatalkan') {
        abort(403, 'Riwayat ini tidak dapat dihapus.');
    }

    $cuti->update([
        'hidden_at' => now(),
    ]);

    $this->resetPage();

    return redirect()->route('pengajuan.index', 'cuti')
        ->with('success', 'Riwayat cuti berhasil dihapus.');
}

    public function render()
    {
        $userId = Auth::id();

        switch ($this->tipe) {
            case 'cuti':
                $this->judul = "List Pengajuan Cuti";
              $dataPengajuan = CutiKaryawan::with('jenisCuti', 'statusCuti')
                ->where('user_id', $userId)
                ->whereNull('hidden_at')
                ->orderBy('created_at', 'desc')
                ->paginate(10);
                break;

            case 'ijin':
                $this->judul = "List Pengajuan Izin";
                $dataPengajuan = IzinKaryawan::with('jenisIzin')->where('user_id', $userId)
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
                break;

            case 'tukar_jadwal':
                $this->judul = "List Pengajuan Tukar Jadwal";
                $dataPengajuan = TukarJadwal::where('user_id', $userId)
                    ->orderBy('created_at', 'desc')
                    ->paginate(10);
                break;

            default:
                abort(404); // Tipe tidak valid, kembalikan 404
        }

        return view('livewire.data-pengajuan', compact('dataPengajuan'));
    }
}
