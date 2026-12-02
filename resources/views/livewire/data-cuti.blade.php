<div x-data="{ open: false }" class="relative">
    
    @if (session()->has('success'))
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    {{-- judul --}}
    <div class="flex justify-between py-2 mb-3">
        {{-- ganti2 judul sesuai route --}}
        <h1 class="text-2xl font-bold text-success-900">
            {{ $isRiwayatCuti ? 'Riwayat Cuti Karyawan' : 'Approval Cuti' }}
        </h1>
    </div>

    {{-- filter --}}
    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-3">
        <div class="flex flex-wrap gap-3 justify-center md:justify-start w-full">
            @if ($isRiwayatCuti)
                @php
                    $minDate = \Carbon\Carbon::createFromDate($tahun ?: now()->year, $bulan ?: now()->month, 1)->startOfMonth()->format('Y-m-d');
                    $maxDate = \Carbon\Carbon::createFromDate($tahun ?: now()->year, $bulan ?: now()->month, 1)->endOfMonth()->format('Y-m-d');
                @endphp
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="relative flex items-center" onclick="this.querySelector('input').showPicker()">
                        <input type="date" wire:model.live="tanggalMulaiFilter" min="{{ $minDate }}" max="{{ $tanggalSelesaiFilter ?: $maxDate }}" class="rounded-lg px-2 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600 w-full sm:w-auto cursor-pointer" title="Dari Tanggal">
                        @if($tanggalMulaiFilter)
                            <button wire:click.stop="$set('tanggalMulaiFilter', '')" class="ml-1 text-gray-400 hover:text-red-500" title="Clear"><i class="fa-solid fa-circle-xmark"></i></button>
                        @endif
                      </div>
                    <span class="text-gray-500 font-medium">S/D</span>
                    <div class="relative flex items-center" onclick="this.querySelector('input').showPicker()">
                        <input type="date" wire:model.live="tanggalSelesaiFilter" min="{{ $tanggalMulaiFilter ?: $minDate }}" max="{{ $maxDate }}" class="rounded-lg px-2 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600 w-full sm:w-auto cursor-pointer" title="Sampai Dengan Tanggal">
                        @if($tanggalSelesaiFilter)
                            <button wire:click.stop="$set('tanggalSelesaiFilter', '')" class="ml-1 text-gray-400 hover:text-red-500" title="Clear"><i class="fa-solid fa-circle-xmark"></i></button>
                        @endif
                    </div>
                </div>
                <select wire:model.live="bulan" x-on:change="
                    let y = $wire.tahun || new Date().getFullYear();
                    let m = $event.target.value;
                    let max = new Date(y, m, 0).getDate();
                    let d1 = $wire.tanggalMulaiFilter ? Math.min(parseInt($wire.tanggalMulaiFilter.split('-')[2]), max) : 1;
                    let d2 = $wire.tanggalSelesaiFilter ? Math.min(parseInt($wire.tanggalSelesaiFilter.split('-')[2]), max) : max;
                    $wire.set('tanggalMulaiFilter', `${y}-${String(m).padStart(2, '0')}-${String(d1).padStart(2, '0')}`);
                    $wire.set('tanggalSelesaiFilter', `${y}-${String(m).padStart(2, '0')}-${String(d2).padStart(2, '0')}`);"
                    class="rounded-lg px-4 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600 w-full sm:w-auto">
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}">
                            {{ \Carbon\Carbon::createFromDate(null, $m, 1)->locale('id')->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
                <select wire:model.live="tahun" x-on:change="
                    let y = $event.target.value;
                    let m = $wire.bulan || new Date().getMonth() + 1;
                    let max = new Date(y, m, 0).getDate();
                    let d1 = $wire.tanggalMulaiFilter ? Math.min(parseInt($wire.tanggalMulaiFilter.split('-')[2]), max) : 1;
                    let d2 = $wire.tanggalSelesaiFilter ? Math.min(parseInt($wire.tanggalSelesaiFilter.split('-')[2]), max) : max;
                    $wire.set('tanggalMulaiFilter', `${y}-${String(m).padStart(2, '0')}-${String(d1).padStart(2, '0')}`);
                    $wire.set('tanggalSelesaiFilter', `${y}-${String(m).padStart(2, '0')}-${String(d2).padStart(2, '0')}`);"
                    class="rounded-lg px-4 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600 w-full sm:w-auto">
                    @foreach (range(now()->year - 5, now()->year) as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            @endif
            <select wire:model.live="selectedUserAktif" class="rounded-lg px-2 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600">
                <option value="1">Aktif</option>
                <option value="0">Non Aktif</option>
            </select>
            
            <livewire:searchable-pillbox wire:model.live="selectedUnit" :options="$units" label-key="nama" placeholder="Cari Unit" />

            <select wire:model.live="selectedJenisKaryawan" class="rounded-lg px-2 py-2 border border-gray-300 focus:ring-2 focus:ring-success-600">
                <option value="">Semua Jenis Karyawan</option>
                @foreach ($jenisKaryawans as $item)
                    <option value="{{ $item->id }}">{{ $item->nama }}</option>
                @endforeach
            </select>
            
            <input type="text" wire:keyup="updateSearch($event.target.value)" placeholder="Cari..."
                class="w-full md:w-64 rounded-lg px-4 py-2 border border-gray-300 focus:outline-none focus:ring-2 focus:ring-success-600" />
            
            @if($isRiwayatCuti)
                <button wire:click="export({
                        bulan: {{ $bulan ?: now()->month }},
                        tahun: {{ $tahun ?: now()->year }},
                        @php
                            if ($selectedUnit) {
                                $unit = implode(', ', array_column($selectedUnit, 'nama'));
                                $unitId = $selectedUnit[0]['id'];
                            }
                        @endphp
                        unitId: '{{ $unitId ?? '' }}',
                        unit: '{{ $unit ?? '' }}',
                        jenis: '{{ $selectedJenisKaryawan }}',
                        keyword: '{{ $search }}',
                        mode: 'all',
                        selected: 'none'
                    })"
                    wire:loading.attr="disabled"
                    style="margin-left: auto;"
                    class="bg-success-100 text-success-900 hover:bg-success-600 hover:text-white transition font-bold py-2 px-4 rounded-lg flex items-center gap-2">
                    <i wire:loading.remove wire:target="export" class="fas fa-file-excel"></i>
                    <i wire:loading wire:target="export" class="fas fa-spinner fa-spin"></i>
                    
                    @if ($selectedUnit)
                        Export {{ $selectedUnit[0]['nama'] }}
                    @else
                        Export {{ \Carbon\Carbon::createFromDate($tahun ?: now()->year, $bulan ?: now()->month, 1)->locale('id')->translatedFormat('F Y') }}
                    @endif
                </button>
            @endif
        </div>
    </div>
    {{-- tampilan selain route /riwayatcuti --}}
    @if (!$isRiwayatCuti)
        <div class="relative overflow-x-auto shadow-md sm:rounded-lg">
            <table class="w-full text-sm text-center text-gray-700">
                <thead class="text-sm uppercase bg-success-400 text-success-900">
                    <tr>
                        <th class="px-6 py-3">No.</th>
                        <th class="px-6 py-3">Nama</th>
                        <th class="px-6 py-3">Jabatan</th>
                        <th class="px-6 py-3">Tanggal Mulai</th>
                        <th class="px-6 py-3">Tanggal Selesai</th>
                        <th class="px-6 py-3">Jumlah Hari</th>
                        <th class="px-6 py-3">Jenis Cuti</th>
                        <th class="px-6 py-3">Status</th>
                        @can('approval-cuti')
                        <th class="px-6 py-3">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $cuti)
                        <tr class="{{ $cuti->status_cuti_id == 2 ? 'bg-red-200' : 'odd:bg-success-50 even:bg-success-100' }} border-b border-success-300 hover:bg-success-300">
                            <td class="px-6 py-4 font-medium text-success-900">{{ $loop->iteration }}</td>
                            <td class="px-6 py-4">{{ $cuti->user->name ?? '-' }}</td>
                            <td class="px-6 py-4">{{ $cuti->user->kategorijabatan->nama ?? '-' }}</td>
                            <td class="px-6 py-4">{{ formatDate($cuti->tanggal_mulai) ?? '-' }}</td>
                            <td class="px-6 py-4">{{ formatDate($cuti->tanggal_selesai) ?? '-' }}</td>
                            <td class="px-6 py-4">{{ $cuti->jumlah_hari ?? '-' }} Hari</td>
                            <td class="px-6 py-4">{{ $cuti->jeniscuti->nama_cuti ?? '-' }}</td>
                            <td class="px-6 py-4 font-extrabold {{ $cuti->status_cuti_id == 1 ? 'text-success-900' : ($cuti->status_cuti_id == 2 ? 'text-red-900' : 'text-gray-900') }}">
                                {{ $cuti->statusCuti->nama_status ?? '-' }}
                            </td>
                            @can('approval-cuti')
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-2">
                                    @if ($cuti->status_cuti_id == 3 || ($isKepegawaian && $cuti->status_cuti_id == 4))
                                        <button onclick="confirmAlert('Setujui cuti?', 'Ya!', () => @this.call('approveCuti', {{ $cuti->id }}, {{ $cuti->user->id }}))"
                                            class="bg-success-600 text-white px-3 py-1 rounded-lg flex items-center gap-2"><i class="fa-solid fa-check"></i> Disetujui</button>
                                        <button onclick="confirmRejectWithReason('Tolak cuti?', 'Ya!', (reason) => @this.call('rejectCuti', {{ $cuti->id }}, {{ $cuti->user->id }}, reason))"
                                            class="bg-red-600 text-white px-3 py-1 rounded-lg flex items-center gap-2"><i class="fa-solid fa-xmark"></i> Ditolak</button>
                                    @else - @endif
                                </div>
                            </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center px-6 py-4">Tidak ada data Approval Cuti.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- pagination --}}
        <div class="mt-4 flex gap-2 justify-center items-center">
            @if ($users && $users->hasPages())
                @php
                    $totalPages = $users->lastPage();
                    $currentPage = $users->currentPage();
                    $range = 2; // Adjust to show more/less buttons
                @endphp
                <button wire:click="previousPage" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200" {{ $users->onFirstPage() ? 'disabled' : '' }}>&laquo; Prev</button>
                @if ($currentPage > $range + 1)
                    <button wire:click="gotoPage(1)" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200">1</button>
                    @if ($currentPage > $range + 2) <span class="px-2 py-1 text-gray-500">...</span> @endif
                @endif
                @for ($page = max(1, $currentPage - $range); $page <= min($totalPages, $currentPage + $range); $page++)
                    <button wire:click="gotoPage({{ $page }})" class="px-2 py-1 {{ $page == $currentPage ? 'bg-success-600 text-white' : 'bg-success-100 text-success-900 hover:bg-success-200' }} rounded-md text-sm">{{ $page }}</button>
                @endfor
                @if ($currentPage < $totalPages - $range)
                    @if ($currentPage < $totalPages - $range - 1) <span class="px-2 py-1 text-gray-500">...</span> @endif
                    <button wire:click="gotoPage({{ $totalPages }})" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200">{{ $totalPages }}</button>
                @endif
                <button wire:click="nextPage" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200" {{ !$users->hasMorePages() ? 'disabled' : '' }}>Next &raquo;</button>
            @endif
        </div>
    @else
    {{-- tampilan route /riwayatcuti --}}
        <div class="mb-2">
            {{-- data karyawan --}}
            <div class="relative overflow-x-auto shadow-md sm:rounded-lg border border-success-200">
                <table class="w-full text-sm text-center text-gray-700">
                    <thead class="text-sm uppercase bg-success-400 text-success-900">
                        <tr>
                            <th class="px-6 py-2">No</th>
                            <th class="px-6 py-2">Nama</th>
                            <th class="px-6 py-2">NIP</th>
                            <th class="px-6 py-2">Jabatan</th>
                            <th class="px-6 py-2">Unit</th>
                            <th class="px-6 py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatUsers as $user)
                            <tr class="border-b border-success-300 hover:bg-success-300 transition duration-150 cursor-pointer {{ $user->id == $selectedRiwayatUserId ? 'bg-success-300 font-bold' : 'odd:bg-success-50 even:bg-success-100' }}" 
                                wire:click="selectRiwayatUser({{ $user->id }}, '{{ addslashes($user->name) }}')">
                                <td class="px-6 py-3">{{ $riwayatUsers->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-3 text-success-900">{{ $user->name }}</td>
                                <td class="px-6 py-3">{{ $user->nip ?? '-' }}</td>
                                <td class="px-6 py-3">{{ $user->kategorijabatan->nama ?? '-' }}</td>
                                <td class="px-6 py-3">{{ $user->unitKerja->nama ?? '-' }}</td>
                                <td class="px-6 py-3">
                                    <button class="bg-success-600 hover:bg-success-700 text-white px-3 py-1.5 rounded-lg text-md transition">
                                        <i class="fa-solid fa-eye text-md"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            @php
                                $display = '';
                                if ($selectedJenisKaryawan) {
                                    $jenis = collect($jenisKaryawans)->firstWhere('id', $selectedJenisKaryawan);
                                    $display .= "Jenis Karyawan {$jenis->nama}";
                                }
                                if ($selectedUnit) {
                                    $unitNames = implode(', ', array_column($selectedUnit, 'nama'));
                                    $display .= ($display ? ' dengan ' : '') . "Unit {$unitNames}";
                                }
                                if ($search) {
                                    $display .= ($display ? ' dan ' : '') . "kata kunci '{$search}'";
                                }
                            @endphp
                            <tr><td colspan="6" class="text-center px-6 py-4">Tidak ada data cuti Karyawan {{ $display }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex gap-2 justify-center items-center">
                @if ($riwayatUsers && $riwayatUsers->hasPages())
                    @php
                        $totalPagesTop = $riwayatUsers->lastPage();
                        $currentPageTop = $riwayatUsers->currentPage();
                        $rangeTop = 2;
                    @endphp

                    <button wire:click="previousPage('usersPage')" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200" {{ $riwayatUsers->onFirstPage() ? 'disabled' : '' }}>&laquo; Prev</button>

                    @if ($currentPageTop > $rangeTop + 1)
                        <button wire:click="gotoPage(1, 'usersPage')" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200">1</button>
                        @if ($currentPageTop > $rangeTop + 2) <span class="px-2 py-1 text-gray-500">...</span> @endif
                    @endif

                    @for ($page = max(1, $currentPageTop - $rangeTop); $page <= min($totalPagesTop, $currentPageTop + $rangeTop); $page++)
                        <button wire:click="gotoPage({{ $page }}, 'usersPage')" class="px-2 py-1 {{ $page == $currentPageTop ? 'bg-success-600 text-white' : 'bg-success-100 text-success-900 hover:bg-success-200' }} rounded-md text-sm">{{ $page }}</button>
                    @endfor

                    @if ($currentPageTop < $totalPagesTop - $rangeTop)
                        @if ($currentPageTop < $totalPagesTop - $rangeTop - 1) <span class="px-2 py-1 text-gray-500">...</span> @endif
                        <button wire:click="gotoPage({{ $totalPagesTop }}, 'usersPage')" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200">{{ $totalPagesTop }}</button>
                    @endif

                    <button wire:click="nextPage('usersPage')" class="px-2 py-1 bg-success-100 text-success-900 rounded-md text-sm hover:bg-success-200" {{ !$riwayatUsers->hasMorePages() ? 'disabled' : '' }}>Next &raquo;</button>
                @endif
            </div>
        </div>
        {{-- riwayat cuti user selected --}}
        @if ($selectedRiwayatUserId)
            <div class="pt-6 rounded-lg px-2">
                <div class="flex justify-between items-center mb-1 gap-2">
                    <h2 class="text-xl font-bold text-success-900 bg-transparent px-4 py-2">
                        Riwayat Cuti: <span class="text-blue-700">{{ $selectedRiwayatUserName }}</span>
                    </h2>
                    @if ($selectedRiwayatUserId)
                        <button wire:click="export({
                                bulan: {{ $bulan ?: now()->month }},
                                tahun: {{ $tahun ?: now()->year }},
                                @php
                                    if ($selectedUnit) {
                                        $unit = implode(', ', array_column($selectedUnit, 'nama'));
                                        $unitId = $selectedUnit[0]['id'];
                                    }
                                @endphp
                                unitId: '{{ $unitId ?? '' }}',
                                unit: '{{ $unit ?? '' }}',
                                jenis: '{{ $selectedJenisKaryawan }}',
                                keyword: '{{ $search }}',
                                mode: 'user',
                                selected: '{{ $selectedRiwayatUserName }}'
                            })"
                            wire:loading.attr="disabled"
                            style="margin-left: auto;"
                            class="bg-success-100 text-success-900 hover:bg-success-600 hover:text-white transition font-bold py-2 px-4 rounded-lg flex items-center gap-2">
                            <i wire:loading.remove wire:target="export" class="fas fa-file-excel"></i>
                            <i wire:loading wire:target="export" class="fas fa-spinner fa-spin"></i>
                            Export {{ $selectedRiwayatUserName }}
                        </button>
                    @endif
                    <button wire:click="closeRiwayatUser" class="flex flex-row items-center bg-gray-50 xt-sm text-red-600 hover:text-gray-50 font-semibold px-3 py-1 border border-red-200 hover:bg-red-600 rounded-lg gap-4">
                        <i class="fa-solid fa-xmark text-xl"></i>
                    </button>
                </div>
                <div class="relative overflow-x-auto shadow-md sm:rounded-lg border border-gray-200">
                    <table class="w-full text-sm text-center text-gray-700">
                        <thead class="text-sm uppercase bg-success-400 text-success-900">
                            <tr>
                                <th class="px-2 py-3">No.</th>
                                <th class="px-2 py-3">Tgl Mulai</th>
                                <th class="px-2 py-3">Tgl Selesai</th>
                                <th class="px-2 py-3">Hari</th>
                                <th class="px-2 py-3">Jenis</th>
                                <th class="px-2 py-3">Status</th>
                                <th class="px-2 py-3">Lain2</th>
                                <th class="px-2 py-3">Riwayat Approval</th>
                                @if (auth()->user()->can('approval-cuti') || auth()->user()->hasRole('Super Admin') || auth()->user()->isKepegawaian())
                                    <th class="px-2 py-3">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayatCutiDetail as $cuti)
                                <tr class="{{ $cuti->status_cuti_id == 2 || strtolower($cuti->statusCuti->nama_status ?? '') == 'dibatalkan' ? 'bg-red-50' : 'bg-white' }} border-b hover:bg-gray-50 text-md">
                                    <td class="px-2 py-4 font-medium">{{ $riwayatCutiDetail->firstItem() + $loop->index }}</td>
                                    <td class="px-2 py-4">{{ \Carbon\Carbon::parse($cuti->tanggal_mulai)->locale('id')->translatedFormat('l, d F') ?? '-' }}</td>
                                    <td class="px-2 py-4">{{ \Carbon\Carbon::parse($cuti->tanggal_selesai)->locale('id')->translatedFormat('l, d F') ?? '-' }}</td>
                                    <td class="px-2 py-4">{{ $cuti->jumlah_hari ?? '-' }} Hari</td>
                                    <td class="px-2 py-4">{{ $cuti->jeniscuti->nama_cuti ?? '-' }}</td>
                                    <td class="px-2 py-4 font-bold {{ $cuti->status_cuti_id == 1 ? 'text-success-600' : ($cuti->status_cuti_id == 2 || strtolower($cuti->statusCuti->nama_status ?? '') == 'dibatalkan' ? 'text-red-600' : 'text-yellow-600') }}">
                                        {{ $cuti->statusCuti->nama_status ?? '-' }}
                                    </td>
                                    @php
                                        $approvals = \App\Models\RiwayatApproval::with('approver')->where('cuti_id', $cuti->id)->orderBy('approve_at', 'asc')->get();
                                    @endphp
                                    <td class="px-2 py-4 text-left">
                                        <div class="mb-1 last:mb-0 pb-1 last:border-0 ">
                                            <span class="font-semibold">Tgl Pengajuan:</span><br>
                                            <span>{{ \Carbon\Carbon::parse($cuti->created_at)->locale('id')->translatedFormat('l, d F') ?? '-' }}</span><br>
                                        </div>
                                        <div>
                                            <span class="font-semibold">Keterangan:</span><br>
                                            <span>{{ $cuti->keterangan ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-2 py-4 text-left text-xs bg-gray-50">
                                        @forelse($approvals as $approval)
                                            <div class="mb-1 last:mb-0 border-b border-gray-500 pb-1 last:border-0">
                                                <span class="font-bold text-gray-900">{{ $approval->approver->name ?? 'Unknown' }}</span>
                                                <span class="text-blue-700">( {{ $approval->approver->roles->pluck('name')->first() }} )</span><br>
                                                <span class="px-2 py-0.5 rounded text-[10px] uppercase font-bold {{ str_contains($approval->status_approval, 'ditolak') || str_contains($approval->status_approval, 'dibatalkan') ? 'bg-red-700 text-red-200' : (str_contains($approval->status_approval, 'disetujui_intermediate') ? 'bg-yellow-400 text-yellow-800' : 'bg-success-700 text-success-200') }} ">
                                                    {{ str_replace('_', ' ', $approval->status_approval) }}
                                                </span>
                                                <span class="text-red-600 block">{{ ($approval->catatan) ? 'Catatan: '.$approval->catatan : ''}}</span>
                                                <span class="text-gray-500">{{ \Carbon\Carbon::parse($approval->approve_at)->locale('id')->translatedFormat('l, d F H:i') }}</span>
                                            </div>
                                        @empty
                                            <span class="text-gray-500 italic">Belum ada riwayat approval.</span>
                                        @endforelse
                                    </td>
                                    @if (auth()->user()->can('approval-cuti') || auth()->user()->hasRole('Super Admin') || auth()->user()->isKepegawaian())
                                        <td class="px-2 py-4 text-center">
                                            <div class="flex justify-center items-center gap-2">
                                                {{-- Tombol Batalkan yang sudah ada tetap dipertahankan --}}
                                                @can('approval-cuti')
                                                    @if ($cuti->status_cuti_id == 1 || $cuti->status_cuti_id == 3 || $cuti->status_cuti_id == 4)
                                                        <button
                                                            type="button"
                                                            onclick="confirmCancelWithReason('Batalkan cuti atas nama {{ addslashes($selectedRiwayatUserName) }}?', 'Ya, Batalkan!', (reason) => @this.call('batalkanCuti', {{ $cuti->id }}, reason))"
                                                            class="bg-red-600 hover:bg-red-700 text-white text-xs font-semibold px-2.5 py-1.5 rounded-md inline-flex items-center gap-1 shadow transition"
                                                            title="Batalkan Cuti">
                                                            <i class="fa-solid fa-ban"></i> Batalkan
                                                        </button>
                                                    @endif
                                                @endcan

                                                {{-- Hapus hanya untuk Super Admin dan Kepegawaian --}}
                                                @if (auth()->user()->hasRole('Super Admin') || auth()->user()->isKepegawaian())
                                                    <button
                                                        type="button"
                                                        wire:click="hapusCuti({{ $cuti->id }})"
                                                        wire:confirm="Yakin ingin menghapus riwayat pengajuan cuti atas nama {{ $selectedRiwayatUserName }}? Pengajuan dan riwayat approval akan dihapus. Cuti yang sudah disetujui harus dibatalkan terlebih dahulu."
                                                        wire:loading.attr="disabled"
                                                        wire:target="hapusCuti"
                                                        class="bg-red-700 hover:bg-red-800 text-white text-xs font-semibold px-2.5 py-1.5 rounded-md inline-flex items-center gap-1 shadow transition">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ (auth()->user()->can('approval-cuti') || auth()->user()->hasRole('Super Admin') || auth()->user()->isKepegawaian()) ? 9 : 8 }}"
                                        class="text-center bg-gray-50 px-2 py-6 text-gray-500">
                                        Tidak ada riwayat cuti untuk
                                        <span class="font-bold text-blue-700">{{ $selectedRiwayatUserName }}</span>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{-- pagination --}}
                <div class="mt-3 mb-6 flex gap-2 justify-center items-center">
                    @if ($riwayatCutiDetail && $riwayatCutiDetail->hasPages())
                        @php
                            $totalPagesBot = $riwayatCutiDetail->lastPage();
                            $currentPageBot = $riwayatCutiDetail->currentPage();
                            $rangeBot = 2;
                        @endphp
                        <button wire:click="previousPage('detailsPage')" class="px-2 py-1 bg-gray-200 text-gray-700 rounded-md text-sm hover:bg-gray-300" {{ $riwayatCutiDetail->onFirstPage() ? 'disabled' : '' }}>&laquo; Prev</button>
                        @if ($currentPageBot > $rangeBot + 1)
                            <button wire:click="gotoPage(1, 'detailsPage')" class="px-2 py-1 bg-gray-200 text-gray-700 rounded-md text-sm hover:bg-gray-300">1</button>
                            @if ($currentPageBot > $rangeBot + 2) <span class="px-2 py-1 text-gray-500">...</span> @endif
                        @endif
                        @for ($page = max(1, $currentPageBot - $rangeBot); $page <= min($totalPagesBot, $currentPageBot + $rangeBot); $page++)
                            <button wire:click="gotoPage({{ $page }}, 'detailsPage')" class="px-2 py-1 {{ $page == $currentPageBot ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' }} rounded-md text-sm">{{ $page }}</button>
                        @endfor
                        @if ($currentPageBot < $totalPagesBot - $rangeBot)
                            @if ($currentPageBot < $totalPagesBot - $rangeBot - 1) <span class="px-2 py-1 text-gray-500">...</span> @endif
                            <button wire:click="gotoPage({{ $totalPagesBot }}, 'detailsPage')" class="px-2 py-1 bg-gray-200 text-gray-700 rounded-md text-sm hover:bg-gray-300">{{ $totalPagesBot }}</button>
                        @endif
                        <button wire:click="nextPage('detailsPage')" class="px-2 py-1 bg-gray-200 text-gray-700 rounded-md text-sm hover:bg-gray-300" {{ !$riwayatCutiDetail->hasMorePages() ? 'disabled' : '' }}>Next &raquo;</button>
                    @endif
                </div>
            </div>
        @else
            <div class="mt-6 p-8 border-2 border-dashed border-gray-400 rounded-xl text-center bg-gray-50">
                <h3 class="text-lg font-medium text-gray-500">Tekan "Detail" di atas untuk melihat detail riwayat cuti.</h3>
            </div>
        @endif
    @endif

    <script>
        window.confirmCancelWithReason = function(message, confirmButtonText, callback) {
            if (typeof Swal === 'undefined') {
                if (confirm(message || "Apakah Anda yakin ingin membatalkan cuti ini?")) {
                    let reason = prompt("Masukkan alasan pembatalan cuti:");
                    if (reason) callback(reason);
                }
                return;
            }

            Swal.fire({
                title: "Batalkan Pengajuan Cuti?",
                text: message || "Masukkan alasan pembatalan cuti:",
                input: "textarea",
                inputPlaceholder: "Tulis alasan pembatalan di sini (misal: Urgensi pekerjaan)...",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#6b7280",
                confirmButtonText: confirmButtonText || "Ya, Batalkan Cuti!",
                cancelButtonText: "Kembali",
                inputValidator: (value) => {
                    if (!value || !value.trim()) {
                        return "Alasan pembatalan wajib diisi!";
                    }
                },
            }).then((result) => {
                if (result.isConfirmed) {
                    if (typeof callback === "function") {
                        callback(result.value);
                    }
                }
            });
        };
    </script>
</div>