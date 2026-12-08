<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\JadwalAbsensi;
use App\Notifications\AttendanceStatusNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckAttendanceNotifications extends Command
{
    protected $signature = 'attendance:check-notifications {--dry-run : Memeriksa tanpa mengirim notifikasi}';

    protected $description = 'Memeriksa dan mengirim notifikasi absensi karyawan';

    public function handle()
    {
        $now = now('Asia/Jakarta');
        $tanggalHariIni = $now->toDateString();
        $tanggalKemarin = $now->copy()->subDay()->toDateString();
        $dryRun = $this->option('dry-run');

        $jadwals = JadwalAbsensi::with([
            'user',
            'shift',
            'absensi' => function ($query) {
                $query->where(function ($q) {
                    $q->where('is_lembur', false)
                        ->orWhereNull('is_lembur');
                })->orderBy('id', 'asc');
            },
        ])
            ->where(function ($query) use ($tanggalHariIni, $tanggalKemarin) {
                $query->whereDate('tanggal_jadwal', $tanggalHariIni)
                    ->orWhereDate('tanggal_jadwal', $tanggalKemarin);
            })
            ->get();

        $adminUsers = User::getKepegawaianUsers();

        foreach ($jadwals as $jadwal) {
            $user = $jadwal->user;
            $shift = $jadwal->shift;

            if (!$user || !$shift || !$shift->jam_masuk || !$shift->jam_keluar) {
                continue;
            }

            $tanggalJadwal = Carbon::parse(
                $jadwal->tanggal_jadwal,
                'Asia/Jakarta'
            )->toDateString();

            $namaShift = trim($shift->nama_shift ?? '');

            // Lewati shift libur.
            if (in_array(strtolower($namaShift), ['l', 'libur'])) {
                continue;
            }

            $jamMasuk = Carbon::parse(
                $shift->jam_masuk,
                'Asia/Jakarta'
            )->format('H:i:s');

            $jamKeluar = Carbon::parse(
                $shift->jam_keluar,
                'Asia/Jakarta'
            )->format('H:i:s');

            $isShiftMalam = $jamKeluar < $jamMasuk;

            // Jadwal kemarin hanya diperiksa untuk shift malam.
            if ($tanggalJadwal === $tanggalKemarin && !$isShiftMalam) {
                continue;
            }

            $startShift = Carbon::parse(
                $tanggalJadwal . ' ' . $jamMasuk,
                'Asia/Jakarta'
            );

            $endShift = Carbon::parse(
                $tanggalJadwal . ' ' . $jamKeluar,
                'Asia/Jakarta'
            );

            if ($isShiftMalam) {
                $endShift->addDay();
            }

            // Lewati shift yang sudah selesai.
            if ($now->gt($endShift)) {
                continue;
            }

            // Batas pemeriksaan pertama dan batas keterlambatan Timer.php.
            $batasLimaMenit = $startShift->copy()->addMinutes(5);
            $batasTerlambat = $startShift->copy()->addMinutes(30);

            // Mengikuti getAbsenUtama() di Timer.php.
            // Absensi lembur tidak ikut diperiksa.
            $absen = $jadwal->absensi->firstWhere('user_id', $user->id);

            $waktuAbsen = null;

            if ($absen && $absen->time_in !== null) {
                $waktuAbsen = Carbon::createFromTimestamp(
                    (int) $absen->time_in,
                    'Asia/Jakarta'
                );
            }

            $tanggalFormat = Carbon::parse($tanggalJadwal)->format('d-m-Y');

            $peristiwa = [];

            /*
             * TAHAP PERTAMA:
             * Lebih dari 5 menit setelah jam masuk.
             */
            if ($now->gt($batasLimaMenit)) {
                if ($waktuAbsen) {
                    // Sudah absen setelah batas 5 menit.
                    if ($waktuAbsen->gt($batasLimaMenit)) {
                        $peristiwa[] = [
                            'type' => 'attendance_after_5_minutes',
                            'message' => "Anda melakukan absensi masuk lebih dari 5 menit setelah jam masuk shift {$namaShift} pada tanggal {$tanggalFormat}.",
                            'admin_message' => "Karyawan {$user->name} melakukan absensi masuk lebih dari 5 menit setelah jam masuk shift {$namaShift} pada {$tanggalFormat}.",
                        ];
                    }
                } elseif (!$absen || !$absen->is_dinas) {
                    // Belum absen setelah batas 5 menit.
                    $peristiwa[] = [
                        'type' => 'attendance_missing_5_minutes',
                        'message' => "Anda belum melakukan absensi masuk shift {$namaShift} pada tanggal {$tanggalFormat}.",
                        'admin_message' => "Karyawan {$user->name} belum melakukan absensi masuk shift {$namaShift} pada {$tanggalFormat}.",
                    ];
                }
            }

            /*
             * TAHAP KEDUA:
             * Lebih dari 30 menit setelah jam masuk.
             */
            if ($now->gt($batasTerlambat)) {
                if ($waktuAbsen) {
                    // Sudah absen melewati toleransi 30 menit.
                    if ($waktuAbsen->gt($batasTerlambat) || $absen->late) {
                        $peristiwa[] = [
                            'type' => 'attendance_late',
                            'message' => "Anda tercatat terlambat masuk shift {$namaShift} pada tanggal {$tanggalFormat}.",
                            'admin_message' => "Karyawan {$user->name} terlambat masuk shift {$namaShift} pada {$tanggalFormat}.",
                        ];
                    }
                } elseif (!$absen || !$absen->is_dinas) {
                    // Masih belum absen setelah toleransi 30 menit.
                    $peristiwa[] = [
                        'type' => 'attendance_missing_30_minutes',
                        'message' => "Anda masih belum melakukan absensi masuk shift {$namaShift} setelah melewati toleransi 30 menit pada tanggal {$tanggalFormat}.",
                        'admin_message' => "Karyawan {$user->name} masih belum melakukan absensi masuk shift {$namaShift} setelah melewati toleransi 30 menit pada {$tanggalFormat}.",
                    ];
                }
            }

            foreach ($peristiwa as $event) {
                $type = $event['type'];

                // Cegah pengiriman berulang untuk tahap yang sama.
                $karyawanSudahDikirim = $this->sudahDikirim(
                    $user,
                    $type,
                    $jadwal->id
                );

                $adminBelumDikirim = $adminUsers->filter(function ($admin) use ($type, $jadwal) {
                    return !$this->sudahDikirim($admin, $type, $jadwal->id);
                });

                // Mode pengujian tidak mengirim email atau menyimpan notifikasi.
                if ($dryRun) {
                    $statusKaryawan = $karyawanSudahDikirim
                        ? 'SUDAH PERNAH DIKIRIM'
                        : 'AKAN DIKIRIM';

                    $this->line(
                        "[DRY-RUN] Karyawan: {$user->name} | {$type} | {$tanggalFormat} | {$statusKaryawan}"
                    );

                    foreach ($adminBelumDikirim as $admin) {
                        $this->line(
                            "[DRY-RUN] Admin: {$admin->name} | {$type} | AKAN DIKIRIM"
                        );
                    }

                    continue;
                }

                // Karyawan menerima lonceng dan email.
                if (!$karyawanSudahDikirim) {
                    $user->notify(new AttendanceStatusNotification(
                        $event['message'],
                        '/',
                        $type,
                        $jadwal->id,
                        $tanggalJadwal,
                        $namaShift,
                        $user->name,
                        true
                    ));
                }

                // Admin menerima lonceng saja.
                foreach ($adminBelumDikirim as $admin) {
                    $admin->notify(new AttendanceStatusNotification(
                        $event['admin_message'],
                        '/',
                        $type,
                        $jadwal->id,
                        $tanggalJadwal,
                        $namaShift,
                        $user->name,
                        false
                    ));
                }
            }
        }

        if ($dryRun) {
            $this->info('Mode dry-run selesai. Tidak ada notifikasi yang dikirim.');
        } else {
            $this->info('Pemeriksaan notifikasi absensi selesai.');
        }

        return self::SUCCESS;
    }

    private function sudahDikirim(User $user, string $type, int $jadwalId): bool
    {
        return $user->notifications()
            ->where('type', AttendanceStatusNotification::class)
            ->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(data, '$.type')) = ?",
                [$type]
            )
            ->whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(data, '$.jadwal_id')) = ?",
                [(string) $jadwalId]
            )
            ->exists();
    }
}
