<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Rapat Pleno - {{ $rapatPleno->nomor_pleno }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 12mm 12mm 12mm 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #000000;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header-title {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .header-subtitle {
            text-align: center;
            font-size: 9px;
            font-weight: bold;
            margin: 0 auto 10px auto;
            width: 92%;
        }
        table.pleno-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.pleno-table th,
        table.pleno-table td {
            border: 1px solid #000000;
            padding: 4px 4px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.pleno-table thead th {
            text-align: center;
            font-weight: normal;
            font-size: 8.5px;
            background-color: #ffffff;
        }
        table.pleno-table tbody tr {
            page-break-inside: avoid;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .fw-bold {
            font-weight: bold;
        }
        .ket-cair {
            background-color: #38761d;
        }
        .ket-tunda {
            background-color: #b5a600;
        }
        .ket-tolak {
            background-color: #990000;
        }
        .ket-survey {
            background-color: #1c4587;
        }
        .signature-wrapper {
            page-break-inside: avoid;
            margin-top: 14px;
            width: 100%;
        }
        .signature-header {
            text-align: center;
            font-weight: bold;
            font-size: 9px;
            margin-bottom: 10px;
        }
        table.sig-table {
            width: 82%;
            margin: 0 auto;
            border-collapse: collapse;
        }
        table.sig-table td {
            padding: 7px 6px;
            font-weight: bold;
            font-size: 9px;
            vertical-align: middle;
        }
        .sig-paren {
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    @php
        $tanggalObj = $rapatPleno->tanggal_pleno->copy()->locale('id');
        $tanggalLengkap = $tanggalObj->translatedFormat('l j F Y');
        $tanggalSaja = $tanggalObj->translatedFormat('j F Y');

        $programCodes = ['SH', 'CR', 'MK', 'PD', 'TQ'];
        $totals = array_fill_keys($programCodes, 0.0);
        $grandTotal = 0.0;
    @endphp

    <div class="header-title">BERITA ACARA RAPAT PLENO</div>
    <div class="header-subtitle">
        Pada hari ini, {{ $tanggalLengkap }}, bertempat di Meeting Room BAZNAS Kabupaten Sumbawa, Rapat Pleno Pimpinan menetapkan Mustahik penerima bantuan program BAZNAS Kabupaten Sumbawa sebagaimana tabel berikut :
    </div>

    <table class="pleno-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 3.5%;">NO</th>
                <th rowspan="2" style="width: 15.5%;">NAMA</th>
                <th rowspan="2" style="width: 15.5%;">ALAMAT</th>
                <th colspan="5" style="width: 35%;">JENIS PROGRAM</th>
                <th rowspan="2" style="width: 8.5%;">JUMLAH<br>BANTUAN</th>
                <th colspan="4" style="width: 22%;">KETERANGAN</th>
            </tr>
            <tr>
                <th style="width: 7%;">SEHAT</th>
                <th style="width: 7%;">CERDAS</th>
                <th style="width: 7%;">MAKMUR</th>
                <th style="width: 7%;">PEDULI</th>
                <th style="width: 7%;">TAQWA</th>
                <th style="width: 5.5%;">CAIR</th>
                <th style="width: 5.5%;">TUNDA</th>
                <th style="width: 5.5%;">TOLAK</th>
                <th style="width: 5.5%;">SURVEY</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rapatPleno->keputusans as $k)
                @php
                    $mustahik = $k->permohonan->mustahik;
                    $kodeProgram = strtoupper($k->permohonan->programBantuan->kode_program ?? '');
                    $nominal = in_array($k->keputusan, ['Ditolak', 'Survey'], true) ? 0.0 : (float) $k->nominal_disetujui;

                    if ($nominal > 0 && in_array($kodeProgram, $programCodes, true)) {
                        $totals[$kodeProgram] += $nominal;
                    }
                    $grandTotal += $nominal;

                    $alamatParts = [];
                    if (! empty($mustahik->alamat)) {
                        $alamatParts[] = $mustahik->alamat;
                    }
                    if ($mustahik->desa && ! empty($mustahik->desa->nama_desa)) {
                        $namaDesa = $mustahik->desa->nama_desa;
                        if (! str_contains(strtolower($mustahik->alamat ?? ''), strtolower($namaDesa))) {
                            $alamatParts[] = $namaDesa;
                        }
                    }
                    $alamatDisplay = $alamatParts ? implode(', ', $alamatParts) : '-';
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $mustahik->nama_lengkap }}</td>
                    <td class="text-center">{{ $alamatDisplay }}</td>

                    @foreach ($programCodes as $code)
                        <td class="text-right">
                            @if ($nominal > 0 && $kodeProgram === $code)
                                {{ number_format($nominal, 0, '.', ',') }}
                            @endif
                        </td>
                    @endforeach

                    <td class="{{ $nominal > 0 ? 'text-right' : 'text-center' }}">
                        {{ $nominal > 0 ? number_format($nominal, 0, '.', ',') : '-' }}
                    </td>

                    <td class="{{ $k->keputusan === 'Disetujui' ? 'ket-cair' : '' }}"></td>
                    <td class="{{ $k->keputusan === 'Pending' ? 'ket-tunda' : '' }}"></td>
                    <td class="{{ $k->keputusan === 'Ditolak' ? 'ket-tolak' : '' }}"></td>
                    <td class="{{ $k->keputusan === 'Survey' ? 'ket-survey' : '' }}"></td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 14px;">Belum ada keputusan tercatat dalam rapat pleno ini.</td>
                </tr>
            @endforelse

            <tr>
                <td colspan="3" class="text-center fw-bold">TOTAL</td>
                @foreach ($programCodes as $code)
                    <td class="{{ $totals[$code] > 0 ? 'text-right' : 'text-center' }} fw-bold">
                        {{ $totals[$code] > 0 ? number_format($totals[$code], 0, '.', ',') : '-' }}
                    </td>
                @endforeach
                <td class="{{ $grandTotal > 0 ? 'text-right' : 'text-center' }} fw-bold">
                    {{ $grandTotal > 0 ? number_format($grandTotal, 0, '.', ',') : '-' }}
                </td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="signature-wrapper">
        <div class="signature-header">
            Sumbawa Besar, {{ $tanggalSaja }}<br>
            Pimpinan Baznas Kabupaten Sumbawa
        </div>

        <table class="sig-table">
            <tr>
                <td style="width: 18%;">Ketua</td>
                <td style="width: 32%;" class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
                <td style="width: 18%;">WAKIL KETUA III</td>
                <td style="width: 32%;" class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
            </tr>
            <tr>
                <td>Wakil Ketua I</td>
                <td class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
                <td>WAKIL KETUA IV</td>
                <td class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
            </tr>
            <tr>
                <td>Wakil Ketua II</td>
                <td class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
                <td>SEKRETARIS</td>
                <td class="sig-paren">(&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)</td>
            </tr>
        </table>
    </div>
</body>
</html>
