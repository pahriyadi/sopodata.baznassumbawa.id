<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Closing Mingguan - {{ $closingMingguan->kode_closing }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 14mm 14mm 14mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .kop { border-bottom: 3px double #047857; padding-bottom: 6px; margin-bottom: 12px; text-align: center; }
        .kop h1 { margin: 0; font-size: 13px; color: #047857; }
        .kop p { margin: 2px 0; font-size: 9px; color: #475569; }
        table.box { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.box th, table.box td { border: 1px solid #94a3b8; padding: 5px; text-align: left; }
        table.box th { background: #f1f5f9; }
        .right { text-align: right !important; }

        .page-break { page-break-before: always; }

        .rekap-header {
            text-align: center;
            margin-bottom: 12px;
            line-height: 1.35;
        }
        .rekap-header .instansi {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .rekap-header .judul {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .rekap-header .periode {
            font-size: 9.5px;
        }

        table.rekap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.rekap th,
        table.rekap td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: middle;
            font-size: 9px;
        }
        table.rekap th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
        }
        .fw-bold { font-weight: bold; }
        .text-center { text-align: center; }
        .rp-cell {
            position: relative;
            text-align: right;
            white-space: nowrap;
        }
        .rp-prefix {
            float: left;
        }
        .pimpinan-sign {
            margin-top: 24px;
            text-align: center;
            font-size: 9.5px;
            page-break-inside: avoid;
        }
        .pimpinan-sign .jabatan {
            font-weight: bold;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    @php
        $periodeAwal = $closingMingguan->periode_awal->copy()->locale('id')->translatedFormat('j F Y');
        $periodeAkhir = $closingMingguan->periode_akhir->copy()->locale('id')->translatedFormat('j F Y');
        $tanggalSign = $closingMingguan->tanggal_closing->copy()->locale('id')->translatedFormat('l, d F Y');

        $tahunIni = $rekap['tahun_ini'];
        $tahunLalu = $rekap['tahun_lalu'];
        $bulanLabel = $rekap['bulan_label'];
        $cur = $rekap['current'];
        $prev = $rekap['previous'];
    @endphp

    {{-- HALAMAN 1: DAFTAR PENCAIRAN MINGGUAN --}}
    @include('pdf.partials.kop')
    <div style="text-align:center; font-weight:bold; margin-bottom:8px;">DAFTAR PENCAIRAN MINGGUAN BENDAHARA ({{ $closingMingguan->kode_closing }})</div>

    <div>
        <strong>Tanggal Closing:</strong> {{ $closingMingguan->tanggal_closing->format('d/m/Y') }} |
        <strong>Periode:</strong> {{ $closingMingguan->periode_awal->format('d/m/Y') }} - {{ $closingMingguan->periode_akhir->format('d/m/Y') }} |
        <strong>Bendahara:</strong> {{ $closingMingguan->bendahara->name }}
    </div>

    <table class="box">
        <thead>
            <tr>
                <th width="24">No</th>
                <th>Kode Mustahik & NIK</th>
                <th>Nama Mustahik Resmi</th>
                <th>Program</th>
                <th>Asnaf & Jenis Dana</th>
                <th class="right">Nominal Cair (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($closingMingguan->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->permohonan->mustahik->kode_mustahik }}<br>{{ $item->permohonan->mustahik->nik }}</td>
                    <td>{{ $item->permohonan->mustahik->nama_lengkap }}</td>
                    <td>{{ $item->permohonan->programBantuan->nama_program }}</td>
                    <td>
                        {{ $item->permohonan->mustahik->asnaf->nama_asnaf ?? '-' }}<br>
                        <span style="font-size:8px; color:#475569;">{{ $item->jenis_dana_label }}{{ $item->is_dana_titipan ? ' (Titipan)' : '' }}</span>
                    </td>
                    <td class="right">{{ number_format($item->nominal_cair, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <th colspan="5" class="right">TOTAL PENCAIRAN</th>
                <th class="right">Rp {{ number_format($closingMingguan->total_nominal, 0, ',', '.') }}</th>
            </tr>
        </tbody>
    </table>
    @include('pdf.partials.footer')

    @include('pdf.partials.rekap-asnaf-program', [
        'rekap' => $rekap,
        'pengaturan' => $pengaturan ?? null,
        'periodeAwalText' => $periodeAwal,
        'periodeAkhirText' => $periodeAkhir,
        'tanggalSignText' => $tanggalSign,
        'pageBreakBeforeAsnaf' => true,
    ])
</body>
</html>
