<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak ID Card Staf — BAZNAS Kabupaten Sumbawa</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f1f5f9; margin: 0; padding: 24px; color: #0f172a; }
        .toolbar { max-width: 900px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center; }
        .btn { background: #00812E; color: #fff; border: none; padding: 9px 18px; border-radius: 8px; font-weight: bold; font-size: 13px; cursor: pointer; }
        .cards-grid { max-width: 900px; margin: 0 auto; display: flex; flex-wrap: wrap; gap: 18px; justify-content: center; }
        .id-card {
            width: 54mm;
            height: 86mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 14px rgba(0, 83, 49, 0.08);
            page-break-inside: avoid;
        }
        .card-header {
            background: linear-gradient(135deg, #005331 0%, #00812E 100%);
            color: #ffffff;
            padding: 10px 10px 8px;
            text-align: center;
        }
        .card-org { font-size: 9px; font-weight: bold; letter-spacing: 0.6px; color: #fde047; }
        .card-sub { font-size: 8px; opacity: 0.92; margin-top: 2px; }
        .card-body {
            flex: 1;
            padding: 12px 10px 10px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
        }
        .card-name { font-size: 12px; font-weight: 700; color: #0f172a; line-height: 1.25; }
        .card-role { font-size: 9.5px; font-weight: 600; color: #00812E; margin-top: 3px; }
        .qr-frame {
            padding: 6px;
            border: 1.5px solid #a7f3d0;
            border-radius: 8px;
            background: #ffffff;
            margin: 6px 0;
        }
        .card-foot {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 5px 8px;
            font-size: 7.5px;
            color: #64748b;
            text-align: center;
        }
        @media print {
            body { background: #fff; padding: 8mm; }
            .toolbar { display: none; }
            .id-card { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div style="font-size: 13px; font-weight: bold; color: #005331;">
            Preview Cetak ID Card Staf BAZNAS Kab. Sumbawa ({{ $pegawaiList->count() }} Kartu)
        </div>
        <button class="btn" onclick="window.print()">Cetak ID Card</button>
    </div>

    <div class="cards-grid">
        @foreach ($pegawaiList as $peg)
            @php($url = route('presensi.scan', ['pegawai_token' => $peg->qr_token]))
            <div class="id-card">
                <div class="card-header">
                    <div class="card-org">BAZNAS KAB. SUMBAWA</div>
                    <div class="card-sub">KARTU IDENTITAS &amp; PRESENSI STAF</div>
                </div>
                <div class="card-body">
                    <div>
                        <div class="card-name">{{ $peg->nama }}</div>
                        <div class="card-role">{{ $peg->jabatan ?: 'Staf Pelaksana' }}</div>
                    </div>
                    <div class="qr-frame">
                        <div class="idcard-qr" data-url="{{ $url }}"></div>
                    </div>
                    <div style="font-size: 7.5px; color: #475569;">
                        Scan QR untuk Presensi Masuk &amp; Pulang
                    </div>
                </div>
                <div class="card-foot">
                    {{ $setting->nama_kantor }}
                </div>
            </div>
        @endforeach
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        document.querySelectorAll('.idcard-qr').forEach((el) => {
            new QRCode(el, {
                text: el.dataset.url,
                width: 112,
                height: 112,
                colorDark: '#005331',
                colorLight: '#ffffff'
            });
        });
    </script>
</body>
</html>
