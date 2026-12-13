<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Permohonan - {{ $permohonan->nomor_registrasi }}</title>
    <style>
        @page { margin: 18px 42px 26px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; line-height: 1.45; }
        table.header-meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.header-meta td { vertical-align: top; }
        table.bio { width: 100%; border-collapse: collapse; margin: 4px 0 10px 0; }
        table.bio td { padding: 1.5px 4px; vertical-align: top; }
        ol { margin: 3px 0 10px; padding-left: 22px; }
        ol li { margin-bottom: 1.5px; }
        .ttd { margin-top: 16px; width: 100%; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $kode = $permohonan->jenisPermohonan->kode_jenis ?? '';
        $isRekomendasi = ($varian ?? '') === 'rekomendasi';
        $isGerobak = ! $isRekomendasi && str_contains($kode, 'GEROBAK');
        $isModal = ! $isRekomendasi && str_contains($kode, 'MODAL');
        $isUsaha = $isGerobak || $isModal;
        $isPasien = ! $isRekomendasi && ! $isUsaha && (str_contains($kode, 'PASIEN') || str_contains($kode, 'SINGGAH'));
        $sp = $permohonan->suratPermohonan;
        $m = $permohonan->mustahik;
        $umur = $m->tanggal_lahir ? $m->tanggal_lahir->age.' Tahun' : '-';
        $alamatLengkap = $m->alamat.', Desa '.($m->desa->nama_desa ?? '-').', Kec. '.($m->desa->kecamatan->nama_kecamatan ?? '-');
        $tujuanRekom = $permohonan->suratRekomendasi?->tujuan_instansi ?: 'Baznas Provinsi NTB';
    @endphp

    @if ($isUsaha)
        <div style="text-align: center; font-weight: bold; font-size: 11.5px; margin-bottom: 14px;">
            {{ $isGerobak ? 'SURAT PERMOHONAN BANTUAN GEROBAK' : 'SURAT PERMOHONAN MODAL USAHA' }}
        </div>
    @endif

    <table class="header-meta">
        <tr>
            <td width="56%">
                @if ($isRekomendasi)
                    Hal &nbsp;&nbsp;&nbsp;&nbsp;: <strong>Permohonan Rekomendasi</strong>
                @elseif ($isUsaha)
                    <strong>Perihal : {{ $isGerobak ? 'Permohonan Bantuan Gerobak' : 'Permohonan Modal Usaha' }}</strong>
                @elseif ($isPasien)
                    Hal &nbsp;&nbsp;&nbsp;&nbsp;: <strong>Permohonan Bantuan Dana</strong>
                @else
                    Hal &nbsp;&nbsp;&nbsp;&nbsp;: <strong>{{ $sp->perihal ?? $permohonan->perihal }}</strong>
                @endif
            </td>
            <td width="44%">
                @if ($isUsaha)
                    Kepada Yth,<br>
                    <strong>{{ $kop->jabatan_penandatangan }}</strong><br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Di-<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $kop->kota_surat }}
                @else
                    Kepada<br>
                    Yth. <strong>{{ $kop->jabatan_penandatangan }}</strong><br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;di<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $kop->kota_surat }}
                @endif
            </td>
        </tr>
    </table>

    @if ($isUsaha)
        <p style="margin-bottom: 2px;">Assalamualaikum Wr. Wb.</p>
        <p style="margin-top: 0; margin-bottom: 10px;">Dengan Hormat,</p>
    @else
        <p style="margin-bottom: 6px;">Assalaamu'alaikum Warahmatullahi Wabarakatuh.</p>
        <p style="text-indent: 28px; margin-top: 0;">
            Semoga Allah senantiasa menyertai kita di setiap saat dengan kemudahan dan keberhasilan serta kebahagiaan. Amiin yaa rabbal 'aalamin.
        </p>
    @endif

    <p style="margin-bottom: 4px;">Saya yang bertanda tangan di bawah ini :</p>

    <table class="bio">
        <tr><td width="120">Nama</td><td width="12">:</td><td><strong>{{ $m->nama_lengkap }}</strong></td></tr>
        @if ($isUsaha)
            <tr><td>TTL</td><td>:</td><td>{{ $m->tempat_lahir ?: '-' }}, {{ $m->tanggal_lahir?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td>Pekerjaan</td><td>:</td><td>{{ $m->pekerjaan ?: '-' }}</td></tr>
            <tr><td>Alamat</td><td>:</td><td>{{ $alamatLengkap }}</td></tr>
            <tr><td>Hp</td><td>:</td><td>{{ $m->no_hp ?: ($permohonan->pemohon->no_hp ?? '-') }}</td></tr>
        @else
            <tr><td>Umur</td><td>:</td><td>{{ $umur }}</td></tr>
            <tr><td>Pekerjaan</td><td>:</td><td>{{ $m->pekerjaan ?: '-' }}</td></tr>
            <tr><td>Alamat Lengkap</td><td>:</td><td>{{ $alamatLengkap }}</td></tr>
            <tr><td>No. Hp</td><td>:</td><td>{{ $m->no_hp ?: ($permohonan->pemohon->no_hp ?? '-') }}</td></tr>
        @endif
    </table>

    @if ($isRekomendasi)
        <p style="text-indent: 28px;">
            Dengan ini saya mengajukan <strong><u>Permohonan Rekomendasi</u></strong> untuk pengobatan pasien oleh
            <strong>{{ $tujuanRekom }}</strong> Atas nama <strong>{{ $m->nama_lengkap }}</strong> Yang menderita sakit
            <strong>{{ $sp?->diagnosa_sakit ?: '................................' }}</strong> yang saat ini sedang
            <strong>{{ $sp?->tindakan_perawatan ?: 'dirujuk' }}</strong> ke Rumah Sakit
            <strong>{{ $sp?->rumah_sakit ?: ($permohonan->rumahSinggah?->rumah_sakit_rujukan ?: '................................') }}</strong>.
        </p>
    @elseif ($isUsaha)
        <p style="text-indent: 28px;">
            Dengan ini saya mengajukan permohonan kepada Bapak/Ibu agar sudi kiranya memberikan bantuan
            <strong>{{ $isGerobak ? 'Gerobak' : 'modal usaha' }}</strong> kepada saya, guna untuk mengembangkan usaha yang berlokasi di
            <strong>{{ $sp?->lokasi_usaha ?: $alamatLengkap }}</strong>, yang mana usaha tersebut telah saya tekuni demi membantu perekonomian didalam keluarga{{ $isModal ? ', dengan membutuhkan bantuan dana' : '' }}.
        </p>
    @else
        <p style="text-indent: 28px;">
            Dengan ini saya mengajukan Permohonan Bantuan Dana untuk pengobatan pasien atas nama
            <strong>{{ $m->nama_lengkap }}</strong> yang menderita sakit
            <strong>{{ $sp?->diagnosa_sakit ?: '................................' }}</strong>
            dan sudah di <strong>{{ $sp?->tindakan_perawatan ?: 'rawat' }}</strong>
            di Rumah sakit <strong>{{ $sp?->rumah_sakit ?: ($permohonan->rumahSinggah?->rumah_sakit_rujukan ?: '................................') }}</strong>.
        </p>
    @endif

    <p style="text-indent: 28px; margin-bottom: 4px;">
        {{ $isUsaha ? 'Sebagai bahan pertimbangan saya lampirkan :' : 'Sebagai bahan pertimbangan Bapak bersama ini kami lampirkan bahan sebagai berikut :' }}
    </p>
    <ol>
        @forelse ($permohonan->lampirans as $l)
            <li>{{ $l->nama_dokumen }}</li>
        @empty
            <li>Surat Keterangan Tidak Mampu (SKTM)</li>
            <li>Foto Copy KTP dan KK</li>
        @endforelse
    </ol>

    @if ($isUsaha)
        <p style="text-indent: 28px; margin-bottom: 4px;">
            Demikian permohonan ini saya ajukan, atas bantuan Bapak/Ibu saya ucapkan terima kasih.
        </p>
    @else
        <p style="margin-bottom: 4px;">Besar harapan kami kiranya dapat membantu biaya tersebut.</p>
        <p style="text-indent: 28px; margin-bottom: 4px;">
            Demikian permohonan ini kami buat atas bantuan Bapak sebelumnya kami ucapkan terima kasih.
        </p>
        <p style="margin-top: 0;">Wassalaamu'alaikum Warahmatullahi Wabarakatuh.</p>
    @endif

    @php
        $namaPenandatangan = ($permohonan->pemohon && filled($permohonan->pemohon->nama_lengkap) && strcasecmp(trim($permohonan->pemohon->nama_lengkap), trim($m->nama_lengkap)) !== 0)
            ? $permohonan->pemohon->nama_lengkap
            : $m->nama_lengkap;
    @endphp
    <table class="ttd">
        <tr>
            <td width="55%"></td>
            <td width="45%" style="text-align: center;">
                {{ $kop->kota_surat }}, {{ $permohonan->tanggal_pengajuan->format('d / m / Y') }}<br><br><br><br><br>
                ( <strong>{{ $namaPenandatangan }}</strong> )
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
