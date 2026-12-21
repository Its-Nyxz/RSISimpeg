<table>
    <thead>
        <tr>
            <th colspan="5" style="font-weight: bold; font-size: 13pt; text-align: left;">
                TUNJANGAN KINERJA PENERIMAAN {{ $bulanNama }} {{ $tahun }}
            </th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
            <th></th>
        </tr>
        <tr>
            <th colspan="7"></th>
            <th></th>
            <th colspan="6"></th>
        </tr>
        <tr>
            <th colspan="7" style="text-align: right; font-weight: bold;">Pendapatan RS</th>
            <th style="background-color: #92d050; font-weight: bold; border: 1px solid #000000; text-align: right;">
                {{ $pendapatanRs }}
            </th>
            <th colspan="6"></th>
        </tr>
        <tr>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">LEVEL</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">JABATAN</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">KET</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">NO</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">NAMA</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">PROSENTASE ANGGARAN</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">KPI</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">PENERIMAAN</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">WADIR PELAYANAN</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">WADIR FASILITAS</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">WADIR UMUM</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">HARI AKTIF</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">POTONGAN TUKIN</th>
            <th style="background-color: #f2f2f2; font-weight: bold; border: 1px solid #000000; text-align: center;">TUKIN DITERIMA</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            @php
                $r = $row->excel_row;
            @endphp
            <tr>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row->level ?? '' }}</td>
                <td style="border: 1px solid #000000;">{{ $row->jabatan }}</td>
                <td style="border: 1px solid #000000;">{{ $row->keterangan }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row->no }}</td>
                <td style="border: 1px solid #000000;">{{ $row->nama }}</td>
                <td style="border: 1px solid #000000; text-align: right;">{{ $row->prosentase_anggaran }}</td>
                <td style="border: 1px solid #000000; text-align: right;">{{ $row->kpi }}</td>
                <td style="border: 1px solid #000000; text-align: right;">=ROUND($H$3*F{{ $r }}*G{{ $r }}, 0)</td>
                <td style="border: 1px solid #000000; text-align: right;">{{ $row->wadir === 'pelayanan' ? "=H{$r}" : '' }}</td>
                <td style="border: 1px solid #000000; text-align: right;">{{ $row->wadir === 'fasilitas' ? "=H{$r}" : '' }}</td>
                <td style="border: 1px solid #000000; text-align: right;">{{ $row->wadir === 'umum' ? "=H{$r}" : '' }}</td>
                <td style="border: 1px solid #000000; text-align: center;">{{ $row->hari_aktif_cell }}</td>
                <td style="border: 1px solid #000000; text-align: right;">
                    @if ($row->has_hari_cut && $row->potongan_sanksi == 0)
                        =H{{ $r }}-N{{ $r }}
                    @elseif ($row->has_hari_cut && $row->potongan_sanksi > 0)
                        =ROUND(H{{ $r }}-(H{{ $r }}/{{ $divisor }}*L{{ $r }})+{{ $row->potongan_sanksi }}, 0)
                    @elseif ($row->potongan_sanksi > 0)
                        {{ $row->potongan_sanksi }}
                    @endif
                </td>
                <td style="border: 1px solid #000000; text-align: right; background-color: #bdd7ee;">
                    @if ($row->has_hari_cut && $row->potongan_sanksi == 0)
                        =ROUND(H{{ $r }}/{{ $divisor }}*L{{ $r }}, 0)
                    @elseif ($row->has_hari_cut || $row->potongan_sanksi > 0)
                        =MAX(0, H{{ $r }}-M{{ $r }})
                    @else
                        =H{{ $r }}
                    @endif
                </td>
            </tr>
        @endforeach

        @php
            $sumRow = $lastDataRow + 1;
        @endphp
        <tr>
            <td colspan="5" style="border: 1px solid #000000; font-weight: bold; text-align: center;">JUMLAH</td>
            <td style="border: 1px solid #000000;"></td>
            <td style="border: 1px solid #000000;"></td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=SUM(H5:H{{ $lastDataRow }})</td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=SUM(I5:I{{ $lastDataRow }})</td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=SUM(J5:J{{ $lastDataRow }})</td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=SUM(K5:K{{ $lastDataRow }})</td>
            <td style="border: 1px solid #000000;"></td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=SUM(M5:M{{ $lastDataRow }})</td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right; background-color: #bdd7ee;">=SUM(N5:N{{ $lastDataRow }})</td>
        </tr>
        <tr>
            <td colspan="12"></td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=H{{ $sumRow }}-M{{ $sumRow }}</td>
            <td style="border: 1px solid #000000; font-weight: bold; text-align: right;">=IF($H$3>0, N{{ $sumRow }}/$H$3, 0)</td>
        </tr>
    </tbody>
</table>
