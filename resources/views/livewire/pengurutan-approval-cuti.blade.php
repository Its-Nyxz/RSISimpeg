<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-success-900">
            Pengaturan Atasan Approval Cuti
        </h1>
        <p class="mt-2 text-gray-600">
            Atur satu atau lebih atasan untuk beberapa jabatan dan unit kerja bawahan.
        </p>
    </div>

    {{-- NOTIFIKASI --}}

    @if (session()->has('error'))
        <div class="rounded-lg bg-red-100 p-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- FORM --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-md">

        <h2 class="mb-4 text-lg font-semibold">
            {{ $editId ? 'Edit Pengaturan Atasan' : 'Tambah Pengaturan Atasan' }}
        </h2>

        <form wire:submit.prevent="simpan" class="space-y-6">

    {{-- ATASAN --}}
    <div>
        <div class="mb-3">
            <h3 class="font-semibold text-gray-800">
                Daftar Jabatan dan Unit Kerja Atasan
            </h3>
            <p class="text-sm text-gray-500">
                Tambahkan satu atau lebih jabatan dan unit kerja Atasan.
            </p>
        </div>

        @foreach ($atasan as $index => $item)
            <div wire:key="atasan-{{ $index }}"
                class="mb-3 rounded-xl border border-green-200 bg-green-50/50 p-5">

                <div class="mb-3 flex items-center justify-between">
                    <span class="font-medium text-gray-700">
                        Atasan {{ $index + 1 }}
                    </span>

                    @if (count($atasan) > 1)
                        <button type="button"
                            wire:click="hapusAtasan({{ $index }})"
                            class="text-sm text-red-600 hover:underline">
                            Hapus
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Jabatan Atasan
                        </label>

                        <select
                            wire:model="atasan.{{ $index }}.jabatan_id"
                            class="w-full rounded-lg border border-gray-800 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition focus:border-green-600 focus:ring-2 focus:ring-green-200 focus:outline-none">
                            <option value="">Pilih Jabatan Atasan</option>

                            @foreach ($kategoriJabatans as $jabatan)
                                <option value="{{ $jabatan->id }}">
                                    {{ $jabatan->nama }}
                                    ({{ ucfirst($jabatan->tunjangan ?? '-') }})
                                </option>
                            @endforeach
                        </select>

                        @error("atasan.$index.jabatan_id")
                            <span class="text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Unit Kerja Atasan
                        </label>

                        <select
                            wire:model="atasan.{{ $index }}.unit_id"
                            class="w-full rounded-lg border border-gray-800 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition focus:border-green-600 focus:ring-2 focus:ring-green-200 focus:outline-none">
                            <option value="">Semua Unit</option>

                            @foreach ($unitKerjas as $unit)
                                <option value="{{ $unit->id }}">
                                    {{ $unit->nama }}
                                </option>
                            @endforeach
                        </select>

                        @error("atasan.$index.unit_id")
                            <span class="text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        @endforeach

        {{-- TOMBOL TAMBAH ATASAN DI BAWAH CARD --}}
        <div class="mt-3 flex justify-end">
            <button type="button"
                wire:click="tambahAtasan"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                + Tambah Atasan
            </button>
        </div>
    </div>
    {{-- BAWAHAN --}}
    <div>
        <div class="mb-3">
            <h3 class="font-semibold text-gray-800">
                Daftar Jabatan dan Unit Kerja Bawahan
            </h3>
            <p class="text-sm text-gray-500">
                Tambahkan semua posisi yang disetujui oleh atasan tersebut.
            </p>
        </div>

        @foreach ($bawahan as $index => $item)
            <div wire:key="bawahan-{{ $index }}"
                class="mb-3 rounded-xl border border-green-200 bg-green-50/50 p-5">

                <div class="mb-3 flex items-center justify-between">
                    <span class="font-medium text-gray-700">
                        Bawahan {{ $index + 1 }}
                    </span>

                    @if (count($bawahan) > 1)
                        <button type="button"
                            wire:click="hapusBawahan({{ $index }})"
                            class="text-sm text-red-600 hover:underline">
                            Hapus
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Jabatan Pegawai
                        </label>

                        <select
                            wire:model="bawahan.{{ $index }}.jabatan_id"
                            class="w-full rounded-lg border border-gray-800 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition focus:border-green-600 focus:ring-2 focus:ring-green-200 focus:outline-none">
                            <option value="">Pilih Jabatan</option>

                            @foreach ($kategoriJabatans as $jabatan)
                                <option value="{{ $jabatan->id }}">
                                    {{ $jabatan->nama }}
                                    ({{ ucfirst($jabatan->tunjangan ?? '-') }})
                                </option>
                            @endforeach
                        </select>

                        @error("bawahan.$index.jabatan_id")
                            <span class="text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Unit Kerja Pegawai
                        </label>

                        <select
                            wire:model="bawahan.{{ $index }}.unit_id"
                            class="w-full rounded-lg border border-gray-800 bg-white px-3 py-2 text-sm text-gray-700 shadow-sm transition focus:border-green-600 focus:ring-2 focus:ring-green-200 focus:outline-none">
                            <option value="">Semua Unit</option>

                            @foreach ($unitKerjas as $unit)
                                <option value="{{ $unit->id }}">
                                    {{ $unit->nama }}
                                </option>
                            @endforeach
                        </select>

                        @error("bawahan.$index.unit_id")
                            <span class="text-sm text-red-600">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        @endforeach

        {{-- TOMBOL TAMBAH BAWAHAN DI BAWAH CARD --}}
        <div class="mt-3 flex justify-end">
            <button type="button"
                wire:click="tambahBawahan"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                + Tambah Bawahan
            </button>
        </div>
    </div>

            {{-- STATUS --}}
            <div class="flex items-center gap-2">
                <input type="checkbox"
                    wire:model="aktif"
                    id="aktif"
                    class="rounded border-gray-300">

                <label for="aktif" class="text-sm font-medium">
                    Pengaturan atasan aktif
                </label>
            </div>

            {{-- TOMBOL FORM --}}
            <div class="flex flex-wrap gap-2">
                <button type="submit"
                    class="rounded-lg bg-green-700 px-5 py-2 text-white hover:bg-green-800">
                    {{ $editId ? 'Simpan Perubahan' : 'Simpan Pengaturan' }}
                </button>

                @if ($editId)
                    <button type="button"
                        wire:click="resetForm"
                        class="rounded-lg bg-gray-200 px-5 py-2 text-gray-700">
                        Batal Edit
                    </button>
                @endif
            </div>

        </form>
    </div>

    {{-- DAFTAR PENGATURAN --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-md">

        <div class="border-b p-5">
            <h2 class="text-lg font-semibold">
                Daftar Atasan Approval Cuti
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Pilih satu atau beberapa kelompok untuk dihapus sekaligus.
            </p>
        </div>

        {{-- AKSI PILIH BEBERAPA --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b p-4">

            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox"
                    wire:change="pilihSemua($event.target.checked)"
                    @checked(
                        $daftarApproval->isNotEmpty() &&
                        count($selectedIds) === $daftarApproval->count()
                    )
                    class="rounded border-gray-300">

                Pilih Semua
            </label>

<button type="button"
    x-on:click="
        Swal.fire({
            icon: 'warning',
            title: 'Apakah Anda yakin?',
            text: 'Ingin menghapus semua kelompok yang dipilih beserta seluruh bawahannya?',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {
                $wire.hapusTerpilih();
            }
        })
    "
    @disabled(count($selectedIds) === 0)
    class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50">
    Hapus yang Dipilih ({{ count($selectedIds) }})
</button>
        </div>

        {{-- TABEL KELOMPOK --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">

                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3">Pilih</th>
                        <th class="p-3">Atasan</th>
                        <th class="p-3">Daftar Bawahan</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($daftarApproval as $approval)
                        <tr wire:key="approval-{{ $approval->id }}"
                            class="border-b align-top">

                            <td class="p-3">
                                <input type="checkbox"
                                    wire:model="selectedIds"
                                    value="{{ $approval->id }}"
                                    class="rounded border-gray-300">
                            </td>



<td class="p-3">
    @if ($approval->approvers->isNotEmpty())
        <div class="space-y-2">
            @foreach ($approval->approvers as $approver)
                <div>
                    <div class="font-semibold">
                        {{ $approver->approverJabatan?->nama ?? '-' }}
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $approver->approverUnit?->nama ?? 'Semua Unit' }}
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="font-semibold">
            {{ $approval->approverJabatan?->nama ?? '-' }}
        </div>
        <div class="text-gray-500">
            {{ $approval->approverUnit?->nama ?? 'Semua Unit' }}
        </div>
    @endif
</td>


                            <td class="p-3">
                                <ul class="space-y-2">
                                    @foreach ($approval->bawahan as $item)
                                        <li>
                                            <div class="font-medium">
                                                {{ $item->pemohonJabatan?->nama ?? '-' }}
                                            </div>
                                            <div class="text-gray-500">
                                                {{ $item->pemohonUnit?->nama ?? 'Semua Unit' }}
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>

                            <td class="p-3">
                                @if ($approval->aktif)
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-green-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                        <td class="p-3">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="edit({{ $approval->id }})"
                                    x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                                    title="Edit pengaturan"
                                    class="rounded-lg bg-blue-50 p-2 text-blue-600 transition hover:bg-blue-100">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>

                                <button
                                    type="button"
                                    x-on:click="
                                        Swal.fire({
                                            icon: 'warning',
                                            title: 'Apakah Anda yakin?',
                                            text: 'Ingin menghapus data ini?',
                                            showCancelButton: true,
                                            confirmButtonText: 'Ya, Hapus!',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: '#3085d6',
                                            cancelButtonColor: '#d33'
                                        }).then((result) => {
                                            if (result.isConfirmed) {
                                                $wire.hapus({{ $approval->id }});
                                            }
                                        })
                                    "
                                    title="Hapus pengaturan"
                                    class="rounded-lg bg-red-50 p-2 text-red-600 transition hover:bg-red-100">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"
                                class="p-6 text-center text-gray-500">
                                Belum ada pengaturan atasan approval.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>
    </div>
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
            });
        });
    });
</script>
</div>
