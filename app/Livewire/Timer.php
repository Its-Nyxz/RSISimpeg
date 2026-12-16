<?php

namespace App\Livewire;

use Carbon\Carbon;
use App\Models\Absen;
use App\Models\Shift;
use App\Traits\LogsTimer;
use Livewire\Component;
use App\Models\StatusAbsen;
use App\Models\JadwalAbsensi;
use App\Models\OverrideLokasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Log;

class Timer extends Component
{
    use LogsTimer;
    public $jadwal_id;
    public $time = 0;
    public $isRunning = false;
    public $timeIn;
    public $timeOut;
    public $late = false;
    public $keterangan = null;
    public $deskripsi_in;
    public $deskripsi_out;
    public $deskripsi_dinas;
    public $deskripsi_lembur = null; // Deskripsi lembur
    public $showDinasModal = false;
    public $showStartModal = false;
    public $showStopModal = false;
    public $showOvertimeModal = false; // Modal lembur
    public $showLemburModal = false; // Modal lembur mandiri
    public $timeInLembur;
    public $timeOutLembur;
    public $timeElapsedLembur;
    public $deskripsiLembur;
    public $absensiTanpaLembur;
    public $isLemburRunning = false;
    public $routeIsDashboard;
    public $isLokasiDanIpTidakValid = false;
    public $isIpWhitelisted = false;

    public $latitude;
    public $longitude;
    public $altitude;
    public $accuracy;
    public $isClientMobile = false;

    public $akanKembali = false;
    public $hasLemburHistoryBeforeShift = false;
    public $durasiLembur;
    public $shiftStartToleranceTimestamp = null;
    public $shiftStartToleranceTime = null;
    public $lastErrorMessage = null;
    public $localBypassShiftTime = false;

    protected $rules = [
        'deskripsi_in' => 'required|min:5',
        'deskripsi_out' => 'required|min:5',
    ];

    protected $messages = [
        'deskripsi_in.required' => 'Deskripsi pekerjaan harus diisi!',
        'deskripsi_in.min' => 'Deskripsi pekerjaan minimal harus :min karakter.',
        'deskripsi_out.required' => 'Hasil pekerjaan harus diisi!',
        'deskripsi_out.min' => 'Hasil pekerjaan minimal harus :min karakter.',
    ];

    public function mount($jadwal_id)
    {
        $this->jadwal_id = $jadwal_id;

        $this->isIpWhitelisted = $this->cekIpWhitelisted();

        $this->routeIsDashboard = Request::routeIs('dashboard');

        if ($this->jadwal_id) {
            $jadwalMount = JadwalAbsensi::with('shift')->find($this->jadwal_id);
            if ($jadwalMount && $jadwalMount->shift && $jadwalMount->shift->jam_masuk) {
                $startShiftMount = Carbon::parse(
                    Carbon::parse($jadwalMount->tanggal_jadwal)->toDateString() . ' ' . $jadwalMount->shift->jam_masuk,
                    'Asia/Jakarta'
                );
                $toleranceMount = $startShiftMount->copy()->subMinutes(30);
                $this->shiftStartToleranceTimestamp = $toleranceMount->timestamp;
                $this->shiftStartToleranceTime = $toleranceMount->format('H:i');
            }
        }

        // ✅ Ambil semua data absensi berdasarkan jadwal_id
        $absensi = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->get();

        // Filter data absensi yang is_lembur false
        $absensiTanpaLembur = $absensi->filter(function ($item) {
            return !$item->is_lembur; // Hanya ambil yang is_lembur = false
        });

        // Kirimkan data absensi yang is_lembur false ke Blade
        $this->absensiTanpaLembur = $absensiTanpaLembur;

        if ($absensi->count() > 0) {
            // ✅ Ambil data non-lembur utama (bukan penjumlahan)
            $absenUtama = $absensi->where('is_lembur', false)->first() ?? $absensi->first();

            if ($absenUtama) {
                $this->timeIn = $absenUtama->time_in;
                $this->timeOut = $absenUtama->time_out;
                $this->late = $absenUtama->late;
                $this->keterangan = $absenUtama->keterangan;
                $this->deskripsi_in = $absenUtama->deskripsi_in;
                $this->deskripsi_out = $absenUtama->deskripsi_out;
            }

            // ✅ Jika ada lembur, kumpulkan untuk display
            if ($this->hasLemburHistory()) {

                // Kumpulkan data lembur untuk display
                $this->deskripsiLembur = [];
                foreach ($absensi as $item) {
                    if ($item->is_lembur) {
                        $this->deskripsiLembur[] = [
                            'deskripsi_in' => $item->deskripsi_in,
                            'deskripsi_out' => $item->deskripsi_out,
                            'deskripsi_lembur' => $item->deskripsi_lembur
                        ];
                    }
                }
            }

            // ✅ Jika timer masih berjalan
            $this->isRunning = $this->timeIn && !$this->timeOut;
            $this->isLemburRunning = $this->checkIfLemburRunning();
        }

        // Jika lembur sedang berjalan, hitung durasi lembur dari waktu_in lembur terakhir
        if ($this->isLemburRunning) {
            $this->timeInLembur = $this->getLastLemburTimeIn();
            $this->calculateLemburDuration();
        }

        if ($this->hasLemburHistory() && !$this->isLemburRunning && !$this->hasActiveRegularShift()) {
            $this->timeOut = null;
            $this->isRunning = false;
            $this->hasLemburHistoryBeforeShift = true;
            $this->durasiLembur = $this->getLemburDuration();
        }

        if (session()->pull('auto_start_dinas')) {

            // Ambil data absen yang tersimpan saat dinas luar
            $absen = $this->getAbsenUtama();

            // Buat deskripsi baru
            $deskripsiSebelumnya = $absen?->deskripsi_in ?? '';
            $deskripsiBaru = $deskripsiSebelumnya . ' | Dinas keluar kembali';

            // START TIMER OTOMATIS
            $this->startTimer(
                bypassLokasi: true,
                deskripsiOverride: $deskripsiBaru
            );

            return;
        }
    }
    private function hasActiveRegularShift(): bool
    /*
        false -> belum ada history absen regular, timer utama tetap bisa start
    */
    {
        return Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where(function ($q) {
                $q->where('is_lembur', false)
                    ->orWhereNull('is_lembur');
            })
            ->exists();
    }
    private function hasLemburHistory(): bool
    {
        return Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', true)
            ->exists();
    }

    private function checkIfLemburRunning()
    {
        // Check if the overtime timer is still running in the database or based on time
        $dataLembur = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', true)
            ->whereNull('time_out') // Check if there's no time_out, meaning it's still running
            ->first();

        return $dataLembur ? true : false; // If there's data, it's running
    }

    private function getLastLemburTimeIn()
    {
        // Ambil `time_in` dari lembur terakhir yang belum selesai
        $lastLembur = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', true)
            ->whereNull('time_out') // Lembur yang belum ada `time_out`
            ->latest()
            ->first();

        // Jika ada lembur yang sedang berjalan, parse `time_in` dan kembalikan timestamp-nya
        if ($lastLembur) {
            $timeInLembur = Carbon::parse($lastLembur->time_in); // Mengubah `time_in` menjadi objek Carbon
            return $timeInLembur->timestamp; // Mengambil timestamp dalam detik
        }

        return null; // Jika tidak ada lembur, kembalikan null
    }
    private function calculateLemburDuration()
    {
        // Pastikan $this->timeInLembur adalah objek Carbon
        if ($this->timeInLembur) {
            // Jika timeInLembur adalah timestamp (angka), maka parse menjadi objek Carbon
            $timeInLembur = Carbon::parse($this->timeInLembur);

            // Dapatkan waktu saat ini
            $currentTime = Carbon::now();

            // Hitung durasi lembur dalam detik
            $durationInSeconds = $timeInLembur->diffInSeconds($currentTime);

            // Set durasi lembur
            $this->timeElapsedLembur = $durationInSeconds;
        }
    }
    private function getLemburDuration() {
        $history = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', true)
            ->whereNotNull('time_out')
            ->first();

        $timein = Carbon::parse($history->time_in);
        $timeout = Carbon::parse($history->time_out);

        $durasi = $timein->diffInSeconds($timeout);
        return $durasi;
    }
    public function openStartModal()
    {
        $this->showStartModal = true;
    }

    private function getAbsenUtama()
    {
        return Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where(function ($q) {
                $q->where('is_lembur', false)
                    ->orWhereNull('is_lembur');
            })
            ->orderBy('id', 'asc')
            ->first();
    }

    public function startTimer($bypassLokasi = false, $deskripsiOverride = null, $payloadLokasi = null)
    {
        $this->lastErrorMessage = null;
        $this->logDebug('startTimer() called', [
            'bypass_lokasi' => $bypassLokasi,
            'has_override' => !empty($deskripsiOverride),
        ]);

        if ($payloadLokasi) {
            $this->latitude  = $payloadLokasi['lat'] ?? null;
            $this->longitude = $payloadLokasi['lng'] ?? null;
            $this->accuracy  = $payloadLokasi['acc'] ?? null;
            $this->altitude  = $payloadLokasi['alt'] ?? null;
            if (!empty($payloadLokasi['is_mobile'])) {
                $this->isClientMobile = true;
            }
        }

        if (!$bypassLokasi && !$this->validasiLokasiAtauIp()) {
            return;
        }

        // Jika ada override deskripsi_in
        if ($deskripsiOverride) {
            $this->deskripsi_in = $deskripsiOverride;
        }

        // Cegah double start dari state Livewire
        if ($this->isRunning) {
            $this->logValidationError('Attempted double start - timer already running');
            $this->lastErrorMessage = 'Timer presensi Anda sudah berjalan.';
            $this->dispatch('alert-error', message: $this->lastErrorMessage);
            return;
        }

        try {
            $this->validateOnly('deskripsi_in');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->validator->errors()->all())->first() ?? 'Deskripsi pekerjaan harus diisi minimal 5 karakter.';
            $this->lastErrorMessage = $msg;
            $this->dispatch('alert-error', message: $msg);
            return;
        }

        $currentTime = now()->setTimezone('Asia/Jakarta');

        // Ambil data jadwal
        $jadwal = JadwalAbsensi::find($this->jadwal_id);
        if (!$jadwal) {
            $this->logValidationError('Jadwal tidak ditemukan', [
                'jadwal_id' => $this->jadwal_id,
            ]);

            return $this->sendError('Jadwal tidak ditemukan.');
        }

        // Ambil data shift
        $shift = Shift::find($jadwal->shift_id);
        if (!$shift) {
            $this->logValidationError('Shift tidak ditemukan');
            return $this->sendError('Shift tidak ditemukan.');
        }


        $tanggalJadwal = Carbon::parse($jadwal->tanggal_jadwal);
        // 1. Set Start Shift sesuai tanggal jadwal
        $startShift = Carbon::parse($tanggalJadwal->toDateString() . ' ' . $shift->jam_masuk);

        // 2. Set End Shift (Logika Lintas Hari)
        $endShift = Carbon::parse($tanggalJadwal->toDateString() . ' ' . $shift->jam_keluar);

        // FIX BUG SHIFT MALAM: Jika jam keluar lebih kecil dari jam masuk, berarti shift melewati tengah malam
        if ($shift->jam_keluar < $shift->jam_masuk) {
            $endShift->addDay();
        }

        // Hitung batas mulai & toleransi
        $startToleransi = $startShift->copy()->subMinutes(30);
        $batasTerlambat = $startShift->copy()->addMinutes(30);

        // Cek apakah sudah boleh mulai (bisa di-bypass khusus env local jika dicentang)
        $isLocalBypassTime = app()->environment('local') && $this->localBypassShiftTime;
        if (!$isLocalBypassTime && $currentTime->lt($startToleransi)) {
            $this->logValidationError('Start attempt too early', [
                'current_time' => $currentTime->toDateTimeString(),
                'start_tolerance' => $startToleransi->toDateTimeString(),
            ]);
            return $this->sendError('Anda hanya bisa memulai timer 30 menit sebelum waktu shift dimulai (pukul ' . $startToleransi->format('H:i') . ').');
        }

        // Cek langsung ke database untuk mencegah double-submit / menimpa time_in saat sinyal HP putus
        $absen2 = $this->getAbsenUtama();
        if ($absen2 && !empty($absen2->time_in) && empty($absen2->time_out)) {
            $this->timeIn = $absen2->time_in;
            $this->isRunning = true;
            $this->showStartModal = false;
            $this->dispatch('timer-started', $this->timeInTimestamp ?? now()->timestamp);
            session()->flash('success', 'Presensi masuk Anda sudah tercatat sebelumnya.');

            if ($this->routeIsDashboard) {
                return redirect()->route('dashboard');
            }
            if (str_contains(request()->headers->get('referer') ?? '', 'dashboard')) {
                return redirect()->route('dashboard');
            }
            return redirect()->to('/timer');
        }

        if ($absen2 && !empty($absen2->time_in) && !empty($absen2->time_out)) {
            $this->timeIn = $absen2->time_in;
            $this->timeOut = $absen2->time_out;
            $this->isRunning = false;
            $this->showStartModal = false;
            return $this->sendError('Presensi untuk shift ini sudah selesai dicatat.');
        }

        // Semua validasi lolos → barulah set state & simpan
        $this->isRunning = true;
        $this->timeIn = $currentTime->timestamp;

        // Cek keterlambatan
        $this->late = $currentTime->gt($batasTerlambat);
        $this->keterangan = $this->late
            ? "Terlambat " . gmdate('H:i:s', $currentTime->diffInSeconds($batasTerlambat))
            : "Masuk tepat waktu";

        if ($absen2) {
            $absen2->update([
                'time_in'         => $this->timeIn,
                'deskripsi_in'    => $this->deskripsi_in,
                'late'            => $this->late,
                'keterangan'      => $this->keterangan,
                'present'         => 1,
                'status_absen_id' => $this->late ? 2 : 1
            ]);
            $this->logDatabaseOperation('UPDATE', 'Absen', ['absen_id' => $absen2->id, 'is_late' => $this->late]);
        } else {
            // Barulah create jika TERBUKTI belum ada sama sekali
            $newAbsen = Absen::create([
                'jadwal_id'      => $this->jadwal_id,
                'user_id'        => Auth::id(),
                'time_in'        => $this->timeIn,
                'deskripsi_in'   => $this->deskripsi_in,
                'late'           => $this->late,
                'keterangan'     => $this->keterangan,
                'present'        => 1,
                'status_absen_id' => $this->late ? 2 : 1
            ]);
            $this->logDatabaseOperation('CREATE', 'Absen', ['absen_id' => $newAbsen->id, 'is_late' => $this->late]);
        }

        $this->logTimerStart([
            'is_late' => $this->late,
            'keterangan' => $this->keterangan,
            'deskripsi' => $this->deskripsi_in,
        ]);

        // Dispatch event & redirect
        $this->dispatch('timer-started', now()->timestamp);
        $this->showStartModal = false;
        session()->flash('success', 'Presensi masuk berhasil dicatat! Selamat bekerja.');

        if ($this->routeIsDashboard) {
            return redirect()->route('dashboard');
        }

        if (str_contains(request()->headers->get('referer') ?? '', 'dashboard')) {
            return redirect()->route('dashboard');
        }

        return redirect()->to('/timer');
    }

    /**
     * Helper untuk kirim error & reset status
     */
    private function sendError(string $message)
    {
        $this->lastErrorMessage = $message;
        $this->dispatch('alert-error', message: $message);
        $this->isRunning = false;
        return null;
    }


    public function openWorkReportModal($payloadLokasi = null, $deskripsiOverride = null)
    {
        if ($payloadLokasi) {
            $this->latitude  = $payloadLokasi['lat'] ?? null;
            $this->longitude = $payloadLokasi['lng'] ?? null;
            $this->accuracy  = $payloadLokasi['acc'] ?? null;
            $this->altitude  = $payloadLokasi['alt'] ?? null;
            if (!empty($payloadLokasi['is_mobile'])) {
                $this->isClientMobile = true;
            }
        }

        if (!$this->validasiLokasiAtauIp()) return;

        if ($deskripsiOverride) {
            $this->deskripsi_out = $deskripsiOverride;
        }

        try {
            $this->validateOnly('deskripsi_out');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->validator->errors()->all())->first() ?? 'Hasil pekerjaan harus diisi minimal 5 karakter.';
            $this->dispatch('alert-error', message: $msg);
            return;
        }

        if ($this->isRunning) {
            $this->timeOut = now()->timestamp;
            $this->isRunning = false;
            // ✅ PERBAIKAN BUG: Set timezone Asia/Jakarta agar konsisten
            $timeIn = Carbon::createFromTimestamp($this->timeIn, 'Asia/Jakarta');
            $timeOut = Carbon::createFromTimestamp($this->timeOut, 'Asia/Jakarta');

            // ✅ Hitung selisih waktu dalam detik
            $selisih = $timeIn->diffInSeconds($timeOut);
            $jamKerja = $selisih / 3600;

            if ($this->hasLemburHistory() && !$this->isLemburRunning) {
                $absensi = Absen::where('jadwal_id', $this->jadwal_id)
                    ->where('user_id', auth()->id())
                    ->where(function ($query) {
                        $query->where('is_lembur', false)->orWhereNull('is_lembur');
                    })
                    ->first();
            } else {
                $absensi = Absen::where('jadwal_id', $this->jadwal_id)
                    ->where('user_id', auth()->id())
                    ->first();
            }

            if (!$absensi) {
                $this->dispatch('alert-error', message: 'Data absensi tidak ditemukan.');
                return;
            }

            // ✅ Ambil shift berdasarkan `jadwal_id`
            $jadwal = JadwalAbsensi::find($this->jadwal_id);
            if (!$jadwal) {
                $this->dispatch('alert-error', message: 'Jadwal tidak ditemukan.');
                return;
            }

            $shift = Shift::find($jadwal->shift_id);
            if (!$shift) {
                $this->dispatch('alert-error', message: 'Shift tidak ditemukan.');
                return;
            }

            // ✅ Hitung durasi shift dalam jam
            $shiftDuration = Carbon::parse($shift->jam_masuk, 'Asia/Jakarta')->diffInSeconds(Carbon::parse($shift->jam_keluar, 'Asia/Jakarta'));
            $shiftHours = $shiftDuration / 3600;
            // $shiftHours = 5 / 3600;

            // ✅ Tentukan apakah terjadi lembur
            // $isOvertime = $jamKerja > $shiftHours;

            // if ($isOvertime) {
            //     // ✅ Jika lembur → Tampilkan modal konfirmasi
            //     $this->showOvertimeModal = true;
            //     return;
            // }

            // ✅ Jika tidak lembur → Langsung simpan hasil kerja
            $this->completeWorkReport();
        } else {
            $this->dispatch('alert-error', message: 'Timer belum berjalan atau sudah berhenti.');
        }
    }


    public function completeWorkReport()
    {
        if (!$this->validasiLokasiAtauIp()) {
            $this->logValidationError('Location validation failed in completeWorkReport');
            return;
        }

        if (!$this->timeOut) {
            $this->dispatch('alert-error', message: 'Waktu selesai belum ditetapkan.');
            $this->logValidationError('timeOut not set in completeWorkReport');
            return;
        }

        // ✅ PERBAIKAN BUG: Set timezone Asia/Jakarta agar konsisten dengan startTimer()
        $timeIn = Carbon::createFromTimestamp($this->timeIn, 'Asia/Jakarta');
        $timeOut = Carbon::createFromTimestamp($this->timeOut, 'Asia/Jakarta');

        // ✅ PERBAIKAN BUG: Handle shift malam - jika waktu keluar lebih kecil dari masuk, berarti melewati tengah malam
        if ($timeOut->lessThan($timeIn)) {
            $timeOut->addDay();
        }

        $selisih = $timeIn->diffInSeconds($timeOut);
        $jamKerja = $selisih / 3600;

        if ($this->hasLemburHistory() && !$this->isLemburRunning) {
            $absensi = Absen::where('jadwal_id', $this->jadwal_id)
                ->where('user_id', auth()->id())
                ->where(function ($query) {
                    $query->where('is_lembur', false)->orWhereNull('is_lembur');
                })
                ->first();
        } else {
            $absensi = Absen::where('jadwal_id', $this->jadwal_id)
                ->where('user_id', auth()->id())
                ->first();
        }

        if (!$absensi) {
            $this->dispatch('alert-error', message: 'Data absensi tidak ditemukan.');
            $this->logValidationError('Data absensi tidak ditemukan dalam completeWorkReport');
            return;
        }

        // ✅ Ambil shift berdasarkan `jadwal_id`
        $jadwal = JadwalAbsensi::find($this->jadwal_id);
        if (!$jadwal) {
            $this->dispatch('alert-error', message: 'Jadwal tidak ditemukan.');
            $this->logValidationError('Jadwal tidak ditemukan dalam completeWorkReport');
            return;
        }

        $shift = Shift::find($jadwal->shift_id);
        if (!$shift) {
            $this->dispatch('alert-error', message: 'Shift tidak ditemukan.');
            $this->logValidationError('Shift tidak ditemukan dalam completeWorkReport');
            return;
        }

        // ✅ PERBAIKAN BUG: Hitung durasi shift dengan timezone konsisten
        $tanggalJadwal = Carbon::parse($jadwal->tanggal_jadwal);
        // 1. Set Start Shift sesuai tanggal jadwal
        $startShift = Carbon::parse($tanggalJadwal->toDateString() . ' ' . $shift->jam_masuk);

        // 2. Set End Shift (Logika Lintas Hari)
        $endShift = Carbon::parse($tanggalJadwal->toDateString() . ' ' . $shift->jam_keluar);

        // Jika jam keluar lebih kecil dari jam masuk, berarti shift melewati tengah malam
        if ($endShift->lessThan($startShift)) {
            $endShift->addDay();
        }

        $shiftDuration = $startShift->diffInSeconds($endShift);
        $shiftHours = $shiftDuration / 3600;

        // ✅ Ambil ID dari tabel `status_absens`
        $statusPulangAwal = StatusAbsen::where('nama', 'Pulang Awal')->value('id');
        $statusTepatWaktu = StatusAbsen::where('nama', 'Tepat Waktu')->value('id');
        $statusTerlambat = StatusAbsen::where('nama', 'Keterlambatan')->value('id');


        // ✅ Tentukan status absen berdasarkan hasil kerja
        if ($jamKerja < $shiftHours) {
            // Jika pulang lebih awal
            $statusAbsenId = $statusPulangAwal;
        } elseif ($this->late) {
            // Jika masuk terlambat
            $statusAbsenId = $statusTerlambat;
        } else {
            // Jika tepat waktu
            $statusAbsenId = $statusTepatWaktu;
        }

        // ✅ Cek apakah lembur terjadi
        // $isOvertime = $jamKerja > $shiftHours;



        // ✅ Simpan data ke database
        $absensi->update([
            'time_out' => $timeOut->timestamp,
            'deskripsi_out' => $this->deskripsi_out,
            'keterangan' => "Total waktu bekerja: " . gmdate('H:i:s', $selisih),
            // 'deskripsi_lembur' => $isOvertime ? $this->deskripsi_lembur : null,
            'status_absen_id' => $statusAbsenId // ✅ Simpan status absen ke database
        ]);

        $this->logTimerStop([
            'jam_kerja' => $jamKerja,
            'durasi_detik' => $selisih,
            'status_absen_id' => $statusAbsenId,
            'deskripsi_out' => $this->deskripsi_out,
        ]);

        // ✅ Reset modal dan nilai setelah menyimpan
        $this->dispatch('timer-stopped');
        $this->showStopModal = false;
        $this->showOvertimeModal = false;
        $this->deskripsi_out = null;
        // $this->deskripsi_lembur = null;
        session()->flash('success', 'Presensi kepulangan berhasil dicatat! Terima kasih.');

        // ✅ Redirect ke halaman utama
        if ($this->routeIsDashboard) {
            return redirect()->route('dashboard');
        }

        if (str_contains(request()->headers->get('referer') ?? '', 'dashboard')) {
            return redirect()->route('dashboard');
        }

        return redirect()->to('/timer');
    }


    public function saveOvertime()
    {
        if (!$this->timeOut) {
            $this->dispatch('alert-error', message: 'Waktu selesai belum ditetapkan.');
            return;
        }

        $selisih = Carbon::parse($this->timeIn)->diffInSeconds($this->timeOut);

        // Simpan data lembur ke database
        Absen::updateOrCreate(
            [
                'jadwal_id' => $this->jadwal_id,
                'user_id' => Auth::id(),
            ],
            [
                'time_out' => $this->timeOut,
                'deskripsi_out' => $this->deskripsi_out,
                'keterangan' => "Total waktu bekerja: " . gmdate('H:i:s', $selisih),
                'deskripsi_lembur' => $this->deskripsi_lembur,
            ]
        );
        // Tutup modal lembur
        $this->showOvertimeModal = false;

        $this->dispatch('timer-stopped');
        session()->flash('success', 'Data lembur berhasil disimpan.');
        return $this->routeIsDashboard
            ? redirect()->route('dashboard') // Jika diakses dari dashboard
            : redirect()->to('/timer'); // Jika diakses dari route lain
    }

    public function dinasKeluar()
    {
        $this->logDinasEvent('dinasKeluar() called', ['akan_kembali' => $this->akanKembali]);

        $user = auth()->user();
        $jadwal = JadwalAbsensi::find($this->jadwal_id);
        if (!$jadwal) {
            $this->logValidationError('Jadwal tidak ditemukan saat dinasKeluar', [
                'jadwal_id' => $this->jadwal_id,
            ]);

            return $this->dispatch('alert-error', 'Jadwal tidak ditemukan.');
        }

        $shift = Shift::find($jadwal->shift_id);
        if (!$shift) {
            $this->logValidationError('Shift tidak ditemukan saat dinasKeluar');
            return $this->dispatch('alert-error', 'Shift tidak ditemukan.');
        }

        // 🔥 Ambil 1 row saja TANPA create
        $absen = $this->getAbsenUtama();

        // Jika belum ada → buat row pertama kali
        if (!$absen) {
            $absen = Absen::create([
                'jadwal_id' => $this->jadwal_id,
                'user_id'   => $user->id,
                'time_in'   => null,
                'present'   => 1,
                'status_absen_id' => 1,
                'is_dinas' => true,
                'keterangan' => 'Dinas keluar (belum mulai kerja)',
            ]);
            $this->logDatabaseOperation('CREATE', 'Absen (Dinas)', ['absen_id' => $absen->id]);
        }

        // =============================================
        // ✔ CASE 3 — Tidak kembali (langsung pulang)
        // =============================================
        if (!$this->akanKembali) {

            $absen->update([
                'time_in'  => Carbon::parse($shift->jam_masuk)->timestamp,
                'time_out' => Carbon::parse($shift->jam_keluar)->timestamp,
                'deskripsi_out' => $this->deskripsi_dinas,
                'status_absen_id' => 1,
                'present' => 1,
                'is_dinas' => true,
                'keterangan' => 'Dinas Keluar Terhitung Hadir',
            ]);

            $this->logDinasEvent('Dinas Tidak Kembali', ['deskripsi' => $this->deskripsi_dinas]);

            $this->resetDinasModal();
            return $this->redirectToTimer();
        }

        // =============================================
        // ✔ CASE 1 & 2 — Akan kembali
        // =============================================

        $deskripsiBaru = 'Dinas keluar: ' . ($this->deskripsi_dinas ?? '-');

        // CASE 2 — User SUDAH mulai kerja → hanya UPDATE row
        $absen->update([
            'is_dinas' => true,
            'deskripsi_in' =>
            $absen->deskripsi_in
                ? $absen->deskripsi_in . ' | ' . $deskripsiBaru
                : $deskripsiBaru,
        ]);

        $this->logDinasEvent('Dinas Akan Kembali', ['deskripsi' => $deskripsiBaru]);

        // CASE 1 — Belum mulai kerja → auto start nanti
        if (is_null($absen->time_in)) {
            session()->put('auto_start_dinas', true);
            $this->logDinasEvent('Set auto_start_dinas flag for later start');
        }

        $this->resetDinasModal();
        return $this->redirectToTimer();
    }

    private function resetDinasModal()
    {
        $this->deskripsi_dinas = null;
        $this->showDinasModal = false;
    }

    private function redirectToTimer()
    {
        return $this->routeIsDashboard
            ? redirect()->route('dashboard')
            : redirect()->to('/timer');
    }


    public function openLemburModal()
    {
        $this->deskripsi_lembur = null;
        $this->showLemburModal = true;
    }

    public function startLemburMandiri()
    {
        $this->logOvertimeEvent('startLemburMandiri() called');

        if ($this->isLemburRunning) {
            $this->dispatch('alert-error', message: 'Lembur sudah berjalan.');
            $this->logValidationError('Overtime already running');
            return;
        }

        $now = now();
        $actualJadwalId = $this->jadwal_id;

        if (!$this->jadwal_id || $this->jadwal_id == 0) {

            $unitId = Auth::user()->unit_id;

            if (!$unitId) {
                $this->dispatch('alert-error', message: 'Unit kerja Anda belum terdaftar. Hubungi admin.');
                $this->logValidationError('Unit ID not found for user');
                return;
            }

            $shiftLembur = Shift::firstOrCreate(
                [
                    'unit_id' => $unitId,
                    'nama_shift' => 'O',
                    'jam_masuk'  => '23:59',
                    'keterangan' => 'Overtime'
                ],
                [
                    'jam_keluar' => '00:01',
                ]
            );

            $jadwalLembur = JadwalAbsensi::create([
                'user_id' => Auth::id(),
                'shift_id' => $shiftLembur->id,
                'tanggal_jadwal' => $now->format('Y-m-d'),
            ]);

            $actualJadwalId = $jadwalLembur->id;
            $this->jadwal_id = $actualJadwalId;
            $this->logDatabaseOperation('CREATE', 'JadwalAbsensi (Overtime)', ['jadwal_id' => $jadwalLembur->id]);
        }


        $this->timeInLembur = $now->timestamp;
        $this->isLemburRunning = true;

        // ✅ Simpan data lembur sebagai record baru
        $newLembur = Absen::create([
            'jadwal_id' => $actualJadwalId,
            'user_id' => Auth::id(),
            'time_in' => $this->timeInLembur,
            'deskripsi_in' => '-',
            'deskripsi_out' => '-',
            'deskripsi_lembur' => $this->deskripsi_lembur ?: '-',
            'status_absen_id' => StatusAbsen::where('nama', 'Lembur')->value('id') ?? null,
            'present' => 1,
            'is_lembur' => true // ✅ Tandai ini sebagai absen lembur
        ]);

        $this->logOvertimeEvent('Started', [
            'jadwal_id' => $actualJadwalId,
            'deskripsi_lembur' => $this->deskripsi_lembur,
            'absen_id' => $newLembur->id,
        ]);

        $this->showLemburModal = false;

        $this->dispatch('timer-lembur-started', now()->timestamp);
        $this->dispatch('alert-success', message: 'Lembur telah dimulai.');
        return $this->routeIsDashboard
            ? redirect()->route('dashboard') // Jika diakses dari dashboard
            : redirect()->to('/timer'); // Jika diakses dari route lain
    }


    public function stopLemburMandiri()
    {
        $this->logOvertimeEvent('stopLemburMandiri() called');

        if (!$this->isLemburRunning) {
            $this->dispatch('alert-error', message: 'Lembur belum dimulai.');
            $this->logValidationError('Attempted to stop lembur that was not running');
            return;
        }

        // Gunakan waktu lokal dari konfigurasi timezone
        $now = now();
        $waktuMulaiLembur = Carbon::createFromTimestamp($this->timeInLembur, 'Asia/Jakarta');
        $waktuSelesaiLembur = $now;

        // Jika selesai lebih kecil dari mulai, asumsikan lembur melewati tengah malam
        if ($waktuSelesaiLembur->lt($waktuMulaiLembur)) {
            $waktuSelesaiLembur->addDay(); // Tambahkan 1 hari
        }

        $durasiLembur = max(0, $waktuMulaiLembur->diffInSeconds($waktuSelesaiLembur, false));

        if ($durasiLembur <= 0) {
            $this->dispatch('alert-error', message: 'Durasi lembur tidak valid.');
            $this->logValidationError('Invalid overtime duration', ['durasi' => $durasiLembur]);
            return;
        }

        // ✅ Perbarui absen lembur terakhir dengan `is_lembur = true`
        $lembur = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', true)
            ->latest()
            ->first();

        if ($lembur) {
            $lembur->update([
                'time_out' => $waktuSelesaiLembur->timestamp,
                'deskripsi_out' => 'Selesai lembur: ' . $waktuSelesaiLembur->format('H:i:s'),
                'keterangan' => "Total lembur: " . gmdate('H:i:s', $durasiLembur),
                'status_absen_id' => StatusAbsen::where('nama', 'Lembur')->value('id'),
            ]);

            $this->logDatabaseOperation('UPDATE', 'Absen (Lembur)', [
                'absen_id' => $lembur->id,
                'durasi_detik' => $durasiLembur,
            ]);
        }

        // ✅ Update total jam kerja utama dengan tambahan lembur
        $absenUtama = Absen::where('jadwal_id', $this->jadwal_id)
            ->where('user_id', Auth::id())
            ->where('is_lembur', false)
            ->first();

        if ($absenUtama) {
            // Menghitung durasi kerja utama dalam detik dengan menggunakan timestamp
            $durasiKerjaSaatIni = $absenUtama->time_out - $absenUtama->time_in;

            // Menambahkan durasi lembur ke durasi kerja utama
            $totalDurasi = $durasiKerjaSaatIni + $durasiLembur;

            // Mengupdate keterangan dengan total waktu kerja + lembur
            $absenUtama->update([
                'keterangan' => "Total waktu kerja + lembur: " . gmdate('H:i:s', $totalDurasi),
            ]);

            $this->logDebug('Updated main absen with overtime duration', [
                'total_durasi_detik' => $totalDurasi,
                'durasi_kerja_utama' => $durasiKerjaSaatIni,
            ]);
        }

        $this->isLemburRunning = false;
        $this->deskripsi_lembur = null;

        $this->logOvertimeEvent('Stopped', ['durasi_detik' => $durasiLembur]);

        $this->dispatch('timer-lembur-stopped');
        $this->dispatch('alert-success', message: 'Lembur berhasil dicatat.');
        return $this->routeIsDashboard
            ? redirect()->route('dashboard') // Jika diakses dari dashboard
            : redirect()->to('/timer'); // Jika diakses dari route lain
    }

    private function isMobileDevice(): bool
    {
        if ($this->isClientMobile) {
            return true;
        }

        $agent = strtolower(request()->header('User-Agent') ?? '');

        return (bool) preg_match('/android|iphone|ipad|ipod|mobile|blackberry|windows phone|iemobile|opera mini/i', $agent)
            || request()->header('Sec-CH-UA-Mobile') === '?1';
    }

    private function ipDiWhitelist($ip, $whitelist): bool
    {
        foreach ($whitelist as $prefix) {
            if (str_starts_with($ip, $prefix)) {
                return true;
            }
        }
        return false;
    }

    private function cekIpWhitelisted(): bool
    {
        $ipUser = request()->ip();

        $ipWhitelist = [
            '192.168.100.',
            '192.168.31.',
            '10.10.',
            '125.166',
            '36.77.',
            '36.65',
            '36.64.',
            '180.245.'
        ];

        return $this->ipDiWhitelist($ipUser, $ipWhitelist);
    }
    /*
        artisan log, dev
    */
    // public function logLocation($lat, $lng, $alt, $acc)
    // {
    //     Log::info("📍 Lokasi dari Client:", [
    //         'lat' => $lat,
    //         'lng' => $lng,
    //         'alt' => $alt,
    //         'acc' => $acc,
    //     ]);
    // }

    private function validasiLokasiAtauIp(): bool
    {
        // 0) Bypass untuk testing/dev
        if (app()->environment(['local', 'testing'])) {
            $this->logLocationValidation(true, ['reason' => 'dev/testing environment']);
            return true;
        }

        // 1) wajib mobile
        if (!$this->isMobileDevice()) {
            $this->dispatch('alert-error', message: 'Gunakan Smartphone (HP) untuk absensi.');
            $this->logLocationValidation(false, ['reason' => 'not_mobile_device', 'user_agent' => request()->header('User-Agent')]);
            return false;
        }

        // 2) cek ip
        if ($this->cekIpWhitelisted() && $this->isMobileDevice()) {
            $ipUser = request()->ip();
            $this->logLocationValidation(true, ['reason' => 'ip_whitelisted', 'ip' => $ipUser]);
            return true;
        }

        // 3) GPS wajib aktif jika bukan IP kantor
        $lat = isset($this->latitude) ? floatval($this->latitude) : null;
        $lng = isset($this->longitude) ? floatval($this->longitude) : null;
        $alt = isset($this->altitude) ? floatval($this->altitude) : null;
        $acc = isset($this->accuracy) ? floatval($this->accuracy) : null;

        if ($lat === null || $lng === null) {
            $this->dispatch('alert-error', message: 'GPS wajib aktif jika tidak menggunakan WiFi kantor.');
            $this->logLocationValidation(false, ['reason' => 'gps_not_available']);
            return false;
        }

        // Cek jika akurasi GPS terlalu rendah/hancur (> 600m, indikasi sinyal hanya dari BTS seluler sangat jauh)
        if ($acc !== null && $acc >= 600) {
            $this->dispatch('alert-error', message: "Sinyal GPS kurang akurat (" . round($acc) . "m). Silakan bergeser ke area terbuka dan coba lagi.");
            $this->logLocationValidation(false, ['reason' => 'low_accuracy', 'accuracy' => $acc, 'altitude' => $alt]);
            return false;
        }

        // 4) Satu set polygon saja
        $polygons = [
            'RSI' => [
                [-7.401088394362262, 109.61575160683189],
                [-7.401168382906292, 109.6154459848791],
                [-7.401238171178222, 109.61519421794401],
                [-7.401389858950534, 109.61475265077038],
                [-7.401487950052635, 109.61451533440261],
                [-7.401953045746943, 109.61453392102521],
                [-7.402433600182846, 109.61464354458553],
                [-7.4029040192139846, 109.61472310406917],
                [-7.403693978084107, 109.61495926737803],
                [-7.403615939990566, 109.61541888970058],
                [-7.403477269088768, 109.61595963142872],
                [-7.403350942606018, 109.61640044369267],
                [-7.402907067140291, 109.61630747309287],
                [-7.402544231083567, 109.61627571102062],
                [-7.402241574828565, 109.61624946052734],
                [-7.401969440004137, 109.61618919115597],
                [-7.401701093418723, 109.61609576644963],
                [-7.4013015957497075, 109.61586095049114],
                [-7.401088394362262, 109.61575160683189]
            ],
            'akunbiz' => [
                [-7.5480292246177925, 110.81254935825416],
                [-7.5482477832903925, 110.81246947815623],
                [-7.548326971187805, 110.81266012532296],
                [-7.548210828932952, 110.81275385130493],
                [-7.548082016577297, 110.81279006361632],
                [-7.5480197220645096, 110.8127133787226],
                [-7.5480292246177925, 110.81254935825416],
            ],
        ];

        // 5) Tentukan area yang diizinkan untuk user (bisa dibuat dinamis per role/unit)
        $allowedAreas = ['RSI', 'akunbiz'];

        // 6) Coba point-in-polygon (boundary-inclusive)
        foreach ($allowedAreas as $area) {
            if ($this->isPointInPolygonInclusive($lat, $lng, $polygons[$area])) {
                $this->logLocationValidation(true, ['reason' => 'polygon_match', 'area' => $area, 'latitude' => $lat, 'longitude' => $lng]);
                return true;
            }
        }

        // 7) Fallback radius buffer
        $centers = [
            'RSI' => [-7.40233, 109.61562],
            'akunbiz' => [-7.548218, 110.812613],
        ];
        $bufferMeters = 250; // Ditingkatkan menjadi 250m agar mencakup seluruh kompleks gedung dan perimeter RSI Banjarnegara

        foreach ($allowedAreas as $area) {
            [$clat, $clng] = $centers[$area];
            $jarak = $this->hitungJarakMeter($lat, $lng, $clat, $clng);
            if ($jarak <= $bufferMeters) {
                $this->logLocationValidation(true, ['reason' => 'buffer_radius_match', 'area' => $area, 'distance_m' => $jarak]);
                return true;
            }
        }

        $this->logLocationValidation(false, ['reason' => 'outside_all_areas', 'latitude' => $lat, 'longitude' => $lng]);
        $this->dispatch('alert-error', message: 'Anda di luar area absensi yang diizinkan.');
        return false;
    }

    private function hitungJarakMeter($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    private function isPointInPolygonInclusive(float $lat, float $lng, array $polygon): bool
    {
        $inside = false;
        $n = count($polygon);
        if ($n < 3) return false;

        // toleransi ~ 1e-8 derajat ≈ 0.011 meter di lintang ekuator
        $eps = 1e-8;
        $j = $n - 1;

        for ($i = 0; $i < $n; $i++) {
            $lat_i = $polygon[$i][0];
            $lng_i = $polygon[$i][1];
            $lat_j = $polygon[$j][0];
            $lng_j = $polygon[$j][1];

            // 1) cek apakah titik berada tepat di segmen tepi (boundary)
            if ($this->pointOnSegment($lat, $lng, $lat_i, $lng_i, $lat_j, $lng_j, $eps)) {
                return true;
            }

            // 2) ray casting
            $intersect = (($lng_i > $lng) != ($lng_j > $lng)) &&
                ($lat < ($lat_j - $lat_i) * ($lng - $lng_i) / (($lng_j - $lng_i) ?: 1e-12) + $lat_i);

            if ($intersect) {
                $inside = !$inside;
            }

            $j = $i;
        }

        return $inside;
    }

    private function pointOnSegment(
        float $px,
        float $py,
        float $ax,
        float $ay,
        float $bx,
        float $by,
        float $eps
    ): bool {
        // cek kolinearitas (jarak ke garis sangat kecil)
        $cross = ($py - $ay) * ($bx - $ax) - ($px - $ax) * ($by - $ay);
        if (abs($cross) > $eps) return false;

        // cek proyeksi berada antara A dan B (dengan toleransi)
        $dot = ($px - $ax) * ($px - $bx) + ($py - $ay) * ($py - $by);
        return $dot <= $eps;
    }

    public function render()
    {
        return view('livewire.timer');
    }

    // private function validasiLokasiAtauIp(): bool
    // {
    //     // ✅ Jika override aktif, lewati semua validasi lokasi
    //     // if (session()->pull('override_lokasi_rsi')) {
    //     //     return true;
    //     // }

    //     // -7.402330130327286, 109.6156227212665

    //     // lat long akunbiz : -7.548218078368806, 110.81261315327455
    //     // lat long rsi banjar:-7.4021325122156405, 109.61549352397789

    //     // $ipUser = request()->ip();
    //     // $ipUser = '192.168.100.121';
    //     // $ipKantor = '127.0.0.1'; // IP jaringan kantor

    //     // ✅ Daftar prefix IP lokal yang diizinkan (misalnya WiFi kantor dengan IP dinamis)
    //     // $ipPrefixWhitelist = [
    //     //     '180.246.120',
    //     //     '180.246.121',
    //     //     '180.247',       // Ini sudah mencakup 180.247.0.0 – 180.247.255.255
    //     //     '180.246',       // Ini lebih luas, semua 180.246.x.x
    //     //     '192.168.100', // artinya IP seperti 192.168.100.xxx akan lolos
    //     //     '192.168.31', // artinya IP seperti 192.168.31.xxx akan lolos
    //     //     '192.168.1',    // cadangan jika router di-reset
    //     //     '10.0.0',       // jika pakai Biznet
    //     //     '192.168.8',   // Orbit
    //     //     '1.1',        // artinya IP seperti 1.1.1.1 atau 1.1.200.5
    //     //     '1.11',       // untuk 1.11.x.x
    //     // ];

    //     // $ipPrefix = implode('.', array_slice(explode('.', $ipUser), 0, 2)); // hasil: 192.168.100

    //     $lokasiKantor = [
    //         'lat' => -7.402330130327286,
    //         'lng' => 109.6156227212665
    //     ];


    //     // Jika tidak ada lokasi, tetap izinkan jika IP cocok
    //     // if (!$this->latitude || !$this->longitude) {
    //     // if ($ipUser === $ipKantor) {
    //     //     if (in_array($ipPrefix, $ipPrefixWhitelist)) {
    //     //         return true;
    //     //     } else {
    //     //         $this->dispatch('alert-error', message: 'Lokasi terlalu jauh atau Anda bukan dari jaringan RSI Banjarnegara.');
    //     //         return false;
    //     //     }
    //     // }

    //     // $jarak = $this->hitungJarakMeter(
    //     //     $this->latitude,
    //     //     $this->longitude,
    //     //     $lokasiKantor['lat'],
    //     //     $lokasiKantor['lng']
    //     // );
    //     // dd($this->latitude, $this->longitude, $jarak, in_array($ipPrefix, $ipPrefixWhitelist), $ipUser, $ipPrefix, $ipPrefixWhitelist, !in_array($ipPrefix, $ipPrefixWhitelist), ($jarak > 100 || !in_array($ipPrefix, $ipPrefixWhitelist)));

    //     // if ($jarak > 100 || $ipUser !== $ipKantor) {
    //     // if ($jarak > 100 || !in_array($ipPrefix, $ipPrefixWhitelist)) {
    //     //     $this->dispatch('alert-error', message: 'Anda tidak berada di lokasi atau jaringan RSI Banjarnegara.');
    //     //     // $this->dispatch('alert-error', message: 'Anda tidak berada di lokasi RSI Banjarnegara.');
    //     //     return false;
    //     // }
    //     $polygon = [
    //         [-7.401462324660784, 109.61574443318705],
    //         [-7.40206468637885, 109.61591235565817],
    //         [-7.401966177920016, 109.61618451323585],
    //         [-7.402782968146411, 109.6164214758092],
    //         [-7.403165037042953, 109.61580592184652],
    //         [-7.403230824029308, 109.61515910978147],
    //         [-7.4017712054383935, 109.61499327224521],
    //         [-7.40146214270284, 109.6157440761346] // titik akhir = awal
    //     ];

    //     $polygonAkunbiz = [
    //         [-7.5480292246177925, 110.81254935825416],
    //         [-7.5482477832903925, 110.81246947815623],
    //         [-7.548326971187805, 110.81266012532296],
    //         [-7.548210828932952, 110.81275385130493],
    //         [-7.548082016577297, 110.81279006361632],
    //         [-7.5480197220645096, 110.8127133787226],
    //         [-7.5480292246177925, 110.81254935825416] // titik akhir = awal
    //     ];

    //     if (!$this->latitude || !$this->longitude) {
    //         $this->dispatch('alert-error', message: 'Lokasi belum tersedia.');
    //         return false;
    //     }

    //     $polygons = [
    //         'RSI'     => $polygon,
    //         'Akunbiz' => $polygonAkunbiz,
    //     ];

    //     $valid = false;
    //     foreach ($polygons as $nama => $poly) {
    //         if ($this->isPointInPolygon($this->latitude, $this->longitude, $poly)) {
    //             $valid = true;
    //             break;
    //         }
    //     }

    //     if (!$valid) {
    //         $this->dispatch('alert-error', message: 'Anda tidak berada di area RSI Banjarnegara.');
    //         return false;
    //     }

    //     $user = auth()->user()->load(['kategorijabatan', 'kategorifungsional', 'unitKerja']);

    //     // Tambahkan deteksi perangkat
    //     if (!$this->isMobileDevice()) {
    //         $this->dispatch('alert-error', message: 'Absensi hanya diperbolehkan dari perangkat mobile.');
    //         return false;
    //     }


    //     $polygons = [
    //         'akunbiz' => [
    //             [-7.5480292246177925, 110.81254935825416],
    //             [-7.5482477832903925, 110.81246947815623],
    //             [-7.548326971187805, 110.81266012532296],
    //             [-7.548210828932952, 110.81275385130493],
    //             [-7.548082016577297, 110.81279006361632],
    //             [-7.5480197220645096, 110.8127133787226],
    //             [-7.5480292246177925, 110.81254935825416]
    //         ],
    //         'RSI' => [
    //             [-7.40147446398133, 109.61572941909724],
    //             [-7.401361568947436, 109.61569310213059],
    //             [-7.401546061618945, 109.61522337286607],
    //             [-7.4016793363760875, 109.61487589182141],
    //             [-7.401924736446043, 109.6149127028291],
    //             [-7.4021228317825845, 109.61494375232564],
    //             [-7.4024969750808935, 109.61498944455934],
    //             [-7.402898756408, 109.61503882621803],
    //             [-7.4033884379471715, 109.6151021478288],
    //             [-7.403222218932086, 109.61579820714485],
    //             [-7.402951873934946, 109.61659441532908],
    //             [-7.4025642844829065, 109.61647190059516],
    //             [-7.40197652590814, 109.6162861055586],
    //             [-7.401904236483361, 109.6161776485788],
    //             [-7.40195751854958, 109.61602450794413],
    //             [-7.4020040804231115, 109.61588905119027],
    //             [-7.401727017772863, 109.61580754493434],
    //             [-7.40147446398133, 109.61572941909724]
    //         ],
    //         'Poliklinik' => [
    //             [-7.401821225185401, 109.61501131827964],
    //             [-7.402030471704805, 109.61503914309628],
    //             [-7.401977585231165, 109.61537304089137],
    //             [-7.401747643968704, 109.61530347885127],
    //             [-7.401821225185401, 109.61501131827964]
    //         ],
    //         'Assalam' => [
    //             [-7.402324796309088, 109.61547042774959],
    //             [-7.402485754994245, 109.61550289003463],
    //             [-7.402446665033025, 109.61564433285128],
    //             [-7.402306401026351, 109.61560723309623],
    //             [-7.402324796309088, 109.61547042774959]
    //         ],
    //         'Al Zaitun' => [
    //             [-7.402653611845423, 109.615097111463],
    //             [-7.4028467621173775, 109.61511334260632],
    //             [-7.4028145704119765, 109.61525246668793],
    //             [-7.402623719534873, 109.61521304819797],
    //             [-7.402653611845423, 109.615097111463]
    //         ],
    //         'Al Amin' => [
    //             [-7.402980127731013, 109.6153057975863],
    //             [-7.403101996273804, 109.61532898493294],
    //             [-7.403028415270782, 109.61549129636131],
    //             [-7.402936439000513, 109.61543564672803],
    //             [-7.402980127731013, 109.6153057975863]
    //         ],
    //         'As Syfa, Azizah, Linen' => [
    //             [-7.402839326858882, 109.61556053161621],
    //             [-7.403123521365904, 109.61556600634766],
    //             [-7.403093600911642, 109.61582751230921],
    //             [-7.402839326858882, 109.61583174405266],
    //             [-7.402839326858882, 109.61556053161621]
    //         ],
    //         'IGD' => [
    //             [-7.401659183958827, 109.61552313374159],
    //             [-7.401886996374344, 109.61559330748901],
    //             [-7.40184011537265, 109.6157580311268],
    //             [-7.4016174305459685, 109.61566421990761],
    //             [-7.401659183958827, 109.61552313374159]
    //         ],
    //         'PJBR,Al Munawarah' => [
    //             [-7.4020741205731895, 109.61585653258936],
    //             [-7.4022450055152405, 109.61590157103598],
    //             [-7.402153737430012, 109.61623838028669],
    //             [-7.401977026826486, 109.61617963448765],
    //             [-7.4020741205731895, 109.61585653258936]
    //         ],
    //         'Sanitasi, Sarpras, Logistik' => [
    //             [-7.402476088495291, 109.61588003072177],
    //             [-7.4026314383043825, 109.61579582840909],
    //             [-7.402878056011886, 109.61591136181488],
    //             [-7.402722706290845, 109.61639503556557],
    //             [-7.402396471697884, 109.61628929312644],
    //             [-7.402476088495291, 109.61588003072177]
    //         ],
    //         'Firdaus' => [
    //             [-7.402982917042792, 109.61513004268068],
    //             [-7.4031868134210015, 109.61514962461365],
    //             [-7.403188755291026, 109.61525340885936],
    //             [-7.403122731712273, 109.61533956936557],
    //             [-7.402942137756085, 109.61527103260005],
    //             [-7.402982917042792, 109.61513004268068]
    //         ],
    //     ];

    //     // Cek apakah user adalah Dokter Spesialis part-time

    //     $isDokterSpesialisParttime =
    //         (
    //             optional($user->kategorijabatan)->nama === 'Dokter Spesialis' ||
    //             optional($user->kategorifungsional)->nama === 'Dokter Spesialis'
    //         )
    //         && $user->jenis->nama === 'Part Time';

    //     $unitToAreaMap = [
    //         'IGD' => 'IGD',
    //         'PJBR' => 'PJBR,Al Munawarah',
    //         'INST SANITASI' => 'Sanitasi, Sarpras, Logistik',
    //         'INST PEML SARPRAS' => 'Sanitasi, Sarpras, Logistik',
    //         'ASET & LOGISTIK' => 'Sanitasi, Sarpras, Logistik',
    //         'AZIZIAH' => 'As Syfa, Azizah, Linen',
    //         'PENGELOLAAN LINEN' => 'As Syfa, Azizah, Linen',
    //         'FIRDAUS' => 'Firdaus',
    //         'ASSALAM' => 'Assalam',
    //         'ALZAITUN' => 'Al Zaitun',
    //         'AL AMIN' => 'Al Amin',
    //         'ASSYFA' => 'As Syfa, Azizah, Linen'
    //     ];


    //     // Tentukan area mana yang boleh digunakan user
    //     // 2. Tentukan area mana yang boleh digunakan user
    //     // if ($isDokterSpesialisParttime) {
    //     //     $allowedAreas = array_filter(array_keys($polygons), fn($area) => $area !== 'RSI');
    //     // } elseif (
    //     //     isset($user->unitKerja->nama)
    //     //     && isset($unitToAreaMap[$user->unitKerja->nama])
    //     //     && isset($polygons[$unitToAreaMap[$user->unitKerja->nama]])
    //     // ) {
    //     //     $allowedAreas = [$unitToAreaMap[$user->unitKerja->nama]];
    //     // } else {
    //     //     // fallback agar tetap bisa validasi minimal area RSI
    //     //     $allowedAreas = ['RSI'];
    //     // }
    //     $allowedAreas = ['RSI', 'akunbiz'];

    //     // Cek apakah user berada dalam area yang diizinkan
    //     foreach ($allowedAreas as $areaName) {
    //         $result = $this->isPointInPolygon($this->latitude, $this->longitude, $polygons[$areaName]);
    //         logger("Cek area: $areaName", ['valid' => $result]);
    //         if ($result) return true;
    //     }

    public function getTimeInTimestampProperty(): ?int
    {
        if (empty($this->timeIn)) return null;
        if (is_numeric($this->timeIn)) return (int) $this->timeIn;
        try {
            return Carbon::parse($this->timeIn)->timestamp;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getTimeOutTimestampProperty(): ?int
    {
        if (empty($this->timeOut)) return null;
        if (is_numeric($this->timeOut)) return (int) $this->timeOut;
        try {
            return Carbon::parse($this->timeOut)->timestamp;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getTimeInLemburTimestampProperty(): ?int
    {
        if (empty($this->timeInLembur)) return null;
        if (is_numeric($this->timeInLembur)) return (int) $this->timeInLembur;
        try {
            return Carbon::parse($this->timeInLembur)->timestamp;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function getTimeOutLemburTimestampProperty(): ?int
    {
        if (empty($this->timeOutLembur)) return null;
        if (is_numeric($this->timeOutLembur)) return (int) $this->timeOutLembur;
        try {
            return Carbon::parse($this->timeOutLembur)->timestamp;
        } catch (\Exception $e) {
            return null;
        }
    }

    //     $this->dispatch('alert-error', message: 'Anda tidak berada di area absensi yang diizinkan.');
    //     return false;
    // }
}
