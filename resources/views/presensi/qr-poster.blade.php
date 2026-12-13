<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Poster QR Presensi Staf — {{ $setting->nama_kantor }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f8fafc; margin: 0; padding: 24px; text-align: center; color: #0f172a; }
        .poster { max-width: 520px; margin: 0 auto; background: #fff; border: 3px solid #005331; border-radius: 18px; padding: 32px 24px; }
        .badge { display: inline-block; background: #ecfdf5; color: #005331; border: 1px solid #a7f3d0; padding: 5px 14px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        h1 { font-size: 22px; margin: 14px 0 6px; color: #005331; }
        p { font-size: 13px; color: #475569; margin: 0 0 22px; }
        .qr-box { display: inline-block; padding: 18px; border: 2px dashed #00812E; border-radius: 16px; background: #fff; }
        .meta { margin-top: 22px; font-size: 12px; color: #334155; line-height: 1.6; }
        .print-btn { margin-top: 20px; background: #00812E; color: #fff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: bold; cursor: pointer; }
        @media print { .print-btn { display: none; } body { background: #fff; padding: 0; } }
    </style>
</head>
<body>
    <div class="poster">
        <div class="badge">SOPODATA &bull; SIM-BAZNAS KAB. SUMBAWA</div>
        <h1>PRESENSI STAF BAZNAS</h1>
        <p>{{ $setting->nama_kantor }}</p>
        <div class="qr-box">
            <div id="posterQr"></div>
        </div>
        <div class="meta">
            <strong>Cara Presensi:</strong><br>
            1. Aktifkan <strong>GPS / Lokasi</strong> di HP Anda.<br>
            2. Scan QR Code ini (atau buka menu Presensi di SIM-BAZNAS).<br>
            3. Pastikan jarak Anda berada di dalam radius <strong>{{ $setting->radius_meter }} meter</strong> dari kantor.<br>
            Jam Masuk: <strong>{{ $setting->jam_masuk }} WITA</strong> &bull; Jam Pulang: <strong>{{ $setting->jam_pulang }} WITA</strong>
        </div>
    </div>
    <button class="print-btn" onclick="window.print()">Cetak Poster QR</button>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        new QRCode(document.getElementById('posterQr'), {
            text: @json($qrScanUrl),
            width: 260,
            height: 260,
            colorDark: '#005331',
            colorLight: '#ffffff'
        });
    </script>
</body>
</html>
