<div>
    <div class="flex items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-4">
            <h1 class="text-2xl font-bold text-success-900">
                Keuangan Potongan {{ \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y') }}
            </h1>
        </div>
        <div class="flex space-x-3 justify-end">
            <a href="{{ route('detailkeuangan.show', $user->id) }}"
                class="bg-success-700 text-white hover:bg-success-800 hover:text-white font-medium rounded-lg text-sm px-5 py-2.5 transition duration-200">
                Kembali
            </a>
        </div>
    </div>

    {{-- ✅ Notifikasi error (global) --}}
    @if ($showNotif)
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
            class="mb-4 px-4 py-3 rounded bg-red-100 text-red-700 border border-red-300 shadow max-w-md mx-auto">
            {{ $notifMessage }}
        </div>
    @endif


    <!-- Slip Gaji dalam Card -->
    <x-card title="{{ $user->nip ?? '-' }}" class="mb-6 text-success-900">
        <!-- Header -->
        <div class="text-center text-success-900 font-bold text-lg mb-4">
            SLIP PENERIMAAN GAJI KARYAWAN
        </div>

        <!-- Informasi Karyawan -->
        <div class="flex flex-col items-center gap-2 mb-6" x-data="{ showDetail: false }">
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

            <!-- Tombol Toggle -->
            <div class="text-right w-full max-w-md mx-auto mb-2">
                <button @click="showDetail = !showDetail" class="text-sm text-success-700 hover:underline">
                    <span x-show="!showDetail">Lihat detail Gaji Bruto ⬇</span>
                    <span x-show="showDetail">Sembunyikan detail ⬆</span>
                </button>
            </div>
            <!-- Detail Gaji Bruto (hidden by default) -->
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
                                    Tukin: {{ number_format($gajiBruto->prosentase_tukin ?? 0, 2, ',', '.') }}% |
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
                    </div>
                </div>
            </div>
            
            <div class="w-full max-w-md mx-auto mt-4 bg-white border border-gray-200 rounded-lg p-4 shadow-sm">
                <div class="font-semibold text-success-900 mb-3 border-b pb-2">
                    Input Manual Tunjangan
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between items-center gap-4">
                        <label class="font-medium text-gray-700">Tunjangan Makan</label>
                        <input type="number" wire:model.live="nom_makan"
                            class="border border-gray-300 rounded px-3 py-2 w-48 text-right focus:ring-success-500 focus:border-success-500" />
                    </div>

                    <div class="flex justify-between items-center gap-4">
                        <label class="font-medium text-gray-700">Tunjangan Transport</label>
                        <input type="number" wire:model.live="nom_transport"
                            class="border border-gray-300 rounded px-3 py-2 w-48 text-right focus:ring-success-500 focus:border-success-500" />
                    </div>
                </div>
            </div>

            <!-- Total Bruto -->
            <div class="flex justify-between w-full max-w-md mx-auto">
                <strong>Total Bruto</strong>
                <span>Rp {{ number_format($this->gajiBruto->total_bruto, 0, ',', '.') }}</span>
            </div>
        </div>

        <hr class="border-success-700 mb-6 w-1/2 mx-auto">

        <!-- Bagian Potongan -->
        <!-- Potongan Inputs -->
        <div class="text-center space-y-3">
            <h2 class="text-lg font-semibold mb-4">Potongan-Potongan</h2>

            {{-- @dd($masterPotongans) --}}
            @foreach ($masterPotongans as $potongan)
                <div class="flex justify-between items-center w-full max-w-md mx-auto">
                    <label class="font-semibold w-1/2 text-left">
                        {{ strtoupper(str_replace('_', ' ', $potongan->nama)) }}
                        @if ($potongan->is_wajib)
                            <span class="text-red-500">*</span>
                        @endif
                    </label>
                    <input type="number" wire:model.live="potonganInputs.{{ $potongan->id }}"
                        value="{{ $potonganInputs[$potongan->id] ?? 0 }}"
                        class="border border-gray-300 rounded px-3 py-1 w-1/2 text-right" />
                    @error('potonganInputs.' . $potongan->id)
                        <div class="text-red-500 text-sm mt-1 w-full">{{ $message }}</div>
                    @enderror
                </div>
            @endforeach

            <strong>Jumlah Potongan</strong>
            <span>Rp {{ number_format($this->totalPotongan, 0, ',', '.') }}</span>
            <div class="text-center mt-6">
                <button wire:click="simpan"
                    class="bg-success-600 hover:bg-success-700 text-white px-6 py-2 rounded-lg font-semibold">
                    Simpan Potongan
                </button>
            </div>
        </div>
    </x-card>
</div>
