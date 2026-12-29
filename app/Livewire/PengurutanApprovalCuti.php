<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\KategoriJabatan;
use App\Models\UnitKerja;
use App\Models\PengaturanAtasanCuti;
use App\Models\DetailPengaturanAtasanCuti;

class PengurutanApprovalCuti extends Component
{
    public $atasan = [];
    public $bawahan = [];
    public $aktif = true;
    public $editId = null;
    public $selectedIds = [];

    public function mount()
    {
        abort_unless(auth()->user()->can('view-kepegawaian'), 403);

        $this->resetForm();
    }

    protected function rules()
    {
        return [
            'atasan' => 'required|array|min:1',
            'atasan.*.jabatan_id' => 'required|exists:kategori_jabatans,id',
            'atasan.*.unit_id' => 'nullable|exists:unit_kerjas,id',

            'bawahan' => 'required|array|min:1',
            'bawahan.*.jabatan_id' => 'required|exists:kategori_jabatans,id',
            'bawahan.*.unit_id' => 'nullable|exists:unit_kerjas,id',

            'aktif' => 'boolean',
        ];
    }

    public function tambahAtasan()
    {
        $this->atasan[] = [
            'jabatan_id' => '',
            'unit_id' => '',
        ];
    }

    public function hapusAtasan($index)
    {
        unset($this->atasan[$index]);
        $this->atasan = array_values($this->atasan);

        if (empty($this->atasan)) {
            $this->tambahAtasan();
        }
    }

    public function tambahBawahan()
    {
        $this->bawahan[] = [
            'jabatan_id' => '',
            'unit_id' => '',
        ];
    }

    public function hapusBawahan($index)
    {
        unset($this->bawahan[$index]);
        $this->bawahan = array_values($this->bawahan);

        if (empty($this->bawahan)) {
            $this->tambahBawahan();
        }
    }

    public function simpan()
    {
        abort_unless(auth()->user()->can('view-kepegawaian'), 403);

        $this->validate();

        // Cegah kombinasi Atasan yang sama dalam satu kelompok.
        $kombinasiAtasan = [];

        foreach ($this->atasan as $index => $item) {
            $jabatanId = $item['jabatan_id'];
            $unitId = $item['unit_id'] ?: null;

            $key = $jabatanId . '-' . ($unitId ?? 'null');

            if (isset($kombinasiAtasan[$key])) {
                throw ValidationException::withMessages([
                    "atasan.$index.jabatan_id" =>
                        'Jabatan dan unit Atasan tidak boleh sama.',
                ]);
            }

            $kombinasiAtasan[$key] = true;
        }

        // Cegah kombinasi Bawahan yang sama.
        $kombinasiBawahan = [];

        foreach ($this->bawahan as $index => $item) {
            $jabatanId = $item['jabatan_id'];
            $unitId = $item['unit_id'] ?: null;

            $key = $jabatanId . '-' . ($unitId ?? 'null');

            if (isset($kombinasiBawahan[$key])) {
                throw ValidationException::withMessages([
                    "bawahan.$index.jabatan_id" =>
                        'Jabatan dan unit Bawahan tidak boleh sama.',
                ]);
            }

            $kombinasiBawahan[$key] = true;

            $query = DetailPengaturanAtasanCuti::where(
                'pemohon_jabatan_id',
                $jabatanId
            );

            if ($unitId === null) {
                $query->whereNull('pemohon_unit_id');
            } else {
                $query->where('pemohon_unit_id', $unitId);
            }

            if ($this->editId) {
                $query->where(
                    'pengaturan_atasan_cuti_id',
                    '!=',
                    $this->editId
                );
            }

            if ($query->exists()) {
                throw ValidationException::withMessages([
                    "bawahan.$index.jabatan_id" =>
                        'Jabatan dan unit Bawahan ini sudah memiliki pengaturan Atasan.',
                ]);
            }
        }

        DB::transaction(function () {
        if ($this->editId) {
            // Mode edit: perbarui kelompok yang dipilih.
            $pengaturan = PengaturanAtasanCuti::findOrFail(
                $this->editId
            );

            $pengaturan->update([
                'approver_jabatan_id' => null,
                'approver_unit_id' => null,
                'aktif' => $this->aktif,
            ]);

            $pengaturan->approvers()->delete();
            $pengaturan->bawahan()->delete();

            foreach ($this->atasan as $item) {
                $pengaturan->approvers()->create([
                    'approver_jabatan_id' => $item['jabatan_id'],
                    'approver_unit_id' => $item['unit_id'] ?: null,
                ]);
            }
       } else {
    // Mode tambah: cari kelompok dengan daftar Atasan yang sama.
    $kombinasiBaru = collect($this->atasan)
        ->map(fn ($item) => [
            'jabatan_id' => (int) $item['jabatan_id'],
            'unit_id' => $item['unit_id']
                ? (int) $item['unit_id']
                : null,
        ])
        ->sortBy(fn ($item) =>
            $item['jabatan_id'] . '-' . ($item['unit_id'] ?? 'null')
        )
        ->values()
        ->toArray();

    $pengaturan = PengaturanAtasanCuti::with('approvers')
        ->get()
        ->first(function ($aturan) use ($kombinasiBaru) {
            $kombinasiLama = $aturan->approvers
                ->map(fn ($item) => [
                    'jabatan_id' => (int) $item->approver_jabatan_id,
                    'unit_id' => $item->approver_unit_id !== null
                        ? (int) $item->approver_unit_id
                        : null,
                ]);

            // Gunakan kolom lama jika belum ada data Atasan di tabel baru.
            if (
                $kombinasiLama->isEmpty() &&
                $aturan->approver_jabatan_id !== null
            ) {
                $kombinasiLama = collect([[
                    'jabatan_id' => (int) $aturan->approver_jabatan_id,
                    'unit_id' => $aturan->approver_unit_id !== null
                        ? (int) $aturan->approver_unit_id
                        : null,
                ]]);
            }

            $kombinasiLama = $kombinasiLama
                ->sortBy(fn ($item) =>
                    $item['jabatan_id'] . '-' . ($item['unit_id'] ?? 'null')
                )
                ->values()
                ->toArray();

            return $kombinasiLama === $kombinasiBaru;
        });

    if (!$pengaturan) {
        $pengaturan = PengaturanAtasanCuti::create([
            'approver_jabatan_id' => null,
            'approver_unit_id' => null,
            'aktif' => $this->aktif,
        ]);

        foreach ($this->atasan as $item) {
            $pengaturan->approvers()->create([
                'approver_jabatan_id' => $item['jabatan_id'],
                'approver_unit_id' => $item['unit_id'] ?: null,
            ]);
        }
    } else {
        $pengaturan->update([
            'aktif' => $this->aktif,
        ]);

        // Pindahkan Atasan dari kolom lama ke tabel baru.
        if (
            $pengaturan->approvers->isEmpty() &&
            $pengaturan->approver_jabatan_id !== null
        ) {
            $pengaturan->approvers()->create([
                'approver_jabatan_id' => $pengaturan->approver_jabatan_id,
                'approver_unit_id' => $pengaturan->approver_unit_id,
            ]);

            $pengaturan->update([
                'approver_jabatan_id' => null,
                'approver_unit_id' => null,
            ]);
        }
    }
}

        // Tambahkan Bawahan ke kelompok yang ditemukan atau dibuat.
        foreach ($this->bawahan as $item) {
            $pengaturan->bawahan()->create([
                'pemohon_jabatan_id' => $item['jabatan_id'],
                'pemohon_unit_id' => $item['unit_id'] ?: null,
            ]);
        }
    });

        $pesan = $this->editId
            ? 'Pengaturan Atasan berhasil diperbarui!'
            : 'Pengaturan Atasan berhasil ditambahkan!';

        $this->resetForm();

        $this->dispatch(
            'swal:modal',
            icon: 'success',
            title: 'Berhasil!',
            text: $pesan
        );
    }

    public function edit($id)
    {
        $pengaturan = PengaturanAtasanCuti::with([
            'approvers',
            'bawahan',
        ])->findOrFail($id);

        $this->editId = $pengaturan->id;
        $this->aktif = (bool) $pengaturan->aktif;

        $this->atasan = $pengaturan->approvers
            ->map(function ($item) {
                return [
                    'jabatan_id' => $item->approver_jabatan_id,
                    'unit_id' => $item->approver_unit_id,
                ];
            })
            ->toArray();

        // Dukungan membaca konfigurasi Atasan lama.
        if (
            empty($this->atasan) &&
            $pengaturan->approver_jabatan_id
        ) {
            $this->atasan = [[
                'jabatan_id' => $pengaturan->approver_jabatan_id,
                'unit_id' => $pengaturan->approver_unit_id,
            ]];
        }

        if (empty($this->atasan)) {
            $this->atasan = [[
                'jabatan_id' => '',
                'unit_id' => '',
            ]];
        }

        $this->bawahan = $pengaturan->bawahan
            ->map(function ($item) {
                return [
                    'jabatan_id' => $item->pemohon_jabatan_id,
                    'unit_id' => $item->pemohon_unit_id,
                ];
            })
            ->toArray();

        if (empty($this->bawahan)) {
            $this->bawahan = [[
                'jabatan_id' => '',
                'unit_id' => '',
            ]];
        }
    }

    public function hapus($id)
    {
        abort_unless(auth()->user()->can('view-kepegawaian'), 403);

        PengaturanAtasanCuti::findOrFail($id)->delete();

        $this->selectedIds = [];

        $this->dispatch(
            'swal:modal',
            icon: 'success',
            title: 'Berhasil!',
            text: 'Pengaturan Atasan berhasil dihapus!'
        );
    }

    public function hapusTerpilih()
    {
        abort_unless(auth()->user()->can('view-kepegawaian'), 403);

        $ids = collect($this->selectedIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->dispatch(
                'swal:modal',
                icon: 'warning',
                title: 'Tidak Ada Data!',
                text: 'Pilih minimal satu pengaturan yang ingin dihapus.'
            );

            return;
        }

        $jumlah = $ids->count();

        DB::transaction(function () use ($ids) {
            PengaturanAtasanCuti::whereIn('id', $ids)->delete();
        });

        $this->selectedIds = [];

        $this->dispatch(
            'swal:modal',
            icon: 'success',
            title: 'Berhasil!',
            text: $jumlah . ' pengaturan berhasil dihapus!'
        );
    }

    public function pilihSemua($checked)
    {
        if ($checked) {
            $this->selectedIds = PengaturanAtasanCuti::pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    public function resetForm()
    {
        $this->editId = null;
        $this->aktif = true;

        $this->atasan = [[
            'jabatan_id' => '',
            'unit_id' => '',
        ]];

        $this->bawahan = [[
            'jabatan_id' => '',
            'unit_id' => '',
        ]];
    }

    public function render()
    {
        return view('livewire.pengurutan-approval-cuti', [
            'kategoriJabatans' => KategoriJabatan::orderBy('nama')->get(),

            'unitKerjas' => UnitKerja::orderBy('nama')->get(),

            'daftarApproval' => PengaturanAtasanCuti::with([
                'approverJabatan',
                'approverUnit',
                'approvers.approverJabatan',
                'approvers.approverUnit',
                'bawahan.pemohonJabatan',
                'bawahan.pemohonUnit',
            ])->orderBy('id')->get(),
        ]);
    }
}
