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
                <!-- Split Unit Tukin -->
                @if ($gajiBruto)
                    <div class="relative group">
                        <button type="button" wire:click="openSplitModal"
                            class="hidden sm:flex items-center px-5 py-2.5 text-sm rounded-lg font-medium bg-amber-100 text-amber-900 hover:bg-amber-500 hover:text-white transition">
                            <i class="fa-solid fa-code-branch mr-2"></i>
                            {{ $gajiBruto->has_split_unit_tukin ? 'Edit Split Unit Tukin' : 'Atur Split Unit Tukin' }}
                        </button>
                        <button type="button" wire:click="openSplitModal"
                            class="sm:hidden p-3 rounded-lg bg-amber-100 text-amber-900 hover:bg-amber-500 hover:text-white transition"
                            aria-label="Atur Split Unit Tukin">
                            <i class="fa-solid fa-code-branch"></i>
                        </button>
                    </div>
                @endif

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

    @if (session()->has('success'))
        <div class="mb-4 rounded-lg border border-success-300 bg-success-50 px-4 py-3 text-sm text-success-900">
            {{ session('success') }}
        </div>
    @endif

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
                                            Hari Aktif: {{ $gajiBruto->hari_aktif_label }}
                                        </div>
                                    </div>
                                    <span class="font-bold text-gray-900">Rp
                                        {{ number_format($gajiBruto->nom_tukin_diterima ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs text-gray-600 pt-1 border-t border-gray-200">
                                    <span>Pendapatan RS (Dasar Tukin):</span>
                                    <span class="font-semibold text-gray-800">Rp {{ number_format($gajiBruto->nom_pendapatan_rs ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs text-gray-600">
                                    <span>Penerimaan Tukin (Kotor):</span>
                                    <span class="font-semibold text-gray-800">Rp {{ number_format($gajiBruto->penerimaan_tukin, 0, ',', '.') }}</span>
                                </div>
                                @if($gajiBruto->potongan_tukin_total > 0)
                                <div class="flex justify-between items-center text-xs text-red-600">
                                    <span>Potongan Tukin:</span>
                                    <span class="font-semibold text-red-700">{{ $gajiBruto->potongan_tukin_label }}</span>
                                </div>
                                @endif
                                @if (filled($gajiBruto->tukin_keterangan))
                                    <div class="flex justify-between items-start gap-2 text-xs text-gray-600">
                                        <span>Keterangan:</span>
                                        <span class="font-medium text-right text-gray-800">{{ $gajiBruto->tukin_keterangan }}</span>
                                    </div>
                                @endif
                                @if ($gajiBruto->has_split_unit_tukin)
                                    <div class="pt-1.5 mt-1 border-t border-gray-200 space-y-1 text-left">
                                        <div class="text-xs font-semibold text-amber-800">Rincian Split Unit Tukin:</div>
                                        @foreach ($gajiBruto->tukin_splits as $split)
                                            <div class="flex justify-between items-center text-xs text-gray-700 pl-2">
                                                <span>
                                                    • {{ $split['unit'] }}
                                                    ({{ rtrim(rtrim(number_format((float) ($split['hari'] ?? 0), 2, ',', '.'), '0'), ',') }} hari —
                                                    {{ number_format((float) ($split['persen_tukin'] ?? 0), 4, ',', '.') }}%)
                                                </span>
                                                <span class="font-medium">Rp {{ number_format((int) ($split['nominal'] ?? 0), 0, ',', '.') }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="text-right pt-1">
                                    <button type="button" wire:click="openSplitModal"
                                        class="text-xs font-medium text-amber-700 hover:text-amber-900 hover:underline">
                                        <i class="fa-solid fa-code-branch mr-1"></i>
                                        {{ $gajiBruto->has_split_unit_tukin ? 'Edit Split Unit Tukin' : 'Atur Split Unit Tukin' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
            @endif
            @if ($gajiBruto && $gajiBruto->has_split_unit_tukin)
                <div class="w-full max-w-md mx-auto bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-xs text-amber-900">
                    <div class="font-semibold mb-1">Rincian Split Unit Tukin:</div>
                    @foreach ($gajiBruto->tukin_splits as $split)
                        <div class="flex justify-between">
                            <span>
                                {{ $split['unit'] }}
                                ({{ rtrim(rtrim(number_format((float) ($split['hari'] ?? 0), 2, ',', '.'), '0'), ',') }} hari —
                                {{ number_format((float) ($split['persen_tukin'] ?? 0), 4, ',', '.') }}%)
                            </span>
                            <span class="font-medium">Rp {{ number_format((int) ($split['nominal'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                    @endforeach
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

    {{-- Modal Atur Split Unit Tukin --}}
    @if ($showSplitModal && $gajiBruto)
        @php
            $preview = $this->splitPreview;
            $oldTukin = (int) ($gajiBruto->nom_tukin_diterima ?? 0);
            $estimasiBruto = max(0, (int) ($gajiBruto->total_bruto ?? 0) - $oldTukin + (int) ($preview['nom_tukin_diterima'] ?? 0));
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="w-full max-w-3xl rounded-xl bg-white shadow-xl border border-gray-200 overflow-hidden my-8">
                <div class="flex items-center justify-between px-6 py-4 bg-success-800 text-white">
                    <div>
                        <h3 class="text-lg font-bold">Atur Split Unit Tukin</h3>
                        <p class="text-xs text-success-100">
                            {{ $user->name }} — {{ \Carbon\Carbon::createFromDate((int) $tahun, (int) $bulan, 1)->locale('id')->translatedFormat('F Y') }}
                            ({{ $this->daysInPeriod }} Hari)
                        </p>
                    </div>
                    <button type="button" wire:click="closeSplitModal" class="text-white/80 hover:text-white">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form wire:submit.prevent="saveSplitTukin" class="p-6 space-y-5 max-h-[80vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Pendapatan RS (Rp)</label>
                            <input type="number" step="1" min="0" wire:model.live="splitPendapatanRs"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-success-600">
                            @error('splitPendapatanRs')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">KPI (%)</label>
                            <input type="number" step="0.1" min="0" max="200" wire:model.live="splitKpi"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-success-600">
                            @error('splitKpi')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Potongan Sanksi Tambahan (Rp)</label>
                            <input type="number" step="1" min="0" wire:model.live="splitPotonganTukin"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-success-600">
                            @error('splitPotonganTukin')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Keterangan (KET)</label>
                            <input type="text" wire:model.live="splitKeterangan"
                                placeholder="Misal: Perbantuan unit Assyifa 8 hari"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-success-600">
                            @error('splitKeterangan')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-sm font-bold text-gray-800">Daftar Segmen Unit ({{ $this->daysInPeriod }} Hari Maksimal)</h4>
                            <button type="button" wire:click="addSplitRow"
                                class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-success-100 text-success-900 hover:bg-success-600 hover:text-white transition">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Unit
                            </button>
                        </div>

                        <datalist id="unitKerjaOptions">
                            @foreach ($unitOptions as $unitName)
                                <option value="{{ $unitName }}"></option>
                            @endforeach
                        </datalist>

                        <div class="space-y-2">
                            @foreach ($splitSegments as $idx => $seg)
                                @php
                                    $rowNominal = $preview['segments'][$idx]['nominal'] ?? 0;
                                @endphp
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-start p-3 rounded-lg border border-gray-200 bg-white">
                                    <div class="sm:col-span-5">
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Unit / Keterangan</label>
                                        <input type="text" list="unitKerjaOptions" wire:model.live="splitSegments.{{ $idx }}.unit"
                                            placeholder="Misal: Dialisis"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:ring-2 focus:ring-success-600">
                                        @error("splitSegments.{$idx}.unit")
                                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Hari</label>
                                        <input type="number" step="0.5" min="0.5" max="{{ $this->daysInPeriod }}"
                                            wire:model.live="splitSegments.{{ $idx }}.hari" placeholder="22"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:ring-2 focus:ring-success-600">
                                        @error("splitSegments.{$idx}.hari")
                                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600 mb-1">% Tukin</label>
                                        <input type="number" step="0.0001" min="0"
                                            wire:model.live="splitSegments.{{ $idx }}.persen_tukin" placeholder="0.0964"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:ring-2 focus:ring-success-600">
                                        @error("splitSegments.{$idx}.persen_tukin")
                                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600 mb-1">Hasil</label>
                                        <div class="px-2 py-1.5 text-sm font-semibold text-gray-800 bg-gray-50 rounded border border-gray-200 text-right">
                                            Rp {{ number_format($rowNominal, 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <div class="sm:col-span-1 flex sm:justify-end sm:pt-6">
                                        @if (count($splitSegments) > 1)
                                            <button type="button" wire:click="removeSplitRow({{ $idx }})"
                                                class="px-2.5 py-1.5 text-xs rounded-lg bg-red-50 text-red-700 hover:bg-red-600 hover:text-white transition"
                                                title="Hapus baris">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @error('splitSegments')
                            <p class="text-xs text-red-600 mt-2 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-lg bg-success-50 border border-success-200 p-4 space-y-1.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-700">Total Hari Aktif</span>
                            <span class="font-semibold {{ ($preview['hari_aktif'] ?? 0) > $this->daysInPeriod ? 'text-red-600' : 'text-gray-900' }}">
                                {{ rtrim(rtrim(number_format((float) ($preview['hari_aktif'] ?? 0), 2, ',', '.'), '0'), ',') }} / {{ $this->daysInPeriod }} hari
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Prosentase Tukin Rata-rata Tertimbang</span>
                            <span class="font-semibold text-gray-900">{{ number_format((float) ($preview['prosentase_tukin'] ?? 0), 4, ',', '.') }}%</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Subtotal Tukin (Sebelum Potongan)</span>
                            <span class="font-semibold text-gray-900">Rp {{ number_format((int) ($preview['tukin_sebelum_potongan'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Potongan Tukin</span>
                            <span class="font-semibold text-red-700">- Rp {{ number_format((int) ($preview['potongan_tukin'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-success-200 font-bold text-success-900">
                            <span>Estimasi Tukin Diterima</span>
                            <span>Rp {{ number_format((int) ($preview['nom_tukin_diterima'] ?? 0), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-success-900">
                            <span>Estimasi Total Bruto Baru</span>
                            <span>Rp {{ number_format($estimasiBruto, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-200">
                        <div>
                            @if ($gajiBruto->has_split_unit_tukin)
                                <button type="button" wire:click="resetSplitTukin"
                                    class="px-4 py-2 text-sm rounded-lg font-medium bg-red-100 text-red-800 hover:bg-red-600 hover:text-white transition">
                                    Hapus Rincian Split
                                </button>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="closeSplitModal"
                                class="px-4 py-2 text-sm rounded-lg font-medium bg-gray-100 text-gray-700 hover:bg-gray-200 transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 text-sm rounded-lg font-semibold bg-success-700 text-white hover:bg-success-800 transition">
                                Simpan Split Unit
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
