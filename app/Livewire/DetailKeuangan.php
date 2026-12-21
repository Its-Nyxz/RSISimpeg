<?php

namespace App\Livewire;

use Carbon\Carbon;
use App\Models\User;
use Livewire\Component;
use App\Models\Potongan;
use App\Models\GajiBruto;
use App\Models\UnitKerja;
use App\Models\MasterPotongan;
use Illuminate\Support\Facades\DB;

class DetailKeuangan extends Component
{
    public $user;
    public $gajiBruto;
    public $isKaryawanTetap;
    public $bulan, $tahun;
    public $dynamicPotongans = [];

    // State modal Split Unit Tukin (rotasi unit dalam satu bulan)
    public bool $showSplitModal = false;
    public array $splitSegments = [];
    public $splitPendapatanRs = 0;
    public $splitKpi = 0;
    public $splitPotonganTukin = 0;
    public $splitKeterangan = '';
    public array $unitOptions = [];

    public function mount(User $user)
    {
        $this->user = $user;
        $this->bulan = now()->month;
        $this->tahun = now()->year;
        $this->unitOptions = UnitKerja::orderBy('nama')->pluck('nama')->values()->toArray();
        $this->loadData();
    }

    public function updatedBulan()
    {
        $this->loadData();
    }
    public function updatedTahun()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $this->gajiBruto = GajiBruto::with('potongan')
            ->where('user_id', $this->user->id)
            ->where('tahun_penggajian', $this->tahun)
            ->where('bulan_penggajian', $this->bulan)
            ->first();

        $masterPotongans = MasterPotongan::orderBy('id')->get();
        $potonganList = collect();

        if ($this->gajiBruto) {
            $potonganList = Potongan::with('masterPotongan')
                ->where('bruto_id', $this->gajiBruto->id)
                ->get()
                ->keyBy('master_potongan_id');
        }

        // Buat urutan tetap sesuai master
        // 1. Definisikan urutan manual berdasarkan SLUG (atau field pengidentifikasi unik lainnya)
        // $urutanManual = [
        //     'simpanan-wajib',
        //     'simpanan-pokok',
        //     'ibi',
        //     'idi',
        //     'ppni',
        //     'pinjaman-koperasi',
        //     'obat',
        //     'angsuran-bank',
        //     'angsuran-perum',
        //     'dansos-karyawan',
        //     'dplk',
        //     'bpjs-tenaga-kerja',
        //     'bpjs-kesehatan',
        //     'rekonsiliasi-bpjs-kesehatan',
        //     'bpjs-kesehatan-ortutambahan',
        //     'pph21',
        //     'kurangan-pph-21-tahun-2024',
        //     'amaliah-romadhon',
        //     'rawat-inap',
        //     'potongan-selisih',
        //     'iuran-pekarsi',
        //     'lain-lain'
        // ];

        // 2. Ambil master potongan dan urutkan terlebih dahulu
        // $masterPotongans = MasterPotongan::all()->sortBy(function ($mp) use ($urutanManual) {
        //     $posisi = array_search($mp->slug, $urutanManual); // Pastikan ada kolom 'slug' di table master_potongans
        //     return ($posisi === false) ? 999 : $posisi;
        // });
        $masterPotongans = MasterPotongan::aktifTerurut()->get();

        // 3. Mapping ke dynamicPotongans (urutan akan terjaga dari $masterPotongans)
        $this->dynamicPotongans = $masterPotongans->mapWithKeys(function ($mp) use ($potonganList) {
            return [$mp->nama => $potonganList[$mp->id]->nominal ?? 0];
        })->toArray();


        $this->isKaryawanTetap = strtolower($this->user->jenis?->nama ?? '') === 'tetap';
    }

    public function getTotalPotonganProperty()
    {
        return collect($this->dynamicPotongans)->sum();
    }

    public function getDaysInPeriodProperty(): int
    {
        return GajiBruto::TUKIN_HARI_DIVISOR;
    }

    public function getSplitPreviewProperty(): array
    {
        return GajiBruto::calculateSplitTukin(
            $this->splitSegments,
            (float) ($this->splitPendapatanRs ?: 0),
            (float) ($this->splitKpi ?: 0),
            $this->daysInPeriod,
            (int) ($this->splitPotonganTukin ?: 0)
        );
    }

    public function openSplitModal(): void
    {
        abort_unless(auth()->user()?->can('view-keuangan'), 403);

        if (! $this->gajiBruto) {
            return;
        }

        $this->resetErrorBag();
        $this->splitPendapatanRs = (int) ($this->gajiBruto->nom_pendapatan_rs ?? 0);
        $this->splitKpi = (float) ($this->gajiBruto->KPI ?? 0);
        $this->splitPotonganTukin = (int) $this->gajiBruto->potongan_tukin_sanksi;
        $this->splitKeterangan = (string) ($this->gajiBruto->tukin_keterangan ?? '');

        $existing = $this->gajiBruto->tukin_splits;
        if (! empty($existing)) {
            $this->splitSegments = array_map(fn ($seg) => [
                'unit' => (string) ($seg['unit'] ?? ''),
                'hari' => (float) ($seg['hari'] ?? 0),
                'persen_tukin' => (float) ($seg['persen_tukin'] ?? 0),
            ], $existing);
        } else {
            $this->splitSegments = [
                [
                    'unit' => $this->user->unitKerja?->nama ?? '',
                    'hari' => (float) ($this->gajiBruto->hari_aktif ?? $this->daysInPeriod),
                    'persen_tukin' => (float) ($this->gajiBruto->prosentase_tukin ?? 0),
                ],
                [
                    'unit' => '',
                    'hari' => '',
                    'persen_tukin' => '',
                ],
            ];
        }

        $this->showSplitModal = true;
    }

    public function closeSplitModal(): void
    {
        $this->showSplitModal = false;
        $this->resetErrorBag();
    }

    public function addSplitRow(): void
    {
        $this->splitSegments[] = [
            'unit' => '',
            'hari' => '',
            'persen_tukin' => '',
        ];
    }

    public function removeSplitRow(int $index): void
    {
        if (count($this->splitSegments) <= 1) {
            return;
        }

        unset($this->splitSegments[$index]);
        $this->splitSegments = array_values($this->splitSegments);
    }

    public function saveSplitTukin(): void
    {
        abort_unless(auth()->user()?->can('view-keuangan'), 403);

        if (! $this->gajiBruto) {
            $this->addError('splitSegments', 'Data gaji bruto bulan ini belum tersedia.');
            return;
        }

        $this->validate([
            'splitPendapatanRs' => 'required|numeric|min:0',
            'splitKpi' => 'required|numeric|min:0|max:200',
            'splitPotonganTukin' => 'nullable|numeric|min:0',
            'splitKeterangan' => 'nullable|string|max:500',
            'splitSegments' => 'required|array|min:1',
            'splitSegments.*.unit' => 'required|string|max:120',
            'splitSegments.*.hari' => 'required|numeric|gt:0',
            'splitSegments.*.persen_tukin' => 'required|numeric|min:0',
        ], [
            'splitSegments.*.unit.required' => 'Nama unit/keterangan wajib diisi.',
            'splitSegments.*.hari.required' => 'Jumlah hari wajib diisi.',
            'splitSegments.*.hari.gt' => 'Jumlah hari harus lebih dari 0.',
            'splitSegments.*.persen_tukin.required' => 'Prosentase Tukin wajib diisi.',
        ]);

        $daysInMonth = $this->daysInPeriod;
        $totalHari = round(collect($this->splitSegments)->sum(fn ($seg) => (float) ($seg['hari'] ?? 0)), 2);

        if ($totalHari > $daysInMonth) {
            $this->addError(
                'splitSegments',
                "Total hari aktif ({$totalHari} hari) tidak boleh melebihi jumlah hari bulan ini ({$daysInMonth} hari)."
            );
            return;
        }

        DB::transaction(function () use ($daysInMonth) {
            $bruto = GajiBruto::with(['potongan', 'netto'])
                ->lockForUpdate()
                ->findOrFail($this->gajiBruto->id);

            $calc = GajiBruto::calculateSplitTukin(
                $this->splitSegments,
                (float) $this->splitPendapatanRs,
                (float) $this->splitKpi,
                $daysInMonth,
                (int) round((float) ($this->splitPotonganTukin ?: 0))
            );

            $oldTukin = (int) ($bruto->nom_tukin_diterima ?? 0);
            $newTukin = (int) $calc['nom_tukin_diterima'];
            $newTotalBruto = max(0, (int) $bruto->total_bruto - $oldTukin + $newTukin);
            $ketTrimmed = trim((string) ($this->splitKeterangan ?? ''));

            $bruto->update([
                'nom_pendapatan_rs' => (int) round((float) $this->splitPendapatanRs),
                'KPI' => round((float) $this->splitKpi, 2),
                'prosentase_tukin' => $calc['prosentase_tukin'],
                'nom_tukin_penerimaan' => $calc['nom_tukin_penerimaan'],
                'hari_aktif' => $calc['hari_aktif'],
                'jumlah_hari_bulan' => $calc['jumlah_hari_bulan'],
                'prosentase_hari_aktif' => $calc['prosentase_hari_aktif'],
                'potongan_tukin_persen' => 0.0,
                'potongan_tukin' => $calc['potongan_tukin_total'],
                'tukin_keterangan' => $ketTrimmed !== '' ? $ketTrimmed : null,
                'split_unit_tukin' => $calc['segments'],
                'nom_tukin_diterima' => $newTukin,
                'total_bruto' => $newTotalBruto,
            ]);

            if ($bruto->netto) {
                $totalPotongan = (int) $bruto->potongan->sum('nominal');
                $bruto->netto->update([
                    'total_netto' => max(0, $newTotalBruto - $totalPotongan),
                ]);
            }
        });

        $this->showSplitModal = false;
        $this->loadData();
        session()->flash('success', 'Split unit Tukin berhasil disimpan dan Total Bruto telah diperbarui.');
    }

    public function resetSplitTukin(): void
    {
        abort_unless(auth()->user()?->can('view-keuangan'), 403);

        if (! $this->gajiBruto) {
            return;
        }

        DB::transaction(function () {
            $bruto = GajiBruto::with(['potongan', 'netto'])
                ->lockForUpdate()
                ->findOrFail($this->gajiBruto->id);

            $daysInMonth = $this->daysInPeriod;
            $hariAktif = (float) ($bruto->hari_aktif ?? $daysInMonth);
            $penerimaan = (int) round((float) $bruto->nom_pendapatan_rs * ((float) $bruto->prosentase_tukin / 100) * ((float) $bruto->KPI / 100));
            $sanctionRp = (int) $bruto->potongan_tukin_sanksi;
            $tukinSetelahHari = $penerimaan * ($hariAktif / max(1, $daysInMonth));
            $newTukin = (int) max(0, round($tukinSetelahHari - $sanctionRp));
            $totalPotonganRp = max(0, $penerimaan - $newTukin);

            $oldTukin = (int) ($bruto->nom_tukin_diterima ?? 0);
            $newTotalBruto = max(0, (int) $bruto->total_bruto - $oldTukin + $newTukin);

            $bruto->update([
                'nom_tukin_penerimaan' => $penerimaan,
                'potongan_tukin' => $totalPotonganRp,
                'split_unit_tukin' => null,
                'nom_tukin_diterima' => $newTukin,
                'total_bruto' => $newTotalBruto,
            ]);

            if ($bruto->netto) {
                $totalPotongan = (int) $bruto->potongan->sum('nominal');
                $bruto->netto->update([
                    'total_netto' => max(0, $newTotalBruto - $totalPotongan),
                ]);
            }
        });

        $this->showSplitModal = false;
        $this->loadData();
        session()->flash('success', 'Rincian split unit Tukin dihapus.');
    }

    public function render()
    {
        return view('livewire.detail-keuangan', [
            'jenisKaryawan' => strtolower($this->user->jenis?->nama ?? ''),
            'isKaryawanTetap' => $this->isKaryawanTetap,
        ]);
    }
}
