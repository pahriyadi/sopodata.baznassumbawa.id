<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengajuan Dana Amil - {{ $pengajuan->nomor_surat }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 12mm 18mm 18mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 11.5pt;
            color: #000000;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 14px;
        }
        table.meta td {
            padding: 1px 0;
            vertical-align: top;
        }
        .tujuan {
            margin-bottom: 16px;
        }
        .indent {
            text-indent: 34px;
            text-align: justify;
            margin: 0 0 8px 0;
        }
        ol.daftar-kebutuhan {
            margin: 4px 0 10px 42px;
            padding-left: 16px;
        }
        ol.daftar-kebutuhan li {
            margin-bottom: 3px;
        }
        .tanggal-kanan {
            text-align: right;
            margin-top: 18px;
            margin-bottom: 2px;
        }
        table.ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }
        table.ttd td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }
        .ttd-space {
            height: 48px;
        }
        table.catatan-box {
            width: 96%;
            margin: 20px auto 0 auto;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        table.catatan-box th,
        table.catatan-box td {
            border: 1px solid #000000;
            padding: 6px 10px;
            vertical-align: top;
        }
        table.catatan-box th {
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
        }
        table.catatan-box td {
            height: 115px;
            font-size: 10.5pt;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $kota = $pengaturan?->kota_surat ?: 'Sumbawa Besar';
        $tanggalFormatted = $pengajuan->tanggal_surat->copy()->locale('id')->translatedFormat('d F Y');
    @endphp

    <table class="meta">
        <tr>
            <td style="width: 85px;">Nomor</td>
            <td style="width: 14px;">:</td>
            <td>{{ $pengajuan->nomor_surat }}</td>
        </tr>
        <tr>
            <td>Lampiran</td>
            <td>:</td>
            <td>{{ $pengajuan->lampiran ?: '-' }}</td>
        </tr>
    </table>

    <div class="tujuan">
        <div>Kepada,</div>
        <div>Yth. &nbsp;&nbsp;&nbsp; <strong>{{ $pengajuan->kepada_yth }}</strong></div>
    </div>

    <p class="indent">{{ $pengajuan->paragraf_pembuka }}</p>

    <p class="indent">{{ $pengajuan->kalimat_rincian }}</p>

    <ol class="daftar-kebutuhan">
        @foreach ($pengajuan->daftar_kebutuhan ?? [] as $item)
            <li>{{ $item['uraian'] ?? '' }}</li>
        @endforeach
    </ol>

    <p class="indent">{{ $pengajuan->paragraf_penutup }}</p>

    <div class="tanggal-kanan">{{ $kota }}, {{ $tanggalFormatted }}</div>

    <table class="ttd">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div><strong>{{ $pengajuan->mengetahui_jabatan }}</strong></div>
                <div class="ttd-space"></div>
                <div><strong>{{ $pengajuan->mengetahui_nama }}</strong></div>
            </td>
            <td>
                <div>Diajukan oleh,</div>
                <div><strong>{{ $pengajuan->pengaju_jabatan }}</strong></div>
                <div class="ttd-space"></div>
                <div><strong>{{ $pengajuan->pengaju_nama }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="catatan-box">
        <thead>
            <tr>
                <th style="width: 68%;">Catatan Ketua</th>
                <th style="width: 32%;">TTD</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $pengajuan->catatan_ketua }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
