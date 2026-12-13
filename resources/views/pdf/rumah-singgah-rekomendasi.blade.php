<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Rekomendasi Rumah Singgah - {{ $permohonan->rumahSinggah->nomor_formulir }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 18mm 18mm 18mm;
        }
        body {
            font-family: "Times New Roman", Times, DejaVu Serif, serif;
            font-size: 11.5pt;
            color: #000000;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table.top-meta {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 16px;
        }
        table.top-meta td {
            vertical-align: top;
            padding: 1px 0;
        }
        table.inner-clean {
            width: 100%;
            border-collapse: collapse;
        }
        table.inner-clean td {
            padding: 1px 0;
            vertical-align: top;
        }
        .indent {
            text-indent: 34px;
            text-align: justify;
            margin: 0 0 10px 0;
        }
        table.detail {
            width: 88%;
            margin: 8px 0 10px 38px;
            border-collapse: collapse;
        }
        table.detail td {
            padding: 2px 2px;
            vertical-align: top;
        }
        .ttd-wrap {
            margin-top: 26px;
            width: 100%;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $rs = $permohonan->rumahSinggah;
        $m = $permohonan->mustahik;
        $pem = $permohonan->pemohon;

        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $refDate = ($rs->updated_at ?? now())->copy();
        $bulanRomawi = $romawi[(int) $refDate->format('n')];
        $nomorSurat = "{$rs->id}/ADM/REKOM_RS/BAZNAS/{$bulanRomawi}/".$refDate->format('Y');

        $kota = $kop?->kota_surat ?: 'Sumbawa Besar';
        $tanggalSurat = $refDate->copy()->locale('id')->translatedFormat('d F Y');

        $isPerpanjangan = $rs->status_hunian === 'Diperpanjang' || ! empty($rs->tanggal_perpanjangan_sd);
        if ($isPerpanjangan && $rs->tanggal_perpanjangan_sd) {
            $tglMulai = $rs->tanggal_keluar_rencana->copy();
            $tglSelesai = $rs->tanggal_perpanjangan_sd->copy();
        } else {
            $tglMulai = $rs->tanggal_masuk->copy();
            $tglSelesai = $rs->tanggal_keluar_rencana->copy();
        }
        $lamaHari = max(1, (int) $tglMulai->copy()->startOfDay()->diffInDays($tglSelesai->copy()->startOfDay()) + 1);

        $tglMulaiStr = $tglMulai->copy()->locale('id')->translatedFormat('d F');
        $tglSelesaiStr = $tglSelesai->copy()->locale('id')->translatedFormat('d F');
        $tahunStr = $tglSelesai->format('Y');

        $pendamping = $rs->status_penghuni === 'Pendamping'
            ? $rs->nama_penghuni
            : ($pem?->nama_lengkap ?: $rs->nama_penghuni);

        $alamatParts = [];
        if (! empty($m->alamat)) {
            $alamatParts[] = $m->alamat;
        }
        if ($m->desa?->nama_desa && ! str_contains(strtolower($m->alamat ?? ''), strtolower($m->desa->nama_desa))) {
            $alamatParts[] = $m->desa->nama_desa;
        }
        if ($m->desa?->kecamatan?->nama_kecamatan) {
            $alamatParts[] = 'Kec. '.$m->desa->kecamatan->nama_kecamatan;
        }
        $alamatFull = $alamatParts ? implode(' ', $alamatParts) : '-';

        $noHp = $rs->no_hp_penghuni ?: ($m->no_hp ?: ($pem?->no_hp ?: '-'));
        $perpanjanganKe = (int) ($rs->perpanjangan_ke ?: 1);
        $terbilangKe = strtolower(\App\Models\Sppd::terbilangHari($perpanjanganKe));
        $namaKetua = $kop?->nama_ketua ?: 'Syukri Rahmat, S.Ag., M.M.Inov';
    @endphp

    <table class="top-meta">
        <tr>
            <td style="width: 64%;">
                <table class="inner-clean">
                    <tr>
                        <td style="width: 78px;">Nomor</td>
                        <td style="width: 12px;">:</td>
                        <td>{{ $nomorSurat }}</td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Hal</td>
                        <td>:</td>
                        <td><strong><u>Rekomendasi</u></strong></td>
                    </tr>
                </table>
            </td>
            <td style="width: 36%; text-align: right;">
                <div><u>{{ $kota }}, {{ $tanggalSurat }}</u></div>
            </td>
        </tr>
    </table>

    <div style="margin-bottom: 16px;">
        <div>Yth. &nbsp;&nbsp;&nbsp; <strong>Saudara {{ $pendamping }}</strong></div>
        <div style="padding-left: 42px;">di -</div>
        <div style="padding-left: 62px;">Tempat</div>
    </div>

    <div style="margin-bottom: 14px;">
        <div><strong>Bismillahirrahmanirrahim</strong></div>
        <div><strong>Assalaamu'alaikum Warahmatullahi Wabarakatuh.</strong></div>
        <p class="indent" style="margin-top: 4px;">
            Semoga Allah Subhanahu Wata'ala senantiasa menyertai kita dengan kemudahan dan keberhasilan serta kebahagiaan. Amiin yaa rabbal 'aalamin.
        </p>
    </div>

    <p class="indent">
        Sesuai permohonan Saudara untuk menempati Rumah Singgah Baznas Kabupaten Sumbawa di Mataram, setelah dilakukan verifikasi persyaratan oleh petugas dan dinyatakan lengkap, maka kami memberikan <strong>REKOMENDASI</strong> untuk
        @if ($isPerpanjangan)
            <strong>Perpanjangan masa tinggal</strong>
        @else
            <strong>Menempati</strong>
        @endif
        di Rumah Singgah dimaksud selama {{ $lamaHari }} hari, mulai tanggal {{ $tglMulaiStr }} sampai dengan tanggal {{ $tglSelesaiStr }} Tahun {{ $tahunStr }}, kepada :
    </p>

    <table class="detail">
        <tr>
            <td style="width: 135px;">Nama Pasien</td>
            <td style="width: 12px;">:</td>
            <td><strong>{{ $m->nama_lengkap }}</strong></td>
        </tr>
        <tr>
            <td>Pendamping</td>
            <td>:</td>
            <td><strong>{{ $pendamping }}</strong></td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td>{{ $alamatFull }}</td>
        </tr>
        <tr>
            <td>No. Hp</td>
            <td>:</td>
            <td>{{ $noHp }}</td>
        </tr>
        @if ($isPerpanjangan)
            <tr>
                <td>Perpanjangan ke</td>
                <td>:</td>
                <td><strong>{{ $perpanjanganKe }} ({{ $terbilangKe }})</strong></td>
            </tr>
        @endif
    </table>

    <p style="margin: 8px 0 14px 0;">
        Demikian Surat Rekomendasi ini kami sampaikan untuk dapat dipergunakan sebagaimana mestinya.
    </p>

    <div style="margin-bottom: 24px;">
        <strong>Wassalaamu'alaikum Warahmatullahi Wabarakatuh.</strong>
    </div>

    <table class="ttd-wrap">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%; text-align: center;">
                <div><strong>BAZNAS Kab. Sumbawa</strong></div>
                <div><strong>Ketua,</strong></div>
                <div style="height: 58px;"></div>
                <div><strong>{{ $namaKetua }}</strong></div>
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
