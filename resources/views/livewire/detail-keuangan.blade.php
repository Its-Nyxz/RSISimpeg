<div>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <!-- Judul -->
        <div>
            <h1 class="text-2xl font-bold text-success-900">Detail Keuangan</h1>
        </div>

        <!-- Filter & Aksi -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-3 justify-start sm:justify-end">
            <!-- Dropdown Bulan -->
            <select wire:model.live="bulan"
                class="rounded-lg px-4 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}">{{ DateTime::createFromFormat('!m', $m)->format('F') }}</option>
                @endforeach
            </select>

            <!-- Dropdown Tahun -->
            <select wire:model.live="tahun"
                class="rounded-lg px-4 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600">
                @foreach (range(now()->year - 5, now()->year) as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>

            <!-- Tombol-tombol dengan jarak -->
            <div class="flex items-center gap-2 mt-2 sm:mt-0">
                <!-- Export PDF -->
                <div class="relative group">
                    <a href="{{ route('detailkeuangan.export', [$user->id, $bulan, $tahun]) }}" target="_blank"
                        class="hidden sm:flex items-center px-5 py-2.5 text-sm rounded-lg font-medium bg-blue-100 text-blue-900 hover:bg-blue-600 hover:text-white transition">
                        <i class="fa-solid fa-file-pdf mr-2"></i> Export PDF
                    </a>
                    <a href="{{ route('detailkeuangan.export', [$user->id, $bulan, $tahun]) }}" target="_blank"
                        class="sm:hidden p-3 rounded-lg bg-blue-100 text-blue-900 hover:bg-blue-600 hover:text-white transition"
                        aria-label="Export PDF">
                        <i class="fa-solid fa-file-pdf"></i>
                    </a>
                </div>

                <!-- Add Potongan -->
                <div class="relative group">
                    <a href="{{ route('keuangan.potongan', [$user->id, $bulan, $tahun]) }}"
                        class="hidden sm:flex items-center px-5 py-2.5 text-sm rounded-lg font-medium bg-success-100 text-success-900 hover:bg-success-600 hover:text-white transition">
                        <i class="fa-solid fa-chart-pie mr-2"></i> Add Potongan
                    </a>
                    <a href="{{ route('keuangan.potongan', [$user->id, $bulan, $tahun]) }}"
                        class="sm:hidden p-3 rounded-lg bg-success-100 text-success-900 hover:bg-success-600 hover:text-white transition"
                        aria-label="Add Potongan">
                        <i class="fa-solid fa-chart-pie"></i>
                    </a>
                </div>

                <!-- Kembali -->
                <div class="relative group">
                    <a href="{{ route('keuangan.index') }}"
                        class="hidden sm:flex items-center px-5 py-2.5 text-sm rounded-lg font-medium bg-success-700 text-white hover:bg-success-800 transition">
                        <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
                    </a>
                    <a href="{{ route('keuangan.index') }}"
                        class="sm:hidden p-3 rounded-lg bg-success-700 text-white hover:bg-success-800 transition"
                        aria-label="Kembali">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Slip Gaji dalam Card -->
    <x-card title="{{ $user->username ?? '-' }}" class="mb-6 text-success-900">
        <!-- Header -->
        <div class="text-center text-success-900 font-bold text-lg mb-4">
            SLIP PENERIMAAN GAJI KARYAWAN
        </div>

        <!-- Informasi Karyawan -->
        <div class="flex flex-col items-center gap-2 mb-6">
            <div class="flex justify-between w-full max-w-md mx-auto">
                <strong>No Urut / NIP</strong>
                <span>{{ $user->nip ?? '-' }}</span>
            </div>
            <div class="flex justify-between w-full max-w-md mx-auto">
                <strong>Nama</strong>
                <span>{{ $user->name ?? '-' }}</span>
            </div>
            <div class="flex justify-between w-full max-w-md mx-auto">
                <strong>Jenis Karyawan</strong>
                <span>{{ ucfirst(strtolower($user->jenis->nama ?? '-')) }}</span>
            </div>
            @if ($gajiBruto)
                <!-- Tombol Toggle -->
                <div class="text-right w-full max-w-md mx-auto mb-2" x-data="{ showDetail: false }">
                    <button @click="showDetail = !showDetail" class="text-sm text-success-700 hover:underline">
                        <span x-show="!showDetail">Lihat detail Gaji Bruto ⬇</span>
                        <span x-show="showDetail">Sembunyikan detail ⬆</span>
                    </button>

                    <!-- Detail Gaji Bruto -->
                    <div x-show="showDetail" x-transition
                        class="w-full max-w-md mx-auto space-y-2 text-sm bg-gray-50 p-4 rounded shadow mt-2">
                        <div class="flex justify-between">
                            <strong>Bulan Penggajian</strong>
                            <span>{{ $gajiBruto->bulan_penggajian ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <strong>Tahun Penggajian</strong>
                            <span>{{ $gajiBruto->tahun_penggajian ?? '-' }}</span>
                        </div>
                        <div class="space-y-2">
                            <div class="flex justify-between font-bold border-b pb-1 mb-2">
                                <span>TUNJANGAN TETAP</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Gaji Pokok</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_gapok ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Fungsional</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_fungsi ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <hr class="my-2">

                            <div class="flex justify-between font-bold border-b pb-1 mb-2">
                                <span>TUNJANGAN TIDAK TETAP</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Jabatan</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_jabatan ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Fungsional Tambahan</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_umum ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Makan</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_makan ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Transport</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_transport ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Poskes</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_poskes ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Tunjangan Lainnya</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_lainnya ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between">
                                <strong>Lembur</strong>
                                <span>Rp {{ number_format($gajiBruto->nom_lembur ?? 0, 0, ',', '.') }}</span>
                            </div>

                            <div class="bg-gray-50 p-2.5 rounded-lg border border-gray-200 mt-2 space-y-1.5">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <strong class="text-gray-900">Tunjangan Kinerja Diterima</strong>
                                        <div class="text-xs text-gray-500">
                                            Level: {{ $gajiBruto->level_jabatan ?? '-' }} |
                                            Tukin: {{ number_format($gajiBruto->prosentase_tukin ?? 0, 4, ',', '.') }}% |
                                            KPI: {{ number_format($gajiBruto->KPI ?? 0, 1, ',', '.') }}% |
                                            Hari Aktif: {{ number_format($gajiBruto->prosentase_hari_aktif ?? 100, 1, ',', '.') }}%
                                        </div>
                                    </div>
                                    <span class="font-bold text-gray-900">Rp
                                        {{ number_format($gajiBruto->nom_tukin_diterima ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs text-gray-600 pt-1 border-t border-gray-200">
                                    <span>Pendapatan RS (Dasar Tukin):</span>
                                    <span class="font-semibold text-gray-800">Rp {{ number_format($gajiBruto->nom_pendapatan_rs ?? 0, 0, ',', '.') }}</span>
                                </div>
                                @if(($gajiBruto->potongan_tukin ?? 0) > 0)
                                <div class="flex justify-between items-center text-xs text-red-600">
                                    <span>Potongan Tukin:</span>
                                    <span class="font-semibold text-red-700">- Rp {{ number_format($gajiBruto->potongan_tukin ?? 0, 0, ',', '.') }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
            @endif
            <!-- Total Bruto -->
            <div class="flex justify-between w-full max-w-md mx-auto mt-2">
                <strong>Total Bruto</strong>
                <span>Rp {{ number_format($this->gajiBruto->total_bruto ?? 0, 0, ',', '.') }}</span>
            </div>

        </div>

        <hr class="border-success-700 mb-6 w-1/2 mx-auto">

        <!-- Bagian Potongan -->
        <div class="text-center">
            <h2 class="text-lg font-semibold mb-4">Potongan-Potongan</h2>

            @forelse ($dynamicPotongans as $label => $nominal)
                <div class="flex justify-between items-center w-full max-w-md mx-auto">
                    <label class="font-semibold w-1/2 text-left">
                        {{ ucwords(str_replace('_', ' ', $label)) }}
                    </label>
                    <span class="text-right block w-1/2">
                        Rp {{ number_format($nominal, 0, ',', '.') }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-gray-500">Tidak ada potongan tersedia.</p>
            @endforelse

            <hr class="border-success-700 my-6 w-1/2 mx-auto">

            <div class="flex justify-between w-full max-w-md mx-auto">
                <strong>Jumlah Potongan</strong>
                <span>
                    Rp {{ number_format($this->totalPotongan, 0, ',', '.') }}
                </span>
            </div>

            <div class="flex justify-between w-full max-w-md mx-auto mt-2">
                <strong>Gaji Netto</strong>
                <span>
                    Rp {{ number_format(($gajiBruto->total_bruto ?? 0) - $this->totalPotongan, 0, ',', '.') }}
                </span>
            </div>
        </div>

    </x-card>
</div>
