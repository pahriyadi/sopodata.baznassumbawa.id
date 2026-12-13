<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Kegiatan - {{ $ba->nomor_berita_acara }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 18mm 18mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 11pt;
            color: #000000;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .page-break { page-break-before: always; }
        .title {
            text-align: center;
            margin-bottom: 14px;
        }
        .title h2 {
            margin: 0;
            font-size: 13pt;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .title .nomor {
            font-size: 10.5pt;
            margin-top: 2px;
        }
        .indent {
            text-indent: 34px;
            text-align: justify;
            margin: 0 0 10px 0;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
        }
        table.meta td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .uraian-box {
            border: 1px solid #000000;
            padding: 8px 10px;
            margin: 6px 0 12px 0;
            min-height: 90px;
            text-align: justify;
        }
        table.ttd {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        table.ttd td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }
        .ttd-space { height: 54px; }
        table.foto-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.foto-grid td {
            width: 50%;
            padding: 8px;
            vertical-align: top;
            border: 1px solid #cbd5e1;
            text-align: center;
        }
        .foto-caption {
            margin-top: 5px;
            font-size: 9.5pt;
            font-style: italic;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $tglObj = $ba->tanggal_kegiatan->copy()->locale('id');
        $hari = $tglObj->translatedFormat('l');
        $tanggalLengkap = $tglObj->translatedFormat('j F Y');
        $kota = $pengaturan?->kota_surat ?: 'Sumbawa Besar';
        $fotos = $ba->lampiran_fotos ?? [];
    @endphp

    <div class="title">
        <h2>BERITA ACARA KEGIATAN</h2>
        <div class="nomor">Nomor: {{ $ba->nomor_berita_acara }}</div>
    </div>

    <p class="indent">
        Pada hari ini, <strong>{{ $hari }}</strong> tanggal <strong>{{ $tanggalLengkap }}</strong>, bertempat di <strong>{{ $ba->tempat_kegiatan }}</strong>, telah dilaksanakan kegiatan <strong>{{ $ba->nama_kegiatan }}</strong> ({{ $ba->jenis_kegiatan }}) dengan rincian sebagai berikut:
    </p>

    <table class="meta">
        <tr>
            <td style="width: 165px;">Jenis Kegiatan</td>
            <td style="width: 12px;">:</td>
            <td>{{ $ba->jenis_kegiatan }}</td>
        </tr>
        <tr>
            <td>Nama Kegiatan</td>
            <td>:</td>
            <td><strong>{{ $ba->nama_kegiatan }}</strong></td>
        </tr>
        <tr>
            <td>Hari / Tanggal</td>
            <td>:</td>
            <td>{{ $hari }}, {{ $tanggalLengkap }}</td>
        </tr>
        @if (! empty($ba->waktu_kegiatan))
            <tr>
                <td>Waktu</td>
                <td>:</td>
                <td>{{ $ba->waktu_kegiatan }}</td>
            </tr>
        @endif
        <tr>
            <td>Tempat</td>
            <td>:</td>
            <td>{{ $ba->tempat_kegiatan }}</td>
        </tr>
        @if (! empty($ba->peserta_kegiatan))
            <tr>
                <td>Peserta / Pihak Hadir</td>
                <td>:</td>
                <td>{{ $ba->peserta_kegiatan }}</td>
            </tr>
        @endif
    </table>

    <div style="font-weight: bold; margin-bottom: 4px;">Uraian / Hasil Kegiatan:</div>
    <div class="uraian-box">{!! nl2br(e($ba->uraian_kegiatan)) !!}</div>

    <p class="indent">
        Demikian Berita Acara Kegiatan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <table class="ttd">
        <tr>
            <td>
                <div>&nbsp;</div>
                <div>{{ $ba->penandatangan_1_jabatan }},</div>
                <div class="ttd-space"></div>
                <div><strong><u>{{ $ba->penandatangan_1_nama }}</u></strong></div>
            </td>
            <td>
                <div>{{ $kota }}, {{ $tanggalLengkap }}</div>
                <div>Mengetahui, {{ $ba->penandatangan_2_jabatan }}</div>
                <div class="ttd-space"></div>
                <div><strong><u>{{ $ba->penandatangan_2_nama }}</u></strong></div>
            </td>
        </tr>
    </table>

    @if (! empty($fotos))
        <div class="page-break"></div>
        @include('pdf.partials.kop')
        <div class="title">
            <h2>LAMPIRAN DOKUMENTASI KEGIATAN</h2>
            <div class="nomor">{{ $ba->nama_kegiatan }} ({{ $ba->nomor_berita_acara }})</div>
        </div>

        <table class="foto-grid">
            @foreach (array_chunk($fotos, 2) as $pair)
                <tr>
                    @foreach ($pair as $foto)
                        @php
                            $imgBase64 = null;
                            if (! empty($foto['path'])) {
                                $fullPath = storage_path('app/public/'.$foto['path']);
                                if (file_exists($fullPath)) {
                                    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                                    $imgBase64 = 'data:image/'.$ext.';base64,'.base64_encode(file_get_contents($fullPath));
                                }
                            }
                        @endphp
                        <td>
                            @if ($imgBase64)
                                <img src="{{ $imgBase64 }}" style="max-width: 100%; max-height: 210px; width: auto;" alt="Dokumentasi">
                            @endif
                            <div class="foto-caption">{{ $foto['keterangan'] ?? 'Dokumentasi Kegiatan' }}</div>
                        </td>
                    @endforeach
                    @if (count($pair) === 1)
                        <td style="border: none;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    @include('pdf.partials.footer')
</body>
</html>
