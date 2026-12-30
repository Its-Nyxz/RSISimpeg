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
    public $approver_jabatan_id = '';
    public $approver_unit_id = '';

    public $bawahan = [];

    public $aktif = true;
    public $editId = null;

    public $selectedIds = [];

    public function mount()
    {
        abort_unless(
            auth()->user()->can('view-kepegawaian'),
            403
        );

        $this->bawahan = [
            ['jabatan_id' => '', 'unit_id' => '']
        ];
    }

    protected function rules()
    {
        return [
            'approver_jabatan_id' => 'required|exists:kategori_jabatans,id',
            'approver_unit_id' => 'nullable|exists:unit_kerjas,id',

            'bawahan' => 'required|array|min:1',
            'bawahan.*.jabatan_id' => 'required|exists:kategori_jabatans,id',
            'bawahan.*.unit_id' => 'nullable|exists:unit_kerjas,id',

            'aktif' => 'boolean',
        ];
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

        if (count($this->bawahan) === 0) {
            $this->tambahBawahan();
        }
    }

    public function simpan()
    {
        abort_unless(
            auth()->user()->can('view-kepegawaian'),
            403
        );

        $this->validate();

        $kombinasi = [];

        foreach ($this->bawahan as $index => $item) {
            $jabatanId = $item['jabatan_id'];
            $unitId = $item['unit_id'] ?: null;

            $key = $jabatanId . '-' . ($unitId ?? 'null');

            if (isset($kombinasi[$key])) {
                throw ValidationException::withMessages([
                    "bawahan.$index.jabatan_id" =>
                        'Jabatan dan unit bawahan tidak boleh sama.'
                ]);
            }

            $kombinasi[$key] = true;

            $query = DetailPengaturanAtasanCuti::where(
                'pemohon_jabatan_id',
                $jabatanId
            );

            if ($unitId) {
                $query->where('pemohon_unit_id', $unitId);
            } else {
                $query->whereNull('pemohon_unit_id');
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
                        'Jabatan dan unit ini sudah memiliki pengaturan atasan.'
                ]);
            }
        }

        DB::transaction(function () {
            $dataAtasan = [
                'approver_jabatan_id' => $this->approver_jabatan_id,
                'approver_unit_id' => $this->approver_unit_id ?: null,
                'aktif' => $this->aktif,
            ];

            if ($this->editId) {
                $pengaturan = PengaturanAtasanCuti::findOrFail(
                    $this->editId
                );

                $pengaturan->update($dataAtasan);
            } else {
                $pengaturan = PengaturanAtasanCuti::create(
                    $dataAtasan
                );
            }

            // Sinkronkan seluruh daftar bawahan.
            // Bawahan lama yang dihapus dari form juga akan terhapus.
            $pengaturan->bawahan()->delete();

            foreach ($this->bawahan as $item) {
                $pengaturan->bawahan()->create([
                    'pemohon_jabatan_id' => $item['jabatan_id'],
                    'pemohon_unit_id' => $item['unit_id'] ?: null,
                ]);
            }
        });

$pesan = $this->editId
    ? 'Pengaturan atasan berhasil diperbarui!'
    : 'Pengaturan atasan berhasil ditambahkan!';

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
        $pengaturan = PengaturanAtasanCuti::with('bawahan')
            ->findOrFail($id);

        $this->editId = $pengaturan->id;

        $this->approver_jabatan_id =
            $pengaturan->approver_jabatan_id;

        $this->approver_unit_id =
            $pengaturan->approver_unit_id;

        $this->aktif = $pengaturan->aktif;

        $this->bawahan = $pengaturan->bawahan
            ->map(function ($item) {
                return [
                    'jabatan_id' => $item->pemohon_jabatan_id,
                    'unit_id' => $item->pemohon_unit_id,
                ];
            })
            ->toArray();

        if (empty($this->bawahan)) {
            $this->bawahan = [
                ['jabatan_id' => '', 'unit_id' => '']
            ];
        }
    }

    public function hapus($id)
    {
        abort_unless(
            auth()->user()->can('view-kepegawaian'),
            403
        );

        PengaturanAtasanCuti::findOrFail($id)->delete();

        $this->selectedIds = [];

$this->dispatch(
    'swal:modal',
    icon: 'success',
    title: 'Berhasil!',
    text: 'Pengaturan atasan berhasil dihapus!'
);
    }

    public function hapusTerpilih()
    {
        abort_unless(
            auth()->user()->can('view-kepegawaian'),
            403
        );

        $ids = collect($this->selectedIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
$this->dispatch(
    'swal:modal',
    icon: 'success',
    title: 'Berhasil!',
    text: $jumlah . ' kelompok pengaturan berhasil dihapus!'
);

            return;
        }

        DB::transaction(function () use ($ids) {
            PengaturanAtasanCuti::whereIn('id', $ids)->delete();
        });

        $jumlah = $ids->count();

        $this->selectedIds = [];

        session()->flash(
            'success',
            $jumlah . ' kelompok pengaturan berhasil dihapus.'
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
        $this->reset([
            'approver_jabatan_id',
            'approver_unit_id',
            'editId',
        ]);

        $this->bawahan = [
            ['jabatan_id' => '', 'unit_id' => '']
        ];

        $this->aktif = true;
    }

    public function render()
    {
        return view('livewire.pengurutan-approval-cuti', [
            'kategoriJabatans' => KategoriJabatan::orderBy('nama')->get(),

            'unitKerjas' => UnitKerja::orderBy('nama')->get(),

            'daftarApproval' => PengaturanAtasanCuti::with([
                'approverJabatan',
                'approverUnit',
                'bawahan.pemohonJabatan',
                'bawahan.pemohonUnit',
            ])
                ->orderBy('approver_jabatan_id')
                ->get(),
        ]);
    }
}
