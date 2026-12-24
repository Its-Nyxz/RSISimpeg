<?php

namespace App\Livewire;

use Carbon\Carbon;
use App\Models\User;
use Livewire\Component;
use App\Models\GajiNetto;
use App\Models\UnitKerja;
use Livewire\WithPagination;
use App\Models\JenisKaryawan;
use Livewire\WithFileUploads;
use App\Imports\PotonganImport;
use App\Imports\TukinImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\JadwalTemplateExport;
use App\Exports\PotonganTemplateExport;
use App\Notifications\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DataKeuangan extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';
    public $units;
    public $selectedUnit = [];
    public $selectedJenisKaryawan = null;
    public $jenisKaryawans = [];
    public $bulan;
    public $tahun;
    public $importFile;
    public $file;
    protected $listeners = ['openGenerateModal' => '$refresh'];

    public function mount()
    {
        $this->units = UnitKerja::all();
        $this->jenisKaryawans = JenisKaryawan::all();
        $this->bulan = now()->month;
        $this->tahun = now()->year;
        $this->selectedJenisKaryawan =  1;
        $this->loadData();
    }

    public function updateSearch($value)
    {
        $this->search = $value;
        $this->resetPage();
    }

    public function loadData()
    {
        return User::with(['kategorijabatan', 'unitKerja', 'roles', 'urutanKeuangan'])
            ->where('id', '>', 1)
            ->where('status_karyawan', '1')

            // Gunakan Subquery untuk mengambil kolom 'urutan' tanpa JOIN eksplisit
            ->orderBy(
                DB::table('urutan_keuangan_user')
                    ->select('urutan')
                    ->whereColumn('user_id', 'users.id')
                    ->limit(1),
                'asc'
            )

            ->orderBy('name', 'asc')

            // Sisa filter Anda tetap sama
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('no_ktp', 'like', '%' . $this->search . '%')
                        ->orWhere('alamat', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->selectedUnit, function ($query) {
                $unitIds = UnitKerja::where('id', $this->selectedUnit)
                    ->orWhere('parent_id', $this->selectedUnit)
                    ->pluck('id')->toArray();
                $query->whereIn('unit_id', $unitIds);
            })
            ->when($this->selectedJenisKaryawan, function ($query) {
                $query->where('jenis_id', $this->selectedJenisKaryawan);
            })
            ->paginate(15);
    }

    public function downloadTemplate()
    {
        $month = $this->bulan;
        $year = $this->tahun;
        $monthName = Carbon::createFromDate($year, $month, 1)->format('F');
        $filename = 'potongan_template_' . $monthName . '_' . $this->tahun . '.xlsx';

        return Excel::download(new PotonganTemplateExport(
            bulan: $this->bulan,
            tahun: $this->tahun,
            unitId: $this->selectedUnit,
            jenisId: $this->selectedJenisKaryawan,
            keyword: $this->search
        ), $filename);
    }


    public function import()
    {
        // Validasi file sebelum diupload
        $this->validate([
            'file' => 'required|mimes:xlsx,csv,xls|max:5120', // Validasi file
        ]);

        $fileName = $this->file->getClientOriginalName();
        $monthName = Carbon::createFromDate($this->tahun, $this->bulan, 1)->format('F');
        $expectedFileName = 'potongan_template_' . $monthName . '_' . $this->tahun . '.xlsx';
        $filePath = $this->file->getRealPath();

        if ($fileName !== $expectedFileName) {
            if ($this->isTukinExcelFile($filePath)) {
                try {
                    $importer = new TukinImport((int) $this->bulan, (int) $this->tahun);
                    Excel::import($importer, $filePath);
                    $this->reset('file');

                    $summary = $importer->summary;
                    $msg = "Import Excel Tukin berhasil ({$summary->imported} karyawan diperbarui).";
                    if (! empty($summary->unmatched)) {
                        $previewUnmatched = implode(', ', array_slice($summary->unmatched, 0, 5));
                        $extra = count($summary->unmatched) > 5 ? ' dll.' : '';
                        $msg .= ' Nama tidak cocok (' . count($summary->unmatched) . "): {$previewUnmatched}{$extra}";
                    }

                    return redirect()->route('keuangan.index')->with('success', $msg);
                } catch (\Throwable $e) {
                    return redirect()->route('keuangan.index')->with('error', 'Gagal import Tukin: ' . $e->getMessage());
                }
            }

            return redirect()->route('keuangan.index')->with('error', 'masukan file sesuai bulan yang dipilih ');
        }

        try {
            $impor = new PotonganImport($this->bulan, $this->tahun);
            Excel::import($impor, $filePath);
            $this->reset('file');

            return redirect()->route('keuangan.index')->with('success', 'Data Potongan berhasil dimasukan');
        } catch (\Exception $e) {
            return redirect()->route('keuangan.index')->with('error', 'Terjadi Kesalahan');
        }
    }

    protected function isTukinExcelFile(string $filePath): bool
    {
        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $rows = $spreadsheet->getSheet(0)->rangeToArray('A1:P15', null, false, false, false);

            foreach ($rows as $row) {
                $slugs = collect($row)->map(fn ($v) => Str::slug(trim((string) ($v ?? ''))));
                $hasNama = $slugs->contains(fn ($s) => $s === 'nama' || $s === 'nama-lengkap');
                $hasTukinCol = $slugs->contains(fn ($s) => in_array($s, ['prosentase-anggaran', 'tukin', 'penerimaan', 'tukin-diterima']));

                if ($hasNama && $hasTukinCol) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    public function confirmGenerateNetto()
    {
        // Ambil semua user berdasarkan filter (misal unit tertentu, bulan, tahun)
        $users = User::with([
            'gajiBruto' => function ($query) {
                $query->where('bulan_penggajian', $this->bulan)
                    ->where('tahun_penggajian', $this->tahun);
            }
        ])
            ->where('id', '>', 1)
            ->where('status_karyawan', '1')

            // Gunakan Subquery untuk mengambil kolom 'urutan' tanpa JOIN eksplisit
            ->orderBy(
                DB::table('urutan_keuangan_user')
                    ->select('urutan')
                    ->whereColumn('user_id', 'users.id')
                    ->limit(1),
                'asc'
            )

            ->orderBy('name', 'asc')

            // Sisa filter Anda tetap sama
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('no_ktp', 'like', '%' . $this->search . '%')
                        ->orWhere('alamat', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->selectedUnit, function ($query) {
                $unitIds = UnitKerja::where('id', $this->selectedUnit)
                    ->orWhere('parent_id', $this->selectedUnit)
                    ->pluck('id')->toArray();
                $query->whereIn('unit_id', $unitIds);
            })
            ->when($this->selectedJenisKaryawan, function ($query) {
                $query->where('jenis_id', $this->selectedJenisKaryawan);
            })->get();
       
        $notifiedUsers = collect(); // kumpulkan user yang sukses digenerate

        foreach ($users as $user) {
            $bruto = $user->gajiBruto->first();

            // if($user->name == ''){
            //     dd($bruto);
            // };

            if (!$bruto)
                continue; // skip kalau belum ada data bruto

            $totalPotongan = $bruto->potongan->sum('nominal');
            $netto = $bruto->total_bruto - $totalPotongan;


            // dd($netto);
            // skip kalau gaji netto tidak valid
            if ($netto <= 0)
                continue;

            // simpan atau update data gaji netto
            GajiNetto::updateOrCreate(
                ['bruto_id' => $bruto->id],
                [
                    'total_netto' => $netto,
                    'tanggal_transfer' => now(),
                    'status' => 'Pending',
                ]
            );

            // simpan user yang berhasil diproses
            $notifiedUsers->push($user);
        }

        // Kirim notifikasi ke semua user yang berhasil digenerate
        if ($notifiedUsers->isNotEmpty()) {
            $namaBulan = Carbon::createFromFormat('!m', $this->bulan)->locale('id')->isoFormat('MMMM');
            $message = 'Slip Gaji Anda bulan ' . $namaBulan . ' telah tersedia, <span class="text-success-600 font-bold">Silahkan Di Cek</span>.';
            $url = '/slipgaji'; // route halaman slip gaji

            // kirim notifikasi ke semua user yang dipilih (misal hanya unit A)
            Notification::send($notifiedUsers, new UserNotification($message, $url));
        }

        return redirect()->route('keuangan.index')
            ->with('success', 'Slip gaji berhasil digenerate dan dikirim ke karyawan unit yang dipilih!');
    }


    public function render()
    {
        $users = $this->loadData();
        return view('livewire.data-keuangan', [
            'users' => $users
        ]);
    }
}
