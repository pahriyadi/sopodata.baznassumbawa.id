<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pernyataan Tata Tertib - {{ $permohonan->rumahSinggah->nomor_formulir }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.55; }
        .title { text-align: center; font-weight: bold; font-size: 12px; text-decoration: underline; margin-bottom: 6px; }
        table.bio { width: 100%; border-collapse: collapse; margin: 6px 0 10px 10px; }
        table.bio td { padding: 2px 4px; vertical-align: top; }
        ol { padding-left: 18px; margin: 6px 0 12px; }
        .ttd { margin-top: 24px; width: 100%; }
        .ttd td { width: 50%; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php $rs = $permohonan->rumahSinggah; $m = $permohonan->mustahik; @endphp

    <div class="title">SURAT PERNYATAAN MEMATUHI TATA TERTIB</div>
    <div style="font-weight: bold; margin-bottom: 6px;">Lampiran II</div>

    <p>Saya yang bertanda tangan di bawah ini:</p>
    <table class="bio">
        <tr><td width="100">Nama</td><td width="10">:</td><td><strong>{{ $m->nama_lengkap }}</strong></td></tr>
        <tr><td>NIK</td><td>:</td><td>{{ $m->nik ?: $rs->nik_penghuni }}</td></tr>
        <tr><td>Alamat</td><td>:</td><td>{{ $m->alamat }}, Desa {{ $m->desa->nama_desa ?? '-' }}, Kec. {{ $m->desa->kecamatan->nama_kecamatan ?? '-' }}</td></tr>
    </table>

    <p>Dengan ini menyatakan bersedia:</p>
    <ol>
        <li>Mematuhi seluruh tata tertib Rumah Singgah BAZNAS Kabupaten Sumbawa.</li>
        <li>Menjaga kebersihan, keamanan dan ketertiban.</li>
        <li>Menjaga seluruh fasilitas yang digunakan.</li>
        <li>Tidak merokok di dalam bangunan.</li>
        <li>Tidak membawa minuman keras, narkoba maupun senjata tajam tanpa alasan yang sah.</li>
        <li>Tidak membawa tamu menginap tanpa izin.</li>
        <li>Mengganti kerusakan fasilitas apabila terbukti disebabkan kelalaian saya.</li>
        <li>Bersedia meninggalkan rumah singgah apabila melanggar ketentuan yang berlaku.</li>
    </ol>

    <p>Demikian surat pernyataan ini dibuat dengan sebenarnya.</p>

    <table class="ttd">
        <tr>
            <td>
                {{ $kop->kota_surat }}, {{ $rs->tanggal_masuk->format('d/m/Y') }}<br><br>
                <span style="font-size: 9px; color: #475569;">Materai Rp10.000</span><br><br><br>
                <u>( <strong>{{ $rs->nama_penghuni ?: ($permohonan->pemohon?->nama_lengkap ?: $m->nama_lengkap) }}</strong> )</u>
            </td>
            <td></td>
        </tr>
    </table>
    @include('pdf.partials.footer')
</body>
</html>
