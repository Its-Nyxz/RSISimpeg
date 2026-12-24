<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - {{ $gajiBruto->user->name ?? 'Karyawan' }}</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11px;
            line-height: 1.3;
            color: #000;
            margin: 20px;
        }

        .header {
            text-align: center;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 2px;
        }

        .subheader {
            text-align: center;
            font-weight: bold;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .info-table {
            width: 100%;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }

        .main-table {
            width: 100%;
            border-collapse: collapse;
        }

        .section-title {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
            text-decoration: underline;
        }

        .label {
            width: 250px;
            padding-left: 10px;
        }

        .indent {
            padding-left: 25px;
        }

        .rp {
            width: 30px;
            text-align: left;
        }

        .val {
            width: 120px;
            text-align: right;
            border-bottom: 1px dotted #000;
        }

        .center-val {
            text-align: center;
        }

        .total-label {
            font-weight: bold;
            text-align: right;
            padding-right: 15px;
        }

        .total-val {
            font-weight: bold;
            text-align: right;
            border-bottom: 2px solid #000;
        }

        .netto-row td {
            font-weight: bold;
            font-size: 13px;
            padding-top: 20px;
        }

        .netto-border {
            border-bottom: 3px double #000;
        }

        .signature-area {
            float: right;
            width: 200px;
            margin-top: 20px;
            text-align: center;
        }

        .clear {
            clear: both;
        }
    </style>
</head>

<body>
    <div class="header">SLIP PENERIMAAN GAJI KARYAWAN {{ strtoupper($gajiBruto->user->jenis->nama ?? 'TETAP') }}</div>
    <div class="subheader">
        BULAN
        {{ strtoupper(\Carbon\Carbon::createFromFormat('m', $gajiBruto->bulan_penggajian ?? now()->month)->translatedFormat('F')) }}
        {{ $gajiBruto->tahun_penggajian }}
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 70px;">NO URUT</td>
            <td>: {{ $gajiBruto->user->urutanKeuangan->urutan ?? '-' }}</td>
        </tr>
        <tr>
            <td>N A M A</td>
            <td>: {{ $gajiBruto->user->name ?? '-' }}</td>
        </tr>
    </table>

    <div class="section-title">GAJI BRUTO</div>
    <table class="main-table">
        <tr>
            <td colspan="3" style="font-weight: bold;">TUNJANGAN TETAP</td>
        </tr>
        <tr>
            <td class="label indent">1 Gaji Pokok</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->nom_gapok ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label indent">2 Tunjangan Fungsional</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->nom_fungsi ?? 0, 0, ',', '.') }}</td>
        </tr>

        <tr>
            <td colspan="3" style="font-weight: bold; padding-top: 5px;">TUNJANGAN TIDAK TETAP</td>
        </tr>
        <tr>
            <td class="label indent">1 Tunjangan Jabatan</td>
            <td class="rp">Rp</td>
            <td class="val">{{ $gajiBruto->nom_jabatan ? number_format($gajiBruto->nom_jabatan, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr>
            <td class="label indent">2 Tunjangan Fungsional Tambahan</td>
            <td class="rp">Rp</td>
            <td class="val">{{ $gajiBruto->nom_umum ? number_format($gajiBruto->nom_umum, 0, ',', '.') : '-' }}</td>
        </tr>
        <tr>
            <td class="label indent">3 Tunjangan Makan</td>
            <td class="rp">Rp</td>
            <td class="val">{{ $gajiBruto->nom_makan ? number_format($gajiBruto->nom_makan, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr>
            <td class="label indent">4 Tunjangan Transport</td>
            <td class="rp">Rp</td>
            <td class="val">
                {{ $gajiBruto->nom_transport ? number_format($gajiBruto->nom_transport, 0, ',', '.') : '-' }}</td>
        </tr>
        <tr>
            <td class="label indent">5 Tunjangan Poskes</td>
            <td class="rp">Rp</td>
            <td class="val">{{ $gajiBruto->nom_poskes ? number_format($gajiBruto->nom_poskes, 0, ',', '.') : '-' }}
            </td>
        </tr>
        <tr>
            <td class="label indent">6 Tunjangan Lainnya</td>
            <td class="rp">Rp</td>
            <td class="val">
                {{ $gajiBruto->nom_lainnya ? number_format($gajiBruto->nom_lainnya, 0, ',', '.') : '-' }}</td>
        </tr>
        <tr>
            <td class="label indent">7 Lembur</td>
            <td class="rp">Rp</td>
            <td class="val">{{ $gajiBruto->nom_lembur ? number_format($gajiBruto->nom_lembur, 0, ',', '.') : '-' }}
            </td>
        </tr>

        <tr>
            <td class="label indent">8 Pendapatan RS</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->nom_pendapatan_rs ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label indent">9 Level Jabatan</td>
            <td class="rp"></td>
            <td class="val center-val">{{ $gajiBruto->level_jabatan ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label indent">10 Prosentase Tukin</td>
            <td class="rp"></td>
            <td class="val center-val">{{ number_format($gajiBruto->prosentase_tukin ?? 0, 4, ',', '.') }}%</td>
        </tr>
        <tr>
            <td class="label indent">11 KPI</td>
            <td class="rp"></td>
            <td class="val center-val">{{ number_format($gajiBruto->KPI ?? 0, 1, ',', '.') }}%</td>
        </tr>
        <tr>
            <td class="label indent">12 Penerimaan Tukin (Kotor)</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->penerimaan_tukin ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label indent">13 Hari Aktif</td>
            <td class="rp"></td>
            <td class="val center-val">{{ $gajiBruto->hari_aktif_label ?? '-' }}</td>
        </tr>
        @if ($gajiBruto?->has_split_unit_tukin)
            @foreach ($gajiBruto->tukin_splits as $split)
                <tr>
                    <td class="label indent" style="padding-left: 28px; font-size: 10px; color: #333;">
                        - {{ $split['unit'] }}
                        ({{ rtrim(rtrim(number_format((float) ($split['hari'] ?? 0), 2, ',', '.'), '0'), ',') }} hari,
                        {{ number_format((float) ($split['persen_tukin'] ?? 0), 4, ',', '.') }}%)
                    </td>
                    <td class="rp" style="font-size: 10px;">Rp</td>
                    <td class="val" style="font-size: 10px;">
                        {{ number_format((int) ($split['nominal'] ?? 0), 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        @endif
        @if (filled($gajiBruto?->tukin_keterangan))
            <tr>
                <td class="label indent" style="padding-left: 28px; font-size: 10px; color: #555;">
                    Ket: {{ $gajiBruto->tukin_keterangan }}
                </td>
                <td class="rp"></td>
                <td class="val"></td>
            </tr>
        @endif
        <tr>
            <td class="label indent">14 Potongan Tukin</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->potongan_tukin_total ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="label indent">15 Tukin Diterima</td>
            <td class="rp">Rp</td>
            <td class="val">{{ number_format($gajiBruto->nom_tukin_diterima ?? 0, 0, ',', '.') }}</td>
        </tr>

        <tr>
            <td class="total-label" style="padding-top: 10px;">TOTAL GAJI BRUTO</td>
            <td class="rp" style="border-top: 1px solid #000; padding-top: 10px;">Rp</td>
            <td class="total-val" style="padding-top: 10px;">
                {{ number_format($gajiBruto->total_bruto ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="section-title">POTONGAN-POTONGAN :</div>
    <table class="main-table">
        @php $no = 1; @endphp
        @forelse ($gajiBruto->potongan ?? [] as $p)
            <tr>
                <td class="label">{{ $no++ }} {{ $p->masterPotongan->nama }}</td>
                <td class="rp">Rp</td>
                <td class="val">{{ number_format($p->nominal ?? 0, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="indent">Tidak ada potongan.</td>
            </tr>
        @endforelse

        <tr>
            <td class="total-label">Jumlah Potongan</td>
            <td class="rp" style="border-top: 1px solid #000;">Rp</td>
            <td class="total-val">{{ number_format($gajiBruto->potongan->sum('nominal') ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table style="width: 100%;">
        <tr class="netto-row">
            <td style="text-align: right; width: 70%; padding-right: 15px;">GAJI NETTO</td>
            <td style="width: 30px;">Rp</td>
            <td class="netto-border" style="text-align: right; width: 120px;">
                {{-- Mengasumsikan Netto adalah Bruto dikurangi total potongan --}}
                {{ number_format(($gajiBruto->total_bruto ?? 0) - ($gajiBruto->potongan->sum('nominal') ?? 0), 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <div class="signature-area">
        <p>Banjarnegara, {{ \Carbon\Carbon::parse($gajiBruto->tanggal_transfer ?? now())->translatedFormat('d F Y') }}
        </p>
        <p>Bendahara,</p>
        <br><br><br>
        <p><strong>{{ $bendahara?->nama_bersih ?? ($bendahara?->name ?? '( .................................... )') }}</strong>
        </p>
    </div>
    <div class="clear"></div>
</body>

</html>
