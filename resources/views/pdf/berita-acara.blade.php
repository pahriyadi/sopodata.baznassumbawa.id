<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Penyaluran - {{ $penyaluran->kode_penyaluran }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.6; }
        .kop { border-bottom: 3px double #047857; padding-bottom: 8px; margin-bottom: 16px; text-align: center; }
        .kop h1 { margin: 0; font-size: 14px; color: #047857; }
        .kop p { margin: 2px 0; font-size: 10px; color: #475569; }
        .title { text-align: center; margin-bottom: 16px; }
        .title h2 { margin: 0; font-size: 13px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.meta td { padding: 4px 6px; vertical-align: top; }
        .ttd { margin-top: 40px; width: 100%; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    <div class="title">
        <h2>BERITA ACARA PENYALURAN</h2>
        <div>Nomor: {{ $penyaluran->nomor_berita_acara ?: $penyaluran->kode_penyaluran }}</div>
    </div>

    <p>Pada hari ini tanggal <strong>{{ $penyaluran->tanggal_penyaluran->format('d/m/Y') }}</strong>, telah dilaksanakan penyaluran bantuan program BAZNAS Kabupaten Sumbawa dengan rincian:</p>

    <table class="meta">
        <tr><td width="160">Kode Penyaluran</td><td width="10">:</td><td>{{ $penyaluran->kode_penyaluran }}</td></tr>
        <tr><td>Nomor Registrasi</td><td>:</td><td>{{ $penyaluran->permohonan->nomor_registrasi }}</td></tr>
        <tr><td>Nama Mustahik</td><td>:</td><td><strong>{{ $penyaluran->mustahik->nama_lengkap }}</strong> (NIK: {{ $penyaluran->mustahik->nik }})</td></tr>
        <tr><td>Program & Asnaf</td><td>:</td><td>{{ $penyaluran->programBantuan->nama_program }} / {{ $penyaluran->asnaf->nama_asnaf }}</td></tr>
        <tr><td>Nominal Disalurkan</td><td>:</td><td><strong>Rp {{ number_format($penyaluran->nominal_disalurkan, 0, ',', '.') }}</strong></td></tr>
        <tr><td>Metode Penyaluran</td><td>:</td><td>{{ $penyaluran->metode_penyaluran }}</td></tr>
        <tr><td>Penerima Aktual</td><td>:</td><td>{{ $penyaluran->nama_penerima_aktual }}</td></tr>
        <tr><td>Status</td><td>:</td><td>{{ $penyaluran->status_penyaluran }}</td></tr>
    </table>

    <table class="ttd">
        <tr>
            <td>Yang Menerima,<br><br><br><br><u>{{ $penyaluran->nama_penerima_aktual }}</u></td>
            <td>Petugas Penyalur,<br><br><br><br><u>{{ $penyaluran->petugasPenyalur->name }}</u></td>
        </tr>
    </table>
    @include('pdf.partials.footer')
</body>
</html>
