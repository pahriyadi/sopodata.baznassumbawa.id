<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $daftar->judul_utama }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 9mm 5mm 14mm 5mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .title-block {
            text-align: center;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
            margin-bottom: 6px;
            line-height: 1.3;
        }
        table.kolektif {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.kolektif th,
        table.kolektif td {
            border: 1px solid #000000;
            padding: 2px 4px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.kolektif thead th {
            text-align: center;
            font-weight: bold;
            font-size: 8px;
            background-color: #ffffff;
            padding: 4px 3px;
        }
        table.kolektif tbody tr {
            page-break-inside: avoid;
        }
        .row-cell {
            height: {{ (int) ($daftar->tinggi_baris ?? 22) }}px;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .rp-cell {
            text-align: right;
            white-space: nowrap;
        }
        .rp-prefix {
            float: left;
        }
        .ttd-odd-left {
            vertical-align: top !important;
            text-align: left;
            font-size: 7.5px;
            padding: 2px 4px !important;
        }
        .ttd-odd-right {
            vertical-align: top !important;
            text-align: left;
            font-size: 7.5px;
            padding: 2px 4px !important;
        }
        .ttd-even-left {
            vertical-align: bottom !important;
            text-align: left;
            font-size: 7.5px;
            padding: 2px 4px !important;
            border-top: none !important;
        }
        .ttd-even-right {
            vertical-align: bottom !important;
            text-align: left;
            font-size: 7.5px;
            padding: 2px 4px !important;
            border-top: none !important;
        }
        .ttd-no-bottom {
            border-bottom: none !important;
        }
        .ttd-wrap {
            page-break-inside: avoid;
            margin-top: 10px;
            width: 100%;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $headers = $daftar->kolom_headers ?: ['NAMA'];
        $rows = $daftar->data_baris ?: [];
        $colCount = count($headers);
        $showNominal = (bool) ($daftar->tampilkan_nominal ?? true);
        $dynamicWidth = $colCount > 0 ? round(($showNominal ? 60 : 73) / $colCount, 2) : ($showNominal ? 60 : 73);
        $namaKetua = $pengaturan?->nama_ketua ?: 'Syukri Rahmat, S.Ag., M.M.Inov';
        $totalRows = count($rows);
    @endphp

    <div class="title-block">
        <div>{{ $daftar->judul_utama }}</div>
        @if (! empty($daftar->sub_judul))
            <div>{{ $daftar->sub_judul }}</div>
        @endif
    </div>

    <table class="kolektif">
        <thead>
            <tr>
                <th style="width: 4%;">NO</th>
                @foreach ($headers as $h)
                    <th style="width: {{ $dynamicWidth }}%;">{{ strtoupper($h) }}</th>
                @endforeach
                @if ($showNominal)
                    <th style="width: 13%;">JUMLAH<br>TERIMA (Rp)</th>
                @endif
                <th colspan="2" style="width: 23%;">TANDA TANGAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $rIdx => $row)
                @php
                    $no = $rIdx + 1;
                    $isOdd = $no % 2 === 1;
                    $isLast = $rIdx === ($totalRows - 1);
                @endphp
                <tr>
                    <td class="text-center row-cell">{{ $no }}</td>
                    @foreach ($headers as $cIdx => $h)
                        <td class="row-cell">{{ $row['cells'][$cIdx] ?? '' }}</td>
                    @endforeach
                    @if ($showNominal)
                        <td class="rp-cell row-cell"><span class="rp-prefix">Rp</span>{{ number_format((float) ($row['nominal'] ?? 0), 0, ',', '.') }}</td>
                    @endif
                    @if ($isOdd)
                        <td class="row-cell ttd-odd-left {{ $isLast ? '' : 'ttd-no-bottom' }}" style="width: 11.5%;">{{ $no }}</td>
                        <td class="row-cell ttd-odd-right {{ $isLast ? '' : 'ttd-no-bottom' }}" style="width: 11.5%;"></td>
                    @else
                        <td class="row-cell ttd-even-left" style="width: 11.5%;"></td>
                        <td class="row-cell ttd-even-right" style="width: 11.5%;">{{ $no }}</td>
                    @endif
                </tr>
            @endforeach
            @if ($showNominal)
                <tr class="fw-bold">
                    <td colspan="{{ $colCount + 1 }}" class="text-center" style="padding: 4px;">{{ strtoupper($daftar->label_total) }}</td>
                    <td class="rp-cell" style="padding: 4px;"><span class="rp-prefix">Rp</span>{{ number_format((float) $daftar->total_nominal, 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="ttd-wrap">
        <tr>
            <td style="width: 65%;"></td>
            <td style="width: 35%; font-size: 8.5px; line-height: 1.35;">
                <div>{{ $daftar->keterangan_tempat_tanggal }}</div>
                <div>Mengetahui,</div>
                <div>Ketua BAZNAS Kab. Sumbawa</div>
                <div style="height: 44px;"></div>
                <div style="font-weight: bold;">{{ $namaKetua }}</div>
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
