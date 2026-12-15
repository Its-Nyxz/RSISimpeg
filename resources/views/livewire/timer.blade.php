<div>
    @php
        $isLocalEnv = app()->environment('local');
        $timeInTs = $this->timeInTimestamp;
        $timeOutTs = $this->timeOutTimestamp;
        $timeInLemburTs = $this->timeInLemburTimestamp;
        $timeOutLemburTs = $this->timeOutLemburTimestamp;

        $initialMainDisplay = '00:00:00';
        if ($isRunning && $timeInTs) {
            $elapsed = max(0, now()->timestamp - $timeInTs);
            $days = floor($elapsed / 86400);
            $timeStr = gmdate('H:i:s', $elapsed % 86400);
            $initialMainDisplay = $days > 0 ? "{$days}d {$timeStr}" : $timeStr;
        } elseif (!$isRunning && $timeOutTs && $timeInTs) {
            $elapsed = max(0, $timeOutTs - $timeInTs);
            if ($timeInLemburTs && $timeOutLemburTs) {
                $elapsed += max(0, $timeOutLemburTs - $timeInLemburTs);
            }
            $days = floor($elapsed / 86400);
            $timeStr = gmdate('H:i:s', $elapsed % 86400);
            $initialMainDisplay = $days > 0 ? "{$days}d {$timeStr}" : $timeStr;
        }

        $initialLemburDisplay = '00:00:00';
        if ($isLemburRunning && $timeInLemburTs) {
            $elapsedL = max(0, now()->timestamp - $timeInLemburTs);
            $daysL = floor($elapsedL / 86400);
            $timeStrL = gmdate('H:i:s', $elapsedL % 86400);
            $initialLemburDisplay = $daysL > 0 ? "{$daysL}d {$timeStrL}" : $timeStrL;
        }
    @endphp

    <div class="p-4 sm:p-5 text-left">
        {{-- Tanggal --}}
        <p class="text-center text-sm font-medium text-gray-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>

        <div id="mainTimerContainer" wire:ignore.self style="display: {{ $isLemburRunning ? 'none' : 'block' }};">
            {{-- Timer Utama --}}
            <h1 id="timerDisplay"
                wire:ignore.self
                class="font-bold text-center tracking-wider tabular-nums text-gray-800
                    text-5xl sm:text-6xl lg:text-7xl
                    py-2 sm:py-3 {{ !$isRunning && $timeOutTs ? 'text-gray-600 opacity-50' : '' }}">
                {{-- Display timer utama --}}
                {{ $initialMainDisplay }}
            </h1>
            @if($hasLemburHistoryBeforeShift)
                <div class="text-center text-gray-500 text-md font-semibold -mt-2 sm:-mt-4 mb-2">
                    <span>
                        riwayat lembur sebelum shift ditemukan
                    </span><br>
                    <span>
                        Durasi Lembur: {{ $durasiLembur ? gmdate('H:i:s', $durasiLembur) : '00:00:00' }}
                    </span>
                </div>
            @endif
        </div>

        <div id="lemburContainer" wire:ignore.self style="display: {{ $isLemburRunning ? 'block' : 'none' }};">
            {{-- Timer Lembur --}}
            <h1 id="lemburDisplay"
                wire:ignore.self
                class="font-bold text-center 
                    text-3xl sm:text-5xl lg:text-6xl {{-- Ukuran lembur lebih kecil di mobile --}}
                    text-yellow-500 
                    bg-gray-100 
                    py-2 sm:py-4 
                    rounded-md 
                    shadow-md">
                {{ $initialLemburDisplay }}
            </h1>
        </div>

        {{-- Banner Peringatan Koneksi Offline --}}
        <div id="offlineWarningBanner" wire:ignore
            class="hidden max-w-lg mx-auto mt-2 p-2.5 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs flex items-center gap-2">
            <i class="fa-solid fa-wifi text-red-600 flex-shrink-0"></i>
            <span><strong>Koneksi Terputus:</strong> Periksa sinyal atau WiFi Anda sebelum menekan tombol absen.</span>
        </div>

        {{-- Panel Status Kesiapan Absen (Compact & Rapi) --}}
        @if (!$timeOut)
            <div class="max-w-xl mx-auto mt-2 px-3 py-2.5 rounded-xl bg-gray-50/90 border border-gray-200/80 text-xs space-y-2">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    {{-- Status Jaringan / GPS --}}
                    @if ($isLocalEnv)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-medium text-indigo-700 bg-indigo-50 border border-indigo-200">
                            <i class="fa-solid fa-laptop-code"></i>
                            Mode Local (Bypass Lokasi &amp; HP)
                        </span>
                    @elseif ($isIpWhitelisted)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-medium text-green-700 bg-green-50 border border-green-200">
                            <i class="fa-solid fa-wifi"></i>
                            WiFi Kantor (Siap Absen)
                        </span>
                    @else
                        <div id="gpsReadinessBox" wire:ignore
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-medium text-gray-700 bg-white border border-gray-200">
                            <i id="gpsReadinessIcon" class="fa-solid fa-location-crosshairs text-blue-600 flex-shrink-0"></i>
                            <span id="gpsReadinessText">Memeriksa GPS...</span>
                        </div>
                        <button type="button" onclick="window.cekKesiapanGps && window.cekKesiapanGps(true)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-medium text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition">
                            <i class="fa-solid fa-rotate"></i> Cek GPS
                        </button>
                    @endif

                    {{-- Status Waktu Mulai Shift --}}
                    @if (!$isRunning && !$isLemburRunning && $shiftStartToleranceTimestamp)
                        @if (now()->timestamp < $shiftStartToleranceTimestamp)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-medium text-amber-800 bg-amber-50 border border-amber-200">
                                <i class="fa-solid fa-clock"></i>
                                Mulai pukul {{ $shiftStartToleranceTime }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-medium text-green-700 bg-green-50 border border-green-200">
                                <i class="fa-solid fa-clock"></i>
                                Jam Shift Dibuka ({{ $shiftStartToleranceTime }})
                            </span>
                        @endif
                    @endif
                </div>

                @if ($isLocalEnv && !$isRunning && !$isLemburRunning)
                    <div class="flex justify-center pt-1 border-t border-gray-200/70">
                        <label class="inline-flex items-center gap-2 text-indigo-800 cursor-pointer select-none hover:text-indigo-950">
                            <input type="checkbox" wire:model.live="localBypassShiftTime" class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span>Bypass batas waktu mulai shift (H-30 menit)</span>
                        </label>
                    </div>
                @endif
            </div>
        @endif

        {{-- Banner Error Persisten (tetap terlihat setelah popup ditutup) --}}
        <div id="persistentErrorBanner" wire:ignore
            class="{{ $lastErrorMessage ? '' : 'hidden' }} max-w-xl mx-auto mt-2.5 p-2.5 rounded-lg bg-red-50 border border-red-200 text-red-800 text-xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-red-600 flex-shrink-0"></i>
                <span><strong>Kendala:</strong> <span id="persistentErrorText">{{ $lastErrorMessage }}</span></span>
            </div>
            <button type="button" onclick="window.hidePersistentError && window.hidePersistentError()"
                class="text-red-500 hover:text-red-700 font-bold px-1.5 text-sm leading-none" title="Tutup">
                &times;
            </button>
        </div>

        <div class="py-5 text-center">
            <div class="flex flex-col sm:flex-row flex-wrap items-center justify-center gap-2.5">
                {{-- Tombol Mulai --}}
                <button id="startButton" wire:click="$set('showStartModal', true)"
                    wire:loading.attr="disabled" wire:target="$set('showStartModal', true)"
                    class="w-48 sm:w-auto sm:min-w-[130px] px-5 py-2.5 text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center justify-center gap-1.5
                {{ $timeOut ? 'bg-gray-400 cursor-not-allowed' : 'bg-success-600 hover:bg-success-700 text-white' }}"
                    style="display: {{ $isRunning || $isLemburRunning || $timeOut ? 'none' : 'inline-flex' }}" {{ $timeOut ? 'disabled' : '' }}>
                    <span wire:loading.remove wire:target="$set('showStartModal', true)"><i class="fa-solid fa-play text-xs mr-1"></i> Mulai</span>
                    <span wire:loading wire:target="$set('showStartModal', true)"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat...</span>
                </button>

                {{-- Tombol Selesai --}}
                <button id="stopButton" wire:click="$set('showStopModal', true)"
                    wire:loading.attr="disabled" wire:target="$set('showStopModal', true)"
                    class="w-48 sm:w-auto sm:min-w-[130px] px-5 py-2.5 text-sm font-semibold rounded-lg shadow-sm transition inline-flex items-center justify-center gap-1.5
                {{ !$isRunning || $timeOut ? 'bg-gray-500 cursor-not-allowed text-white opacity-75' : 'bg-red-600 hover:bg-red-700 text-white' }}"
                    style="display: {{ $isRunning && !$isLemburRunning || $timeOut ? 'inline-flex' : 'none' }}"
                    {{ !$isRunning || $timeOut ? 'disabled' : '' }}>
                    <span wire:loading.remove wire:target="$set('showStopModal', true)"><i class="fa-solid fa-stop text-xs mr-1"></i> Selesai</span>
                    <span wire:loading wire:target="$set('showStopModal', true)"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat...</span>
                </button>
                {{-- Tombol Dinas Luar --}}
                <button id="dinasKeluarButton" wire:click="$set('showDinasModal', true)"
                    wire:loading.attr="disabled" wire:target="$set('showDinasModal', true)"
                    class="w-48 sm:w-auto sm:min-w-[130px] px-5 py-2.5 text-sm font-semibold rounded-lg shadow-sm bg-blue-600 hover:bg-blue-700 text-white transition inline-flex items-center justify-center gap-1.5"
                    style="display : {{ !$isLemburRunning && !$isRunning ? 'inline-flex' : 'none' }}">
                    <span wire:loading.remove wire:target="$set('showDinasModal', true)"><i class="fa-solid fa-briefcase text-xs mr-1"></i> Dinas Luar</span>
                    <span wire:loading wire:target="$set('showDinasModal', true)"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat...</span>
                </button>

                {{-- Tombol Mulai Lembur --}}
                <button wire:click="openLemburModal"
                    wire:loading.attr="disabled" wire:target="openLemburModal"
                    class="w-48 sm:w-auto sm:min-w-[130px] px-5 py-2.5 text-sm font-semibold rounded-lg shadow-sm bg-yellow-500 hover:bg-yellow-600 text-white transition inline-flex items-center justify-center gap-1.5"
                    style="display: {{ !$isLemburRunning && !$isRunning ? 'inline-flex' : 'none' }}">
                    <span wire:loading.remove wire:target="openLemburModal"><i class="fa-solid fa-clock text-xs mr-1"></i> Mulai Lembur</span>
                    <span wire:loading wire:target="openLemburModal"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Memuat...</span>
                </button>

                {{-- Tombol Selesai Lembur --}}
                <button wire:click="stopLemburMandiri"
                    wire:loading.attr="disabled" wire:target="stopLemburMandiri"
                    class="w-48 sm:w-auto sm:min-w-[140px] px-5 py-2.5 text-sm font-semibold rounded-lg shadow-sm bg-red-500 hover:bg-red-600 text-white transition inline-flex items-center justify-center gap-1.5"
                    style="display: {{ $isLemburRunning ? 'inline-flex' : 'none' }}">
                    <span wire:loading.remove wire:target="stopLemburMandiri"><i class="fa-solid fa-stop text-xs mr-1"></i> Selesai Lembur</span>
                    <span wire:loading wire:target="stopLemburMandiri"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Memproses...</span>
                </button>
            </div>
        </div>

        {{-- Modal untuk Mulai Timer --}}
        @if ($showStartModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 px-4">
                <div class="bg-white p-6 rounded-md w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Mulai Timer</h2>
                    <textarea id="deskripsi_in" wire:model="deskripsi_in" class="w-full p-2 border rounded-md"
                        placeholder="Masukkan deskripsi pekerjaan..." required></textarea>
                    @error('deskripsi_in')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('showStartModal', false)"
                            class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">Batal</button>
                        <button onclick="kirimLokasiKeLivewire('start')"
                            class="px-4 py-2 bg-success-600 text-white rounded-md hover:bg-success-700">
                            Mulai
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal untuk Selesai Timer --}}
        @if ($showStopModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 px-4">
                <div class="bg-white p-6 rounded-md w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Selesai Timer</h2>
                    <textarea id="deskripsi_out" wire:model="deskripsi_out" class="w-full p-2 border rounded-md"
                        placeholder="Masukkan hasil pekerjaan..." required></textarea>
                    @error('deskripsi_out')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('showStopModal', false)"
                            class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">Batal</button>
                        <button onclick="kirimLokasiKeLivewire('stop')"
                            class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                            Selesai
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal untuk Dinas Keluar --}}
        @if ($showDinasModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 px-4">
                <div class="bg-white p-6 rounded-md w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Dinas Keluar</h2>
                    <textarea wire:model="deskripsi_dinas" class="w-full p-2 border rounded-md"
                        placeholder="Masukkan keterangan dinas keluar..."></textarea>

                    <div class="mt-4">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" wire:model.live="akanKembali" class="form-checkbox text-blue-600">
                            <span class="text-sm text-gray-700">Saya akan kembali bekerja setelah dinas</span>
                        </label>
                    </div>

                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('showDinasModal', false)"
                            class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">Batal</button>
                        <button wire:click="dinasKeluar"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Simpan</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Modal untuk Lembur --}}
        @if ($showOvertimeModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 px-4">
                <div class="bg-white p-6 rounded-md w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Lembur</h2>
                    <textarea wire:model.live="deskripsi_lembur" class="w-full p-2 border rounded-md"
                        placeholder="Masukkan keterangan lembur..."></textarea>
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('showOvertimeModal', false)"
                            class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">
                            Batal
                        </button>
                        <button wire:click="saveOvertime"
                            wire:loading.attr="disabled" wire:target="saveOvertime"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            <span wire:loading.remove wire:target="saveOvertime">Simpan Lembur</span>
                            <span wire:loading wire:target="saveOvertime"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
        @if ($showLemburModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 px-4">
                <div class="bg-white p-6 rounded-md w-full max-w-md">
                    <h2 class="text-xl font-bold mb-4">Mulai Lembur</h2>
                    <textarea wire:model.defer="deskripsi_lembur" class="w-full p-2 border rounded-md"
                        placeholder="Masukkan deskripsi lembur..."></textarea>
                    <div class="mt-4 flex justify-end gap-2">
                        <button wire:click="$set('showLemburModal', false)"
                            class="px-4 py-2 bg-gray-400 text-white rounded-md hover:bg-gray-500">
                            Batal
                        </button>
                        <button wire:click="startLemburMandiri"
                            wire:loading.attr="disabled" wire:target="startLemburMandiri"
                            class="px-4 py-2 bg-yellow-500 text-white rounded-md hover:bg-yellow-700">
                            <span wire:loading.remove wire:target="startLemburMandiri">Simpan</span>
                            <span wire:loading wire:target="startLemburMandiri"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
        @push('scripts')
            <script>
                window.showPersistentError = function(message) {
                    const banner = document.getElementById('persistentErrorBanner');
                    const textEl = document.getElementById('persistentErrorText');
                    if (banner && textEl && message) {
                        textEl.textContent = message;
                        banner.classList.remove('hidden');
                    }
                };

                window.hidePersistentError = function() {
                    const banner = document.getElementById('persistentErrorBanner');
                    if (banner) banner.classList.add('hidden');
                };

                window.addEventListener('alert-error', event => {
                    const message = event.detail?.[0]?.message 
                        || event.detail?.message 
                        || (typeof event.detail === 'string' ? event.detail : null) 
                        || (Array.isArray(event.detail) && typeof event.detail[0] === 'string' ? event.detail[0] : null) 
                        || 'Terjadi kesalahan pada presensi.';

                    window.showPersistentError(message);

                    Swal.fire({
                        icon: 'error',
                        title: 'Presensi Gagal',
                        text: message,
                        showConfirmButton: true,
                        confirmButtonText: 'Tutup',
                        confirmButtonColor: '#d33'
                    });
                });

                window.addEventListener('alert-success', event => {
                    window.hidePersistentError();
                    const message = event.detail[0]?.message || event.detail?.message || event.detail || 'Berhasil';

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil...',
                        text: message,
                        showConfirmButton: false,
                        timer: 1500
                    });
                });
            </script>
        @endpush
    </div>
    @push('scripts')
        {{-- JavaScript Timer --}}
        <script>
            let timer = null;
            let timeElapsed = 0;
            let isRunning = false;
            let isStopped = false;

            let timerLembur = null;
            let timeElapsedLembur = 0;
            let isLemburRunning = false;

            let activeStartTimestamp = null;
            let activeLemburTimestamp = null;

            // Offset untuk mengatasi jam komputer user yang tidak akurat
            const serverTime = @json(now()->timestamp);
            const clientTime = Math.floor(Date.now() / 1000);
            const timeOffset = serverTime - clientTime;

            function getRealTime() {
                return Math.floor(Date.now() / 1000) + timeOffset;
            }

            function updateTimerDisplay() {
                const display = document.getElementById('timerDisplay');
                if (!display) return;

                const days = Math.floor(timeElapsed / 86400); // 1 hari = 86400 detik
                const hours = Math.floor((timeElapsed % 86400) / 3600).toString().padStart(2, '0');
                const minutes = Math.floor((timeElapsed % 3600) / 60).toString().padStart(2, '0');
                const seconds = (timeElapsed % 60).toString().padStart(2, '0');

                if (days > 0) {
                    // Jika sudah lebih dari 24 jam → Tampilkan format dengan hari
                    display.innerText = `${days}d ${hours}:${minutes}:${seconds}`;
                } else {
                    // Jika masih dalam 24 jam → Format HH:mm:ss
                    display.innerText = `${hours}:${minutes}:${seconds}`;
                }

                // Efek tampilan jika timer berhenti
                if (isStopped) {
                    display.classList.add('text-gray-600', 'opacity-50');
                } else {
                    display.classList.remove('text-gray-600', 'opacity-50');
                }
            }

            // Fungsi untuk memulai timer utama
            function startTimer(startTimestamp) {
                if (startTimestamp) {
                    activeStartTimestamp = parseInt(startTimestamp);
                } else if (!activeStartTimestamp) {
                    activeStartTimestamp = @json($timeInTs) ? parseInt(@json($timeInTs)) : getRealTime();
                }

                isRunning = true;
                isStopped = false;

                timeElapsed = activeStartTimestamp ?
                    Math.max(0, getRealTime() - activeStartTimestamp) :
                    0;

                updateTimerDisplay();

                if (timer) clearInterval(timer);
                timer = setInterval(() => {
                    if (activeStartTimestamp) {
                        timeElapsed = Math.max(0, getRealTime() - activeStartTimestamp);
                    } else {
                        timeElapsed++;
                    }
                    updateTimerDisplay();
                }, 1000);
            }

            function updateLemburDisplay() {
                const display = document.getElementById('lemburDisplay');
                if (!display) return;

                const days = Math.floor(timeElapsedLembur / 86400);
                const hours = Math.floor((timeElapsedLembur % 86400) / 3600).toString().padStart(2, '0');
                const minutes = Math.floor((timeElapsedLembur % 3600) / 60).toString().padStart(2, '0');
                const seconds = (timeElapsedLembur % 60).toString().padStart(2, '0');

                if (days > 0) {
                    display.innerText = `${days}d ${hours}:${minutes}:${seconds}`;
                } else {
                    display.innerText = `${hours}:${minutes}:${seconds}`;
                }
            }

            function startLemburTimer(startTimestamp) {
                if (startTimestamp) {
                    activeLemburTimestamp = parseInt(startTimestamp);
                } else if (!activeLemburTimestamp) {
                    activeLemburTimestamp = @json($timeInLemburTs) ? parseInt(@json($timeInLemburTs)) : getRealTime();
                }

                isLemburRunning = true;

                timeElapsedLembur = activeLemburTimestamp ?
                    Math.max(0, getRealTime() - activeLemburTimestamp) :
                    0;

                updateLemburDisplay();

                if (timerLembur) clearInterval(timerLembur);
                timerLembur = setInterval(() => {
                    if (activeLemburTimestamp) {
                        timeElapsedLembur = Math.max(0, getRealTime() - activeLemburTimestamp);
                    } else {
                        timeElapsedLembur++;
                    }
                    updateLemburDisplay();
                }, 1000);
            }

            function stopLemburTimer() {
                isLemburRunning = false;
                if (timerLembur) clearInterval(timerLembur);
            }

            // Tangkap event dari Livewire untuk memulai timer & perbarui UI tombol seketika
            window.addEventListener('timer-started', (event) => {
                let startTimestamp = null;
                if (event.detail !== undefined && event.detail !== null) {
                    if (Array.isArray(event.detail)) {
                        startTimestamp = event.detail[0]?.timestamp || event.detail[0];
                    } else if (typeof event.detail === 'object') {
                        startTimestamp = event.detail.timestamp || event.detail.time_in;
                    } else {
                        startTimestamp = event.detail;
                    }
                }
                if (!startTimestamp) {
                    startTimestamp = getRealTime();
                }

                // Jalankan timer
                startTimer(startTimestamp);

                // Secara reaktif langsung sembunyikan tombol Mulai dan munculkan Selesai
                const startBtn = document.getElementById('startButton');
                const stopBtn = document.getElementById('stopButton');
                const dinasBtn = document.getElementById('dinasKeluarButton');
                if (startBtn) startBtn.style.display = 'none';
                if (dinasBtn) dinasBtn.style.display = 'none';
                if (stopBtn) {
                    stopBtn.style.display = 'inline-flex';
                    stopBtn.disabled = false;
                    stopBtn.classList.remove('bg-gray-500', 'cursor-not-allowed', 'opacity-75');
                    stopBtn.classList.add('bg-red-600', 'hover:bg-red-700', 'text-white');
                }
            });

            // Tangkap event dari Livewire untuk menghentikan timer
            window.addEventListener('timer-stopped', () => {
                isRunning = false;
                isStopped = true;
                if (timer) clearInterval(timer);
                updateTimerDisplay();

                const startBtn = document.getElementById('startButton');
                const stopBtn = document.getElementById('stopButton');
                if (startBtn) {
                    startBtn.style.display = 'inline-flex';
                    startBtn.disabled = true;
                    startBtn.classList.remove('bg-success-600', 'hover:bg-success-700', 'text-white');
                    startBtn.classList.add('bg-gray-400', 'cursor-not-allowed');
                }
                if (stopBtn) stopBtn.style.display = 'none';
            });

            // Event untuk memulai timer lembur dari Livewire
            window.addEventListener('timer-lembur-started', (event) => {
                let ts = null;
                if (event.detail !== undefined && event.detail !== null) {
                    ts = Array.isArray(event.detail) ? event.detail[0] : event.detail;
                }
                startLemburTimer(ts);
            });

            window.addEventListener('timer-lembur-stopped', () => {
                stopLemburTimer();
            });

            // Sinkronisasi otomatis saat HP bangun dari mode tidur/lock screen
            const sinkronkanWaktuSetelahBangun = () => {
                if (isRunning && activeStartTimestamp) {
                    timeElapsed = Math.max(0, getRealTime() - activeStartTimestamp);
                    updateTimerDisplay();
                }
                if (isLemburRunning && activeLemburTimestamp) {
                    timeElapsedLembur = Math.max(0, getRealTime() - activeLemburTimestamp);
                    updateLemburDisplay();
                }
            };

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) sinkronkanWaktuSetelahBangun();
            });
            window.addEventListener('pageshow', sinkronkanWaktuSetelahBangun);
            window.addEventListener('focus', sinkronkanWaktuSetelahBangun);

            // Inisialisasi awal timer dari data backend
            function initAttendanceTimers() {
                const isMainRunning = @json((bool)$isRunning);
                const mainTimeIn = @json($timeInTs);
                const isMainStopped = @json((bool)(!$isRunning && $timeOutTs));
                const mainTimeOut = @json($timeOutTs);

                const isLemburRun = @json((bool)$isLemburRunning);
                const lemburTimeIn = @json($timeInLemburTs);

                if (isMainRunning && mainTimeIn) {
                    startTimer(mainTimeIn);
                } else if (isMainStopped && mainTimeOut && mainTimeIn) {
                    let elapsed = mainTimeOut - mainTimeIn;
                    const lIn = @json($timeInLemburTs);
                    const lOut = @json($timeOutLemburTs);
                    if (lIn && lOut) {
                        elapsed += Math.max(0, lOut - lIn);
                    }
                    timeElapsed = Math.max(0, elapsed);
                    isRunning = false;
                    isStopped = true;
                    updateTimerDisplay();
                }

                if (isLemburRun && lemburTimeIn) {
                    startLemburTimer(lemburTimeIn);
                }
            }

            // Expose ke global window
            window.startTimer = startTimer;
            window.updateTimerDisplay = updateTimerDisplay;
            window.startLemburTimer = startLemburTimer;
            window.stopLemburTimer = stopLemburTimer;
            window.initAttendanceTimers = initAttendanceTimers;

            // Jalankan inisialisasi segera & pada berbagai event browser / Livewire
            initAttendanceTimers();
            document.addEventListener('DOMContentLoaded', initAttendanceTimers);
            document.addEventListener('livewire:initialized', initAttendanceTimers);
            document.addEventListener('livewire:navigated', initAttendanceTimers);
        </script>
    @endpush
    <div class="px-4 sm:px-5 pb-4 pt-3 border-t border-gray-100 space-y-3">
        {{-- Rencana Kerja --}}
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Rencana Kerja</h3>
            <p class="mt-0.5 text-sm font-medium text-gray-700">{{ $this->absensiTanpaLembur->first()->deskripsi_in ?? '-' }}</p>
        </div>

        {{-- Kerja Selesai --}}
        @if (!empty($this->absensiTanpaLembur->first()->deskripsi_out))
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Selesai Kerja</h3>
                <p class="mt-0.5 text-sm font-medium text-gray-700">{{ $this->absensiTanpaLembur->first()->deskripsi_out ?? '-' }}</p>
            </div>
        @endif
    </div>


    @push('scripts')
        <script>
            let lokasiTerakhir = null;

            function ambilKoordinatAkurat() {
                return new Promise((resolve, reject) => {
                    if (!navigator.geolocation) {
                        return reject('Browser Anda tidak mendukung Geolocation/GPS.');
                    }

                    navigator.geolocation.getCurrentPosition(
                        function(pos) {
                            const dataLokasi = {
                                lat: pos.coords.latitude,
                                lng: pos.coords.longitude,
                                alt: pos.coords.altitude,
                                acc: pos.coords.accuracy
                            };
                            lokasiTerakhir = dataLokasi;
                            console.log("📍 Lokasi Terkunci:", dataLokasi.lat, dataLokasi.lng, "Akurasi:", dataLokasi.acc);
                            resolve(dataLokasi);
                        },
                        function(err) {
                            let pesan = 'Izin lokasi dibutuhkan untuk absensi.';
                            if (err.code === 1) {
                                pesan = 'Izin akses lokasi (GPS) ditolak oleh browser. Mohon aktifkan izin lokasi di setelan browser.';
                            } else if (err.code === 2) {
                                pesan = 'Sinyal lokasi/GPS tidak terdeteksi. Silakan coba di tempat yang lebih terbuka.';
                            } else if (err.code === 3) {
                                pesan = 'Waktu pencarian sinyal GPS habis (Timeout). Mohon coba beberapa saat lagi.';
                            }
                            reject(pesan);
                        },
                        {
                            enableHighAccuracy: true,
                            timeout: 20000,
                            maximumAge: 60000
                        }
                    );
                });
            }

            function apakahPerangkatMobile() {
                // 1. Cek User Agent standar
                let uaMobile = /android|iphone|ipad|ipod|mobile|blackberry|iemobile|opera mini/i.test(navigator.userAgent);
                if (uaMobile) return true;

                // 2. Deteksi iPad / iPhone yang menyamar sebagai Mac di Safari (Desktop Mode)
                // Spesifikasi resmi WebKit Apple: platform MacIntel + maxTouchPoints > 1
                let isAppleTouch = (navigator.platform === 'MacIntel' || (navigator.userAgent && navigator.userAgent.includes('Macintosh'))) && (navigator.maxTouchPoints > 1);
                if (isAppleTouch) return true;

                // 3. Deteksi fisik layar sentuh smartphone (touch device dengan lebar layar <= 768px)
                let isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
                let isSmallScreen = (window.innerWidth <= 768) || (window.screen.width <= 768);
                if (isTouch && isSmallScreen) return true;

                return false;
            }

            function updateGpsReadinessUI(state, text) {
                const box = document.getElementById('gpsReadinessBox');
                const icon = document.getElementById('gpsReadinessIcon');
                const textEl = document.getElementById('gpsReadinessText');
                if (!box || !icon || !textEl) return;

                box.classList.remove(
                    'text-gray-700', 'bg-white', 'border-gray-200',
                    'text-green-700', 'bg-green-50', 'border-green-200',
                    'text-amber-800', 'bg-amber-50', 'border-amber-200',
                    'text-red-700', 'bg-red-50', 'border-red-200'
                );

                if (state === 'ready') {
                    box.classList.add('text-green-700', 'bg-green-50', 'border-green-200');
                    icon.className = 'fa-solid fa-circle-check text-green-600 flex-shrink-0';
                } else if (state === 'warn') {
                    box.classList.add('text-amber-800', 'bg-amber-50', 'border-amber-200');
                    icon.className = 'fa-solid fa-triangle-exclamation text-amber-600 flex-shrink-0';
                } else if (state === 'error') {
                    box.classList.add('text-red-700', 'bg-red-50', 'border-red-200');
                    icon.className = 'fa-solid fa-circle-xmark text-red-600 flex-shrink-0';
                } else {
                    box.classList.add('text-gray-700', 'bg-white', 'border-gray-200');
                    icon.className = 'fa-solid fa-spinner fa-spin text-blue-600 flex-shrink-0';
                }
                textEl.textContent = text;
            }

            window.cekKesiapanGps = async function(forcePrompt = false) {
                let isLocalEnv = @json($isLocalEnv);
                let isWhitelisted = @json($isIpWhitelisted);
                if (isLocalEnv || isWhitelisted) return;

                if (!apakahPerangkatMobile()) {
                    updateGpsReadinessUI('error', 'Gunakan Smartphone (HP) untuk absensi di luar WiFi kantor.');
                    return;
                }

                if (!navigator.geolocation) {
                    updateGpsReadinessUI('error', 'Browser tidak mendukung Geolocation/GPS.');
                    return;
                }

                if (!forcePrompt && navigator.permissions && navigator.permissions.query) {
                    try {
                        const perm = await navigator.permissions.query({ name: 'geolocation' });
                        if (perm.state === 'denied') {
                            updateGpsReadinessUI('error', 'Izin GPS ditolak browser. Aktifkan izin lokasi di setelan browser.');
                            return;
                        }
                        if (perm.state === 'prompt') {
                            updateGpsReadinessUI('warn', 'Izin GPS belum aktif. Klik "Cek Ulang GPS" atau langsung tekan Mulai.');
                            return;
                        }
                    } catch (e) {
                        // Lanjut cek langsung jika browser tidak mendukung permissions.query
                    }
                }

                updateGpsReadinessUI('loading', 'Mengukur akurasi sinyal GPS...');
                try {
                    const dataLokasi = await ambilKoordinatAkurat();
                    const acc = Math.round(dataLokasi.acc || 0);
                    if (acc >= 600) {
                        updateGpsReadinessUI('warn', `Sinyal GPS lemah (±${acc}m, butuh < 600m). Geser ke area terbuka lalu Cek Ulang GPS.`);
                    } else {
                        updateGpsReadinessUI('ready', `GPS Siap (Akurasi ±${acc}m)`);
                    }
                } catch (errMsg) {
                    updateGpsReadinessUI('error', errMsg);
                }
            };

            function updateOnlineStatusUI() {
                const banner = document.getElementById('offlineWarningBanner');
                if (!banner) return;
                if (navigator.onLine) {
                    banner.classList.add('hidden');
                } else {
                    banner.classList.remove('hidden');
                }
            }

            // Fungsi kirim lokasi ke Livewire
            window.kirimLokasiKeLivewire = async function(aksi = 'start') {
                if (!navigator.onLine) {
                    const offlineMsg = 'Koneksi internet HP Anda sedang terputus. Periksa sinyal/WiFi lalu coba lagi.';
                    window.showPersistentError(offlineMsg);
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Ada Koneksi Internet',
                        text: offlineMsg,
                        confirmButtonColor: '#d33'
                    });
                    return;
                }

                // Ambil elemen deskripsi dari modal
                let inputEl = aksi === 'start'
                    ? (document.getElementById('deskripsi_in') || document.querySelector('textarea[wire\\:model*="deskripsi_in"]'))
                    : (document.getElementById('deskripsi_out') || document.querySelector('textarea[wire\\:model*="deskripsi_out"]'));

                let deskripsi = inputEl && inputEl.value ? inputEl.value.trim() : '';

                if (aksi === 'start' && deskripsi.length < 5) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Deskripsi Kurang Lengkap',
                        text: 'Mohon isi deskripsi pekerjaan minimal 5 karakter sebelum memulai.',
                        confirmButtonColor: '#16a34a'
                    });
                    return;
                }
                if (aksi === 'stop' && deskripsi.length < 5) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Laporan Pekerjaan Kurang Lengkap',
                        text: 'Mohon isi laporan hasil pekerjaan minimal 5 karakter sebelum menyelesaikan absensi.',
                        confirmButtonColor: '#dc2626'
                    });
                    return;
                }

                window.hidePersistentError();
                let isMobile = apakahPerangkatMobile();
                let isWhitelisted = @json($isIpWhitelisted);
                let isLocalEnv = @json($isLocalEnv);

                const handleLivewireError = (err) => {
                    const errStr = String(err?.message || err?.status || err || '');
                    const isSessionExpired = err?.status === 419 || errStr.includes('419') || errStr.toLowerCase().includes('csrf') || errStr.toLowerCase().includes('expired');

                    let title = 'Gagal Terhubung ke Server';
                    let text = 'Respon server terputus atau jaringan tidak stabil. Silakan muat ulang halaman untuk mengecek apakah presensi Anda sudah tercatat.';

                    if (!navigator.onLine) {
                        title = 'Koneksi Terputus';
                        text = 'Koneksi internet terputus saat mengirim presensi. Periksa sinyal Anda lalu muat ulang halaman.';
                    } else if (isSessionExpired) {
                        title = 'Sesi Login Berakhir';
                        text = 'Sesi halaman Anda sudah kedaluwarsa. Silakan muat ulang halaman dan login kembali.';
                    }

                    window.showPersistentError(text);
                    Swal.fire({
                        icon: 'error',
                        title: title,
                        text: text,
                        showCancelButton: true,
                        confirmButtonText: 'Cek Status / Muat Ulang',
                        cancelButtonText: 'Tutup',
                        confirmButtonColor: '#16a34a',
                        cancelButtonColor: '#6b7280'
                    }).then((res) => {
                        if (res.isConfirmed) {
                            window.location.reload();
                        }
                    });
                };

                const showSavingLoading = (aksiName) => {
                    let timerInterval;
                    Swal.fire({
                        title: aksiName === 'start' ? 'Menyimpan Presensi Masuk...' : 'Menyimpan Presensi Pulang...',
                        html: '<div class="py-2 text-center">' +
                              '<p class="text-sm text-gray-600 mb-3">Mohon tunggu sebentar, data sedang diverifikasi & dicatat ke server.</p>' +
                              '<div class="p-3 bg-amber-50 border border-amber-300 rounded-lg text-amber-900 text-xs font-semibold leading-relaxed shadow-sm">' +
                              '⚠️ <strong>PENTING:</strong> Mohon JANGAN mengunci layar HP atau menutup browser sebelum proses selesai.' +
                              '</div>' +
                              '<div class="mt-3 text-xs text-gray-500 font-medium">Batas verifikasi: <span id="swal-timeout-counter" class="font-bold text-gray-800">15</span> detik</div>' +
                              '</div>',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        timer: 15000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const counter = document.getElementById('swal-timeout-counter');
                            if (counter) {
                                timerInterval = setInterval(() => {
                                    const left = Swal.getTimerLeft();
                                    if (left !== null && left !== undefined) {
                                        counter.textContent = Math.max(0, Math.ceil(left / 1000));
                                    }
                                }, 1000);
                            }
                        },
                        willClose: () => {
                            if (timerInterval) clearInterval(timerInterval);
                        }
                    }).then((result) => {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            const timeoutMsg = 'Koneksi internet lambat atau respon server membutuhkan waktu lebih lama. Silakan muat ulang halaman untuk mengecek status presensi Anda.';
                            window.showPersistentError(timeoutMsg);
                            Swal.fire({
                                icon: 'warning',
                                title: 'Waktu Proses Habis',
                                text: timeoutMsg,
                                confirmButtonColor: '#16a34a',
                                confirmButtonText: 'Periksa / Muat Ulang'
                            }).then(() => {
                                window.location.reload();
                            });
                        }
                    });
                };

                // Jika terhubung ke IP/WiFi Kantor atau sedang di environment local: Loloskan langsung
                if (isWhitelisted || isLocalEnv) {
                    showSavingLoading(aksi);
                    let payload = { is_mobile: isMobile || isLocalEnv };
                    if (aksi === 'start') {
                        @this.call('startTimer', isLocalEnv, deskripsi, payload)
                            .catch(handleLivewireError);
                    } else {
                        @this.call('openWorkReportModal', payload, deskripsi)
                            .catch(handleLivewireError);
                    }
                    return;
                }

                // Jika bukan di WiFi kantor DAN bukan perangkat mobile (misal: Laptop/PC di rumah): Blokir
                if (!isMobile) {
                    const desktopMsg = 'Gunakan Smartphone (HP) untuk absensi di luar jaringan WiFi kantor.';
                    window.showPersistentError(desktopMsg);
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: desktopMsg,
                        showConfirmButton: true,
                        confirmButtonText: 'Tutup',
                        confirmButtonColor: '#d33'
                    });
                    return;
                }

                // Mobile di luar WiFi kantor: Wajib kunci GPS akurat
                Swal.fire({
                    title: 'Mengunci Titik GPS...',
                    text: 'Mohon tunggu sebentar, satelit sedang membaca koordinat presisi Anda.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    timer: 20000,
                    timerProgressBar: true,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                try {
                    const lokasi = await ambilKoordinatAkurat();
                    lokasi.is_mobile = true;
                    const acc = Math.round(lokasi.acc || 0);
                    if (acc >= 600) {
                        updateGpsReadinessUI('warn', `Sinyal GPS lemah (±${acc}m, butuh < 600m). Geser ke area terbuka lalu Cek Ulang GPS.`);
                    } else {
                        updateGpsReadinessUI('ready', `GPS Siap (Akurasi ±${acc}m)`);
                    }
                    showSavingLoading(aksi);

                    if (aksi === 'start') {
                        @this.call('startTimer', false, deskripsi, lokasi)
                            .catch(handleLivewireError);
                    } else {
                        @this.call('openWorkReportModal', lokasi, deskripsi)
                            .catch(handleLivewireError);
                    }
                } catch (pesanError) {
                    updateGpsReadinessUI('error', pesanError);
                    window.showPersistentError(pesanError);
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Mengunci Lokasi',
                        text: pesanError,
                        showConfirmButton: true,
                        confirmButtonText: 'Tutup',
                        confirmButtonColor: '#d33'
                    });
                }
            };

            window.addEventListener('online', updateOnlineStatusUI);
            window.addEventListener('offline', updateOnlineStatusUI);

            document.addEventListener('DOMContentLoaded', () => {
                updateOnlineStatusUI();
                window.cekKesiapanGps(false);
            });
        </script>
    @endpush

</div>
