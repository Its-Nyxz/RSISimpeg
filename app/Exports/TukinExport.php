<?php

namespace App\Exports;

use App\Models\GajiBruto;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class TukinExport implements FromView, WithTitle, ShouldAutoSize, WithColumnFormatting, WithEvents
{
    protected int $lastDataRow = 5;

    public function __construct(
        protected int $bulan,
        protected int $tahun,
        protected $unitId = null,
        protected $jenisId = null,
        protected $keyword = null
    ) {}

    public function title(): string
    {
        $bulanNama = strtoupper(Carbon::createFromDate($this->tahun, $this->bulan, 1)->locale('id')->translatedFormat('F'));

        return "{$bulanNama} {$this->tahun}";
    }

    public function columnFormats(): array
    {
        $idrFormat = '_-\R\p* #,##0_-;-\R\p* #,##0_-;_-\R\p* "-"_-;_-@_-';

        return [
            'A' => '0',
            'D' => '0',
            'F' => '0.0000%',
            'G' => '0.0%',
            'H:K' => $idrFormat,
            'L' => '0.##',
            'M:N' => $idrFormat,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                $sheet->freezePane('A5');
                if ($this->lastDataRow >= 4) {
                    $sheet->setAutoFilter("A4:N{$this->lastDataRow}");
                }

                // Format persen realisasi di baris bawah (N{highestRow})
                if ($highestRow >= 6) {
                    $sheet->getStyle("N{$highestRow}")
                        ->getNumberFormat()
                        ->setFormatCode('0.00%');
                }

                $sheet->getStyle("A1:N{$highestRow}")
                    ->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);
            },
        ];
    }

    public function view(): View
    {
        $users = User::with([
            'unitKerja',
            'kategorijabatan',
            'jabatan',
            'gajiBruto' => fn ($q) => $q
                ->where('bulan_penggajian', $this->bulan)
                ->where('tahun_penggajian', $this->tahun),
        ])
            ->where('id', '>', 1)
            ->where('status_karyawan', '1')
            ->when($this->unitId, function ($query) {
                $unitIds = UnitKerja::where('id', $this->unitId)
                    ->orWhere('parent_id', $this->unitId)
                    ->pluck('id')
                    ->toArray();
                $query->whereIn('unit_id', $unitIds);
            })
            ->when($this->jenisId, fn ($q) => $q->where('jenis_id', $this->jenisId))
            ->when($this->keyword, fn ($q) => $q->where('name', 'like', "%{$this->keyword}%"))
            ->orderBy(
                DB::table('urutan_keuangan_user')
                    ->select('urutan')
                    ->whereColumn('user_id', 'users.id')
                    ->limit(1),
                'asc'
            )
            ->orderBy('name', 'asc')
            ->get();

        $divisor = GajiBruto::TUKIN_HARI_DIVISOR;
        $pendapatanRs = 0;

        $rows = $users->map(function ($user, $idx) use (&$pendapatanRs, $divisor) {
            $bruto = $user->gajiBruto->first();

            if ($pendapatanRs === 0 && $bruto && (int) $bruto->nom_pendapatan_rs > 0) {
                $pendapatanRs = (int) $bruto->nom_pendapatan_rs;
            }

            $level = $bruto?->level_jabatan;
            $jabatanNama = $user->jabatan?->nama ?? $user->kategorijabatan?->nama ?? '-';
            $pct = $bruto ? round(((float) ($bruto->prosentase_tukin ?? 0)) / 100, 8) : 0;
            $kpi = $bruto ? round(((float) ($bruto->KPI ?? 0)) / 100, 4) : 0;
            $hariAktifRaw = $bruto?->hari_aktif !== null ? (float) $bruto->hari_aktif : (float) $divisor;
            $isFullHari = $hariAktifRaw >= $divisor;
            $potonganSanksi = $bruto?->potongan_tukin_sanksi ?? 0;
            $wadir = $bruto ? $bruto->resolveWadirCategory($user) : (new GajiBruto())->resolveWadirCategory($user);

            return (object) [
                'excel_row' => $idx + 5,
                'no' => $idx + 1,
                'level' => $level,
                'jabatan' => $jabatanNama,
                'keterangan' => $bruto?->tukin_keterangan ?? '',
                'nama' => filled($user->nama_bersih) ? $user->nama_bersih : $user->name,
                'prosentase_anggaran' => $pct,
                'kpi' => $kpi,
                'wadir' => $wadir,
                'hari_aktif_cell' => $isFullHari ? '' : $hariAktifRaw,
                'potongan_sanksi' => $potonganSanksi,
                'has_hari_cut' => ! $isFullHari,
            ];
        });

        $this->lastDataRow = 4 + $rows->count();
        $bulanNama = strtoupper(Carbon::createFromDate($this->tahun, $this->bulan, 1)->locale('id')->translatedFormat('F'));

        return view('exports.tukin-excel', [
            'rows' => $rows,
            'bulanNama' => $bulanNama,
            'tahun' => $this->tahun,
            'pendapatanRs' => $pendapatanRs,
            'divisor' => $divisor,
            'lastDataRow' => max(5, $this->lastDataRow),
        ]);
    }
}
