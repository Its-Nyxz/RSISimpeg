    <form>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-3">
            <div>
                {{-- Data Pegawai --}}
                <x-card title="Data Pegawai" class="mb-3">
                    <table class="w-full border-separate border-spacing-y-4">
                        <tr>
                            <td style="width: 40%">
                                <label for="nama" class="block mb-2 text-sm font-medium text-gray-900">
                                    Nama Pegawai <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="nama" wire:model.live="nama"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Nama Pegawai" />
                                @error('nama')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="nip" class="block mb-2 text-sm font-medium text-gray-900">
                                    NIP <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="nip" wire:model.live="nip"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="NIP" />
                                @error('nip')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="email" class="block mb-2 text-sm font-medium text-gray-900">
                                    Email <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="email" wire:model.live="email"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Email Pegawai" />
                                @error('email')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="no_ktp" class="block mb-2 text-sm font-medium text-gray-900">
                                    No KTP <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="no_ktp" wire:model.live="no_ktp"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="No KTP" />
                                @error('no_ktp')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="no_hp" class="block mb-2 text-sm font-medium text-gray-900">
                                    No Hp <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="no_hp" wire:model.live="no_hp"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="No HP" />
                                @error('no_hp')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="no_rek" class="block mb-2 text-sm font-medium text-gray-900">
                                    No Rek <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="no_rek" wire:model.live="no_rek"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="No Rek" />
                                @error('no_rek')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="pendidikans" class="block mb-2 text-sm font-medium text-gray-900">
                                    Kategori Pendidikan <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <select id="pendidikans" wire:model.live="selectedPendidikan"
                                    wire:input='selectedPendidikan'
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5">
                                    <option value="">Pilih Pendidikan</option>
                                    @foreach ($pendidikans as $pendidikan)
                                        <option value="{{ $pendidikan->id }}">
                                            {{ $pendidikan->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('selectedPendidikan')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="namapendidikan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Pendidikan <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="namapendidikan" wire:model.live="namapendidikan"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Pendidikan Pegawai" />
                                @error('namapendidikan')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="institusi" class="block mb-2 text-sm font-medium text-gray-900">
                                    Institusi <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="institusi" wire:model.live="institusi"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Institusi Pegawai" />
                                @error('institusi')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="jk" class="block mb-2 text-sm font-medium text-gray-900">
                                    Jenis Kelamin <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <label class="flex items-center">
                                    <input type="radio" name="jk" id="laki" wire:model.live="jk"
                                        value="1"
                                        class="form-radio h-4 w-4 text-success-600 border-gray-300 focus:ring-success-500">
                                    <span class="ml-2 text-gray-900">Laki-laki</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="jk" id="perempuan" wire:model.live="jk"
                                        value="0"
                                        class="form-radio h-4 w-4 text-success-600 border-gray-300 focus:ring-success-500">
                                    <span class="ml-2 text-gray-900">Perempuan</span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <td><label for="alamat"
                                    class="block mb-2 text-sm font-medium text-gray-900 ">Alamat</label>
                            </td>
                            <td>
                                <textarea id="alamat" wire:model.live="alamat"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5 "
                                    placeholder="Masukkan alamat" rows="3"></textarea>
                                @error('alamat')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="tempat" class="block mb-2 text-sm font-medium text-gray-900">
                                    Tempat Lahir <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="tempat" wire:model.live="tempat"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Tempat Lahir" />
                                @error('tempat')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr wire:ignore>
                            <td class="w-1/3">
                                <label for="tanggal_lahir" class="block mb-2 text-sm font-medium text-gray-900">
                                    Tanggal Lahir <span class="text-sm text-red-500">*</span>
                                </label>
                            </td>
                            <td>
                                <input type="date" id="tanggal_lahir" wire:model.live="tanggal_lahir"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Pilih tanggal">
                                @error('tanggal_lahir')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        @if (auth()->user()->hasRole('Super Admin') || auth()->user()->unitKerja?->id === 87)
                            <tr>
                                <td>
                                    <label for="photo" class="block mb-2 text-sm font-medium text-gray-900">
                                        Foto Profil
                                    </label>
                                </td>
                                <td>
                                    <input type="file" id="photo" wire:model.live="photo"
                                        class="form-control @error('photo') is-invalid @enderror w-full rounded-lg border border-gray-300 bg-white focus:ring-success-500 focus:border-success-500 p-2.5">
                                    @if ($photo)
                                        <img src="{{ $photo->temporaryUrl() }}" class="mt-2 w-32 h-32 object-cover rounded-lg">
                                    @elseif ($currentPhoto)
                                        <img src="{{ asset('storage/photos/' . $currentPhoto) }}"
                                            class="mt-2 w-32 h-32 object-cover rounded-lg">
                                    @endif
                                </td>
                            </tr>
                        @endif
                        @push('scripts')
                            <!-- Flatpickr CSS -->
                            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

                            <!-- Flatpickr JS -->
                            <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
                            <script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    // Select the Tanggal Lahir input element
                                    const dateInput = document.querySelector("#tanggal_lahir");

                                    // Initialize Flatpickr
                                    flatpickr("#tanggal_lahir", {
                                        altInput: true,
                                        altFormat: "F j, Y",
                                        dateFormat: "Y-m-d",
                                        // maxDate: "today", // Restrict future dates
                                        onChange: function(selectedDates, dateStr, instance) {
                                            // Notify Livewire about the Tanggal Lahir change
                                            const event = new Event('input', {
                                                bubbles: true
                                            });
                                            dateInput.dispatchEvent(event);
                                        }
                                    });

                                    // No defaultDate is set for Tanggal Lahir
                                });
                            </script>
                        @endpush
                    </table>
                </x-card>
            </div>
            <div>
                <x-card title="Detail Pegawai" class="mb-3">
                    <table class="w-full border-separate border-spacing-y-4">
                        <tr>
                            <td style="width: 40%">
                                <label for="unit" class="block mb-2 text-sm font-medium text-gray-900">
                                    Unit Kerja <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td class="relative">
                                <input id="unit" type="text" wire:model.live="unit"
                                    wire:focus="fetchSuggestions('unit', $event.target.value)"
                                    wire:input="fetchSuggestions('unit', $event.target.value)"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-700 focus:border-blue-700 block w-full p-2.5"
                                    placeholder="Cari Unit Kerja..." wire:blur="hideSuggestions('unit')"
                                    autocomplete="off">

                                @if ($suggestions['unit'])
                                    <ul
                                        class="absolute z-20 w-full bg-white border border-gray-300 rounded mt-1 max-h-60 overflow-auto">
                                        @foreach ($suggestions['unit'] as $suggestion)
                                            <li wire:click="selectSuggestion('unit', '{{ $suggestion }}')"
                                                class="px-4 py-2 hover:bg-blue-700 hover:text-white cursor-pointer transition duration-200">
                                                {{ $suggestion }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <td style="width: 40%">
                                <label for="jabatan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Jabatan Struktural<span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td class="relative">
                                <input id="jabatan" type="text" wire:model.live="jabatan"
                                    wire:focus="fetchSuggestions('jabatan', $event.target.value)"
                                    wire:input="fetchSuggestions('jabatan', $event.target.value)"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-700 focus:border-success-700 block w-full p-2.5"
                                    placeholder="Cari Jabatan..." wire:blur="hideSuggestions('jabatan')"
                                    autocomplete="off">

                                @if (!empty($suggestions['jabatan']))
                                    <ul
                                        class="absolute z-20 w-full bg-white border border-gray-300 rounded mt-1 max-h-60 overflow-auto">
                                        @foreach ($suggestions['jabatan'] as $tunjangan => $list)
                                            <li class="bg-gray-100 px-4 py-2 font-bold text-gray-600 uppercase">
                                                {{ ucfirst($tunjangan) }}</li>
                                            @foreach ($list as $suggestion)
                                                <li wire:click="selectSuggestion('jabatan', '{{ $suggestion }}')"
                                                    class="px-4 py-2 hover:bg-success-700 hover:text-white cursor-pointer transition duration-200">
                                                    {{ $suggestion }}
                                                </li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                @endif
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        Livewire.on('confirmJabatanChange', () => {
                                            Swal.fire({
                                                title: "Perubahan Jabatan",
                                                text: "Jabatan Struktural berubah, jangan lupa untuk mengelola hak akses agar tetap sesuai.",
                                                icon: "warning",
                                                showCancelButton: true,
                                                confirmButtonColor: "#3085d6",
                                                cancelButtonColor: "#d33",
                                                confirmButtonText: "Ya, lanjutkan!",
                                                cancelButtonText: "Batal"
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    setTimeout(() => {
                                                        document.getElementById('roles')?.focus();
                                                    }, 300);
                                                    Livewire.emit('savekaryawan');
                                                } else {
                                                    Swal.fire({
                                                        title: "Perubahan Dibatalkan",
                                                        text: "Anda membatalkan perubahan jabatan, periksa lagi jabatan anda.",
                                                        icon: "info",
                                                        confirmButtonColor: "#3085d6",
                                                        confirmButtonText: "OK"
                                                    });
                                                }
                                            });
                                        });
                                    });
                                </script>
                            </td>

                        </tr>

                        <tr>
                            <td style="width: 40%">
                                <label for="jabatan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Jabatan Fungsional<span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td class="relative">
                                <input id="fungsional" type="text" wire:model.live="fungsional"
                                    wire:focus="fetchSuggestions('fungsional', $event.target.value)"
                                    wire:input="fetchSuggestions('fungsional', $event.target.value)"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-700 focus:border-success-700 block w-full p-2.5"
                                    placeholder="Cari Jabatan..." wire:blur="hideSuggestions('fungsional')"
                                    autocomplete="off">

                                @if (!empty($suggestions['fungsional']))
                                    <ul
                                        class="absolute z-20 w-full bg-white border border-gray-300 rounded mt-1 max-h-60 overflow-auto">
                                        @foreach ($suggestions['fungsional'] as $tunjangan => $list)
                                            <li class="bg-gray-100 px-4 py-2 font-bold text-gray-600 uppercase">
                                                {{ ucfirst($tunjangan) }}</li>
                                            @foreach ($list as $suggestion)
                                                <li wire:click="selectSuggestion('fungsional', '{{ $suggestion }}')"
                                                    class="px-4 py-2 hover:bg-success-700 hover:text-white cursor-pointer transition duration-200">
                                                    {{ $suggestion }}
                                                </li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                @endif
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        Livewire.on('confirmFungsionalChange', () => {
                                            Swal.fire({
                                                title: "Perubahan Jabatan",
                                                text: "Jabatan Fungsional berubah, jangan lupa untuk mengelola hak akses agar tetap sesuai.",
                                                icon: "warning",
                                                showCancelButton: true,
                                                confirmButtonColor: "#3085d6",
                                                cancelButtonColor: "#d33",
                                                confirmButtonText: "Ya, lanjutkan!",
                                                cancelButtonText: "Batal"
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    setTimeout(() => {
                                                        document.getElementById('roles')?.focus();
                                                    }, 300);
                                                    Livewire.emit('savekaryawan');
                                                } else {
                                                    Swal.fire({
                                                        title: "Perubahan Dibatalkan",
                                                        text: "Anda membatalkan perubahan jabatan, periksa lagi jabatan anda.",
                                                        icon: "info",
                                                        confirmButtonColor: "#3085d6",
                                                        confirmButtonText: "OK"
                                                    });
                                                }
                                            });
                                        });
                                    });
                                </script>
                            </td>

                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="jabatan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Jabatan Umum</label>
                            </td>
                            <td class="relative">
                                <input id="umum" type="text" wire:model.live="umum"
                                    wire:focus="fetchSuggestions('umum', $event.target.value)"
                                    wire:input="fetchSuggestions('umum', $event.target.value)"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-700 focus:border-success-700 block w-full p-2.5"
                                    placeholder="Cari Jabatan..." wire:blur="hideSuggestions('umum')"
                                    autocomplete="off">

                                @if (!empty($suggestions['umum']))
                                    <ul
                                        class="absolute z-20 w-full bg-white border border-gray-300 rounded mt-1 max-h-60 overflow-auto">
                                        @foreach ($suggestions['umum'] as $tunjangan => $list)
                                            <li class="bg-gray-100 px-4 py-2 font-bold text-gray-600 uppercase">
                                                {{ ucfirst($tunjangan) }}</li>
                                            @foreach ($list as $suggestion)
                                                <li wire:click="selectSuggestion('umum', '{{ $suggestion }}')"
                                                    class="px-4 py-2 hover:bg-success-700 hover:text-white cursor-pointer transition duration-200">
                                                    {{ $suggestion }}
                                                </li>
                                            @endforeach
                                        @endforeach
                                    </ul>
                                @endif


                                @if ($fungsional === $umum && $fungsional !== null && $umum !== null)
                                    <span class="text-red-600 text-sm">Jabatan Fungsional dan Umum tidak boleh
                                        sama.</span>
                                @endif
                                <script>
                                    document.addEventListener('DOMContentLoaded', function() {
                                        Livewire.on('confirmUmumChange', () => {
                                            Swal.fire({
                                                title: "Perubahan Jabatan",
                                                text: "Jabatan Umum berubah, jangan lupa untuk mengelola hak akses agar tetap sesuai.",
                                                icon: "warning",
                                                showCancelButton: true,
                                                confirmButtonColor: "#3085d6",
                                                cancelButtonColor: "#d33",
                                                confirmButtonText: "Ya, lanjutkan!",
                                                cancelButtonText: "Batal"
                                            }).then((result) => {
                                                if (result.isConfirmed) {
                                                    setTimeout(() => {
                                                        document.getElementById('roles')?.focus();
                                                    }, 300);
                                                    Livewire.emit('savekaryawan');
                                                } else {
                                                    Swal.fire({
                                                        title: "Perubahan Dibatalkan",
                                                        text: "Anda membatalkan perubahan jabatan, periksa lagi jabatan anda.",
                                                        icon: "info",
                                                        confirmButtonColor: "#3085d6",
                                                        confirmButtonText: "OK"
                                                    });
                                                }
                                            });
                                        });
                                    });
                                </script>
                            </td>

                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="jenis" class="block mb-2 text-sm font-medium text-gray-900">
                                    Jenis <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <select id="jenis" wire:model.live="selectedJenisKaryawan"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5 ">
                                    <option value="">Pilih Jenis Pegawai</option>
                                    @foreach ($jeniskaryawan as $jenis)
                                        <option value="{{ $jenis->id }}">
                                            {{ $jenis->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('selectedJenisKaryawan')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="type_shift" class="block mb-2 text-sm font-medium text-gray-900">
                                    Shift <span class="text-sm text-red-500">*</span>
                                </label>
                            </td>
                            <td>
                                <div>
                                    <select id="type_shift" wire:model.live="typeShift"
                                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5 ">
                                        <option value="">Pilih Shift</option>
                                        <option value="1" {{ $typeShift == '1' ? 'selected' : '' }}>Shift
                                        </option>
                                        <option value="0" {{ $typeShift == '0' ? 'selected' : '' }}>Non Shift
                                        </option>
                                    </select>
                                </div>
                            </td>
                        </tr>
                        <tr wire:ignore>
                            <td class="w-1/3">
                                <label for="tmt" class="block mb-2 text-sm font-medium text-gray-900">TMT Gaji
                                    <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="date" id="tmt" wire:model.live="tmt"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Pilih tanggal">
                                @error('tmt')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr wire:ignore>
                            <td class="w-1/3">
                                <label for="tmt_masuk" class="block mb-2 text-sm font-medium text-gray-900">TMT Masuk
                                    <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="date" id="tmt_masuk" wire:model.live="tmt_masuk"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Pilih tanggal">
                                @error('tmt_masuk')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="masakerja" class="block mb-2 text-sm font-medium text-gray-900">
                                    Masa Kerja <span class="text-sm text-red-500">*</span>
                                </label>
                            </td>
                            <td>
                                <div class="flex items-center">
                                    <input type="text" id="masakerja" wire:model.live="masakerja"
                                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-l-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                        placeholder="Masa Kerja" readonly />
                                    <label for="masakerja"
                                        class="bg-gray-50 border border-gray-300 border-l-0 rounded-r-lg px-3 py-2.5 text-gray-900 text-sm ">
                                        {{ strtolower($jenisKaryawanNama) === 'kontrak' ? 'Bulan' : 'Tahun' }}
                                    </label>
                                </div>
                                @error('masakerja')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td>
                                <label for="golongan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Golongan <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <input type="text" id="golongan" wire:model.live="selectedGolonganNama"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Golongan akan terisi otomatis" readonly />
                                @error('selectedGolonganNama')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                                {{-- <span for="golongan"
                                    class="block mb-2 text-sm font-semibold text-gray-900 uppercase ">
                                    {{ $selectedGolonganNama ?? '-' }} </span> --}}
                            </td>
                        </tr>
                        @push('scripts')
                        
                            <script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    const tmtInput = document.querySelector("#tmt");
                                    const tmtMasukInput = document.querySelector("#tmt_masuk");

                                    // Flatpickr for TMT
                                    flatpickr("#tmt", {
                                        altInput: true,
                                        altFormat: "F j, Y",
                                        dateFormat: "Y-m-d",
                                        maxDate: "today",
                                        defaultDate: tmtInput.value || null,
                                        onChange: function(selectedDates) {
                                            if (selectedDates.length > 0) {
                                                calculateMasaKerja(selectedDates[0]);
                                            }
                                        }
                                    });

                                    // Flatpickr for TMT Masuk
                                    flatpickr("#tmt_masuk", {
                                        altInput: true,
                                        altFormat: "F j, Y",
                                        dateFormat: "Y-m-d",
                                        maxDate: "today",
                                        defaultDate: tmtMasukInput.value || null
                                    });

                                    function calculateMasaKerja(selectedDate) {
                                        const today = new Date();
                                        let years = today.getFullYear() - selectedDate.getFullYear();
                                        const monthDiff = today.getMonth() - selectedDate.getMonth();

                                        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < selectedDate.getDate())) {
                                            years--;
                                        }

                                        const masaKerjaInput = document.querySelector("#masakerja");
                                        masaKerjaInput.value = years;
                                        masaKerjaInput.dispatchEvent(new Event('input', {
                                            bubbles: true
                                        }));

                                        @this.call('selectGolongan');
                                    }

                                    // Optional: Trigger input if needed
                                    tmtInput.dispatchEvent(new Event('input', {
                                        bubbles: true
                                    }));
                                });
                            </script>
                        @endpush
                    </table>
                </x-card>

                <x-card title="Lain-Lain" class="mb-3">
                    <table class="w-full border-separate border-spacing-y-4">
                        <tr>
                            <td>
                                <label for="khusus" class="block mb-2 text-sm font-medium text-gray-900">
                                    Tunjangan Khusus <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <select id="khusus" wire:model.live="khusus"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5">
                                    <option value="{{ null }}">Pilih Tunjangan Khusus</option>
                                    @foreach ($filteredKhusus as $khus)
                                        <option value="{{ $khus->id }}">
                                            {{ $khus->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('khusus')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="pph" class="block mb-2 text-sm font-medium text-gray-900">
                                    Kategori PPH <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <select id="pph" wire:model.live="selectedPph"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5">
                                    <option value="">Pilih Kategori PPH</option>

                                    @foreach ($parentPphs as $parent)
                                        <optgroup label="{{ $parent->nama }}">
                                            @foreach ($childPphs->where('parent_id', $parent->id) as $child)
                                                <option value="{{ $child->id }}">{{ $child->nama }} -
                                                    ({{ $child->keterangan }})
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach

                                </select>
                                @error('selectedPph')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>
                        @php
                            $canEditHakAkses = auth()->user()?->can('hak-akses') || auth()->user()?->hasRole('Super Admin');
                        @endphp
                        <tr>
                            <td style="width: 40%">
                                <label for="roles" class="block mb-2 text-sm font-medium text-gray-900">
                                    Hak Akses <span class="text-sm text-red-500">*</span>
                                </label>
                            </td>
                            <td>
                                <div>
                                    <select id="roles" wire:model.live="selectedRoles"
                                        @disabled(!$canEditHakAkses)
                                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5 disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed">
                                        <option value="">Pilih Hak Akses</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}">
                                                {{ ucwords(str_replace('_', ' ', $role->name)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="role_opsional" class="block mb-2 text-sm font-medium text-gray-900">
                                    Hak Akses <span class="text-xs font-normal text-gray-500">(Opsional)</span>
                                </label>
                            </td>
                            <td>
                                <div>
                                    <select id="role_opsional" wire:model.live="selectedRoleOpsional"
                                        @disabled(!$canEditHakAkses)
                                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5 disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed">
                                        <option value="">Pilih Hak Akses Opsional</option>
                                        @foreach ($roles as $role)
                                            @if ((string) $role->id !== (string) $selectedRoles)
                                                <option value="{{ $role->id }}">
                                                    {{ ucwords(str_replace('_', ' ', $role->name)) }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                    @if (!$canEditHakAkses)
                                        <p class="mt-1 text-xs text-gray-500">Hak akses hanya dapat diubah oleh Admin / Kepegawaian.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td style="width: 40%">
                                <label for="roles" class="block mb-2 text-sm font-medium text-gray-900">
                                    Menanggung BPJS Ortu / Tambahan <span class="text-sm text-red-500">*</span></label>
                            </td>
                            <td>
                                <div>
                                    <input type="checkbox" wire:model.live="bpjsOrtu" id="bpjsOrtu"
                                        class="form-checkbox">
                                    <label for="bpjsOrtu" class="font-medium text-gray-900">Iya?</label>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td style="width: 40%">
                                <label for="sisa_cuti" class="block mb-2 text-sm font-medium text-gray-900">
                                    Sisa Cuti Tahunan (Tahun Berjalan)
                                </label>
                            </td>
                            <td>
                                <input type="number" id="sisa_cuti" wire:model.live="sisa_cuti"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Masukkan sisa cuti" min="0" step="1">
                                @error('sisa_cuti')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>

                        <tr>
                            <td style="width: 40%">
                                <label for="cuti_tambahan" class="block mb-2 text-sm font-medium text-gray-900">
                                    Cuti Tambahan
                                </label>
                            </td>
                            <td>
                                <input type="number" id="cuti_tambahan" wire:model.live="cuti_tambahan"
                                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-success-500 focus:border-success-500 block w-full p-2.5"
                                    placeholder="Masukkan jatah cuti tambahan" min="0" step="1">
                                @error('cuti_tambahan')
                                    <span class="text-sm text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </td>
                        </tr>

                    </table>
                </x-card>
            </div>
        </div>
        @php
            $isJabatanTerisi = !empty($jabatan);
            $isFungsionalTerisi = !empty($fungsional);
            $isUmumTerisi = !empty($umum);
            $minimalSatuTerisi = $isJabatanTerisi || $isFungsionalTerisi || $isUmumTerisi;

            // ✅ Hindari cast ke int, cukup pakai string trim & lowercase untuk aman
            $disableKarenaDuplikat =
                $isFungsionalTerisi && $isUmumTerisi && strtolower(trim($fungsional)) === strtolower(trim($umum));

            $disableKarenaKosong = !$minimalSatuTerisi;

            // ❌ Tidak boleh semua terisi
            $disableKarenaSemuaTerisi = $isJabatanTerisi && $isFungsionalTerisi && $isUmumTerisi;

            $disableButton = $disableKarenaDuplikat || $disableKarenaKosong || $disableKarenaSemuaTerisi;
        @endphp

        <div class="flex justify-end mb-3">
            @if ($disableKarenaKosong)
                <p class="text-md text-red-600 mt-1">Minimal salah satu dari jabatan, fungsional, atau umum harus
                    diisi.</p>
            @endif

            @if ($disableKarenaDuplikat)
                <p class="text-md text-red-600 mt-1">Fungsional dan Umum tidak boleh sama.</p>
            @endif

            @if ($disableKarenaSemuaTerisi)
                <p class="text-md text-red-600 mt-1">Hanya boleh mengisi salah dua: jabatan struktural, fungsional,
                    atau umum.</p>
            @endif
            @if ($user == null)
                <button type="button" wire:click="save()"
                    class="text-success-900 bg-success-100 hover:bg-success-600 hover:text-white font-medium rounded-lg text-sm px-5 py-2.5 me-2 mb-2 transition duration-200"
                    @if ($disableButton) disabled class="opacity-50 cursor-not-allowed" title="Jabatan tidak valid atau fungsional ganda tidak diizinkan" @endif>
                    <i class="fa-solid fa-paper-plane mr-2"></i> Simpan
                </button>
            @else
                <button type="button" id="confimAlertJabatan" wire:click="updateKaryawan()"
                    wire:loading.attr="disabled" wire:target="updateKaryawan"
                    class="text-success-900 bg-success-100 hover:bg-success-600 hover:text-white font-medium rounded-lg text-sm px-5 py-2.5 me-2 mb-2 transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                    @if ($disableButton) disabled title="Jabatan tidak valid atau fungsional ganda tidak diizinkan" @endif>

                    <i class="fa-solid fa-pen mr-2" wire:loading.remove wire:target="updateKaryawan"></i>

                    <i class="fa-solid fa-spinner fa-spin mr-2" wire:loading wire:target="updateKaryawan"></i>

                    <span wire:loading.remove wire:target="updateKaryawan">Edit</span>
                    <span wire:loading wire:target="updateKaryawan">Menyimpan...</span>
                </button>
            @endif
        </div>
    </form>
