<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Penghuni Rumah Singgah - {{ $permohonan->rumahSinggah->nomor_formulir }}</title>
    <style>
        @page { margin: 20px 42px 28px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; line-height: 1.45; }
        .subkop { text-align: center; font-weight: bold; font-size: 11px; margin-bottom: 4px; }
        .title { text-align: center; font-weight: bold; font-size: 11px; margin-bottom: 12px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { padding: 2.5px 4px; vertical-align: top; }
        .chk {
            display: inline-block;
            width: 10px;
            height: 10px;
            border: 1px solid #111827;
            text-align: center;
            line-height: 10px;
            font-size: 8.5px;
            margin-right: 4px;
            vertical-align: middle;
        }
        .ttd { margin-top: 22px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $rs = $permohonan->rumahSinggah;
        $m = $permohonan->mustahik;
        $namaPendamping = ($rs->nama_penghuni && strcasecmp(trim($rs->nama_penghuni), trim($m->nama_lengkap)) !== 0)
            ? $rs->nama_penghuni
            : (($permohonan->pemohon && strcasecmp(trim($permohonan->pemohon->nama_lengkap), trim($m->nama_lengkap)) !== 0)
                ? $permohonan->pemohon->nama_lengkap
                : '-');
    @endphp

    <div class="subkop">LAMPIRAN SOP RUMAH SINGGAH BAZNAS {{ $kop->nama_daerah }}</div>
    <div style="font-weight: bold; margin-bottom: 4px;">Lampiran I</div>
    <div class="title">FORMULIR PERMOHONAN PENGHUNI</div>

    <div style="font-weight: bold; margin-bottom: 6px;">A. IDENTITAS PENGHUNI</div>
    <table class="meta">
        <tr><td width="165">Nama Lengkap</td><td width="12">:</td><td><strong>{{ $m->nama_lengkap }}</strong></td></tr>
        <tr><td>NIK</td><td>:</td><td>{{ $m->nik ?: $rs->nik_penghuni }}</td></tr>
        <tr><td>Tempat/Tanggal Lahir</td><td>:</td><td>{{ $m->tempat_lahir ?: '-' }}, {{ $m->tanggal_lahir?->format('d/m/Y') ?: '-' }}</td></tr>
        <tr>
            <td colspan="3" style="padding-top: 4px;">
                Jenis Kelamin :<br>
                <div style="margin-top: 2px;"><span class="chk">{!! $m->jenis_kelamin === 'L' ? '&#x2713;' : '&nbsp;' !!}</span> Laki-laki</div>
                <div style="margin-top: 2px;"><span class="chk">{!! $m->jenis_kelamin === 'P' ? '&#x2713;' : '&nbsp;' !!}</span> Perempuan</div>
            </td>
        </tr>
        <tr><td>Alamat Lengkap</td><td>:</td><td>{{ $m->alamat }}</td></tr>
        <tr><td>Desa/Kelurahan</td><td>:</td><td>{{ $m->desa->nama_desa ?? '-' }}</td></tr>
        <tr><td>Kecamatan</td><td>:</td><td>{{ $m->desa->kecamatan->nama_kecamatan ?? '-' }}</td></tr>
        <tr><td>Kabupaten</td><td>:</td><td>Sumbawa</td></tr>
        <tr><td>Nomor HP</td><td>:</td><td>{{ $m->no_hp ?: $rs->no_hp_penghuni }}</td></tr>
        <tr>
            <td colspan="3" style="padding-top: 4px;">
                Status :<br>
                <div style="margin-top: 2px;"><span class="chk">{!! $rs->status_penghuni === 'Pasien' ? '&#x2713;' : '&nbsp;' !!}</span> Pasien</div>
                <div style="margin-top: 2px;"><span class="chk">{!! $rs->status_penghuni === 'Pendamping' ? '&#x2713;' : '&nbsp;' !!}</span> Pendamping</div>
            </td>
        </tr>
        <tr><td>Nama Pendamping/Pasien</td><td>:</td><td>{{ $namaPendamping }}</td></tr>
        <tr><td>Hubungan</td><td>:</td><td>{{ $rs->hubungan_dengan_pasien }}</td></tr>
        <tr><td>Rumah Sakit Tujuan</td><td>:</td><td>{{ $rs->rumah_sakit_rujukan ?: '-' }}</td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td></td>
            <td>
                {{ $kop->kota_surat }}, {{ $rs->tanggal_masuk->format('d / m / Y') }}<br><br><br><br><br>
                ( <strong>{{ $rs->nama_penghuni ?: ($permohonan->pemohon?->nama_lengkap ?: $m->nama_lengkap) }}</strong> )
            </td>
        </tr>
    </table>

    @include('pdf.partials.footer')
</body>
</html>
