<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tanda Terima & Kode Tracking - {{ $permohonan->kode_tracking }}</title>
    <style>
        @page { margin: 14px 18px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.45; }
        .kop { border-bottom: 2px solid #047857; padding-bottom: 6px; margin-bottom: 10px; text-align: center; }
        .kop h1 { margin: 0; font-size: 12px; color: #047857; letter-spacing: 0.3px; }
        .kop p { margin: 1px 0 0; font-size: 9px; color: #475569; }
        .kode-box { border: 2px dashed #047857; background: #ecfdf5; padding: 10px 12px; text-align: center; margin-bottom: 10px; border-radius: 6px; }
        .kode-label { font-size: 9px; color: #065f46; text-transform: uppercase; font-weight: bold; }
        .kode-main { font-size: 18px; font-weight: bold; color: #047857; letter-spacing: 1.5px; margin: 2px 0; }
        .kode-reg { font-size: 10px; color: #334155; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.info td { padding: 2.5px 4px; vertical-align: top; }
        .guide { border: 1px solid #cbd5e1; background: #f8fafc; padding: 8px 10px; border-radius: 6px; }
        .guide-title { font-size: 10px; font-weight: bold; color: #0f172a; margin-bottom: 4px; }
        .guide ol { margin: 0; padding-left: 16px; }
        .guide li { margin-bottom: 2px; font-size: 9.5px; }
        .url-pill { font-family: DejaVu Sans Mono, monospace; font-size: 9px; background: #e2e8f0; padding: 1px 4px; border-radius: 3px; color: #0f172a; }
        .footer { margin-top: 8px; font-size: 8.5px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')
    <div style="text-align:center; font-weight:bold; font-size:10.5px; color:#005331; margin-bottom:6px;">TANDA TERIMA & PANDUAN TRACKING MANDIRI</div>

    <div class="kode-box">
        <div class="kode-label">Kode Tracking Mandiri Anda</div>
        <div class="kode-main">{{ $permohonan->kode_tracking }}</div>
        <div class="kode-reg">Nomor Registrasi: <strong>{{ $permohonan->nomor_registrasi }}</strong></div>
    </div>

    <table class="info">
        <tr>
            <td width="115">Nama Calon Mustahik</td>
            <td width="8">:</td>
            <td><strong>{{ $permohonan->mustahik->nama_lengkap }}</strong> (NIK: {{ $permohonan->mustahik->nik }})</td>
        </tr>
        <tr>
            <td>Pemohon / Pendamping</td>
            <td>:</td>
            <td>{{ $permohonan->pemohon->nama_lengkap }} ({{ $permohonan->pemohon->hubungan_mustahik }})</td>
        </tr>
        <tr>
            <td>Program / Jenis</td>
            <td>:</td>
            <td>{{ $permohonan->programBantuan->nama_program }} — {{ $permohonan->jenisPermohonan->nama_jenis }}</td>
        </tr>
        <tr>
            <td>Tanggal Registrasi</td>
            <td>:</td>
            <td>{{ $permohonan->tanggal_pengajuan->format('d/m/Y') }} | Petugas: {{ $permohonan->adminRegistrasi->name }}</td>
        </tr>
    </table>

    <div class="guide">
        <div class="guide-title">Panduan Simpel Cek Progres Berkas Secara Mandiri:</div>
        <ol>
            <li>Buka browser di HP/komputer Anda, lalu kunjungi alamat: <span class="url-pill">{{ $trackingBaseUrl }}</span></li>
            <li>Ketik <strong>Kode Tracking</strong> (<span class="url-pill">{{ $permohonan->kode_tracking }}</span>) atau <strong>Nomor Registrasi</strong> di kolom pencarian.</li>
            <li>Klik tombol <strong>"Cek Progres"</strong> untuk melihat posisi berkas Anda (Registrasi, Pleno, hingga Pencairan).</li>
            <li>Simpan lembar ini sebagai bukti resmi pengajuan permohonan di BAZNAS Kabupaten Sumbawa.</li>
        </ol>
    </div>

    <div class="footer" style="margin-bottom: 14px;">
        Dicetak pada {{ now()->format('d/m/Y H:i') }} WITA • Tautan langsung: {{ $trackingDirectUrl }}
    </div>
    @include('pdf.partials.footer')
</body>
</html>
