<div>
    <x-card title="{{ $judul }}">
        <p class="text-gray-600 mb-4">{{ $deskripsi }}</p>

        @if (session()->has('message'))
            <div class="bg-success-100 text-success-700 p-3 rounded mb-4">
                {{ session('message') }}
            </div>
        @endif

        @if ($tipe === 'cuti')
            @if ($userid !== null)
                <div class="mb-4">
                    <label for="userid" class="block text-sm font-medium text-gray-700">Karyawan</label>
                    <span>{{ $karyawans ? $karyawans->name : 'Karyawan tidak ditemukan' }}</span>
                    @error('userid')
                        <span class="text-red-500 text-sm">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <!-- Jenis Cuti -->
            <div class="mb-4">
                <label for="jenis_cuti" class="block text-sm font-medium text-gray-700">Jenis Cuti</label>
                <select wire:model.live="jenis_cuti_id" id="jenis_cuti"
                    class="mt-1 py-2 px-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                    <option value="">Pilih Jenis Cuti</option>
                    @foreach ($jenis_cutis as $cuti)
                        <option value="{{ $cuti->id }}">{{ $cuti->nama_cuti }}</option>
                    @endforeach
                </select>
                @error('jenis_cuti_id')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Kategori Cuti -->
            <div class="mb-4">
                <label for="kategori_cuti" class="block text-sm font-medium text-gray-700">Kategori Cuti</label>
                <select wire:model.live="kategori_cuti" id="kategori_cuti"
                    class="mt-1 py-2 px-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                    <option value="tahunan">Cuti Tahunan (Utama)</option>
                    <option value="tambahan">Cuti Tambahan</option>
                </select>
                @error('kategori_cuti')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Tanggal Mulai -->
            <div class="mb-4">
                <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" wire:model.live="tanggal_mulai"
                    class="mt-1 px-2 py-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                @error('tanggal_mulai')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Tanggal Selesai -->
            <div class="mb-4">
                <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700">Tanggal Selesai</label>
                <input type="date" id="tanggal_selesai" wire:model.live="tanggal_selesai"
                    class="mt-1 px-2 py-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                @error('tanggal_selesai')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>
        @elseif($tipe == 'ijin')
            <!-- Jenis Izin -->
            <div class="mb-4">
                <label for="jenis_izins" class="block text-sm font-medium text-gray-700">Jenis Izin</label>
                <select wire:model.live="jenis_izins_id" id="jenis_izins"
                    class="mt-1 py-2 px-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                    <option value="">Pilih Jenis Izin</option>
                    @foreach ($jenis_izins as $izin)
                        <option value="{{ $izin->id }}">{{ $izin->nama_izin }}</option>
                    @endforeach
                </select>
                @error('jenis_izins_id')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Tanggal Mulai -->
            <div class="mb-4">
                <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" wire:model.live="tanggal_mulai"
                    class="mt-1 px-2 py-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                @error('tanggal_mulai')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Tanggal Selesai -->
            <div class="mb-4">
                <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700">Tanggal Selesai</label>
                <input type="date" id="tanggal_selesai" wire:model.live="tanggal_selesai"
                    class="mt-1 px-2 py-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                @error('tanggal_selesai')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            {{-- Foto surat izin: tidak ditampilkan untuk izin pernikahan, opname, keluarga meninggal, istri melahirkan/persalinan, dan menghitankan anak --}}
            @if ($this->perluFotoIzin())
            <!-- Foto Surat Izin -->
            <div class="form-group mb-4" x-data="{ previewOpen: false }">
                <label for="bukti_izin" class="block text-sm font-medium text-gray-700">
                    Foto Surat Izin
                </label>

                <div class="flex items-center gap-3">
                    <input type="file" id="bukti_izin" wire:model="bukti_izin"
                        accept=".jpg,.jpeg,.png,.pdf"
                        class="form-control @error('bukti_izin') is-invalid @enderror w-full rounded-lg border border-gray-300 bg-white focus:ring-success-500 focus:border-success-500 p-2.5">

                    @if ($bukti_izin)
                        <button type="button" @click="previewOpen = true"
                            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold whitespace-nowrap">
                            Preview
                        </button>
                    @endif
                </div>

                @error('bukti_izin')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror

                @if ($bukti_izin)
                    <div x-show="previewOpen" x-cloak
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-60 p-4"
                        @click.self="previewOpen = false"
                        @keydown.escape.window="previewOpen = false">

                        <div class="bg-white rounded-lg p-4 max-w-3xl w-full">
                            <div class="flex justify-between items-center mb-3">
                                <h3 class="font-semibold text-gray-800">Preview Foto Surat Izin</h3>
                                <button type="button" @click="previewOpen = false"
                                    class="text-gray-500 hover:text-red-600 text-xl font-bold">
                                    &times;
                                </button>
                            </div>

                            <div class="flex justify-center">
                                @if (strtolower($bukti_izin->getClientOriginalExtension()) === 'pdf')
                                    <iframe
                                        src="{{ $bukti_izin->temporaryUrl() }}"
                                        class="w-full h-[70vh] rounded border"
                                        title="Preview Surat Izin PDF">
                                    </iframe>
                                @else
                                    <img src="{{ $bukti_izin->temporaryUrl() }}"
                                        alt="Preview Foto Surat Izin"
                                        class="max-h-[70vh] max-w-full object-contain rounded">
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            @endif
        @else
            <!-- Tanggal (Untuk Tukar Jadwal) -->
            <div class="mb-4">
                <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal</label>
                <input type="date" id="tanggal" wire:model.live="tanggal"
                    class="mt-1 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                @error('tanggal')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Pilih Shift -->
            @if ($shifts)
                <div class="mb-4">
                    <label for="shift" class="block text-sm font-medium text-gray-700">Pilih Shift</label>
                    <select wire:model.live="shift_id" id="shift"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400">
                        <option value="">Pilih Shift</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}">
                                {{ $shift->nama_shift }} ({{ $shift->jam_masuk }} - {{ $shift->jam_keluar }})
                            </option>
                        @endforeach
                    </select>
                    @error('shift_id')
                        <span class="text-red-500 text-sm">{{ $message }}</span>
                    @enderror
                </div>
            @endif
        @endif

        {{-- Foto surat cuti: tidak ditampilkan untuk cuti tahunan, melahirkan, keguguran, dan pernikahan --}}
        @if ($tipe === 'cuti' && $this->perluFotoCuti())
            <div class="form-group mb-4">
                <label for="bukti_cuti" class="block text-sm font-medium text-gray-700">Foto Surat Cuti</label>
                <input
                    type="file"
                    id="bukti_cuti"
                    wire:model="bukti_cuti"
                    accept=".jpg,.jpeg,.png,.pdf"
                    class="form-control @error('bukti_cuti') is-invalid @enderror w-full rounded-lg border border-gray-300 bg-white focus:ring-success-500 focus:border-success-500 p-2.5">

                @error('bukti_cuti')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <!-- Keterangan -->
        <div class="mb-4">
            <label for="keterangan" class="block text-sm font-medium text-gray-700">Keterangan</label>
            <textarea id="keterangan" wire:model.live="keterangan"
                class="mt-1 p-2 block w-full border-gray-300 rounded-md shadow-md focus:ring focus:ring-success-200 focus:border-success-400"
                rows="3"></textarea>
            @error('keterangan')
                <span class="text-red-500 text-sm">{{ $message }}</span>
            @enderror
        </div>

        <!-- Tombol Submit -->
        <div class="flex justify-end mb-3">
            <button type="button" wire:click="save"
                class="px-4 py-2 bg-success-500 text-white font-semibold rounded-md hover:bg-success-400 transition duration-300">
                Kirim Pengajuan
            </button>
        </div>
    </x-card>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('swal:modal', (data) => {
                Swal.fire({
                    icon: data.icon,
                    title: data.title,
                    text: data.text,
                    showConfirmButton: data.icon === 'success' ? false : true,
                    timer: data.icon === 'success' ? 1500 : null,
                }).then(() => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    }
                });
            });
        });
    </script>
</div>
