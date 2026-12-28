<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Presensi BAZNAS Kab. Sumbawa</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 9.5px; color: #111; }
        .header { text-align: center; margin-bottom: 10px; }
        .judul { font-size: 12px; font-weight: bold; text-decoration: underline; }
        .periode { font-size: 9.5px; color: #334155; margin-top: 2px; }
        .info-box { border: 1px solid #334155; background: #f8fafc; padding: 6px 8px; margin-bottom: 10px; font-size: 9px; }
        .section-title { font-size: 10px; font-weight: bold; background: #005331; color: #fff; padding: 4px 7px; margin-top: 12px; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 0; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 3.5px 5px; font-size: 8.5px; }
        table.grid th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .summary-bar { margin-top: 10px; border: 1px solid #111; padding: 6px 8px; background: #f8fafc; font-size: 8.5px; }
        .ttd-wrap { width: 100%; margin-top: 18px; }
        .ttd-wrap td { border: none; font-size: 9px; vertical-align: top; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    <div class="header">
        <div class="judul">
            {{ $selectedPegawai ? 'REKAPITULASI PRESENSI PERORANGAN BAZNAS KABUPATEN SUMBAWA' : 'REKAPITULASI PRESENSI PIMPINAN & STAF BAZNAS KABUPATEN SUMBAWA' }}
        </div>
        <div class="periode">
            Periode: {{ \Carbon\Carbon::parse($awal)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($akhir)->format('d/m/Y') }}
            @if ($setting?->nama_kantor) &bull; {{ $setting->nama_kantor }} @endif
            @if (!empty($kategori) && isset($categoryMeta[$kategori])) &bull; Kategori: {{ $categoryMeta[$kategori] }} @endif
        </div>
    </div>

    @if ($selectedPegawai)
        <div class="info-box">
            <strong>Nama Pegawai:</strong> {{ $selectedPegawai->nama }} &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Jabatan:</strong> {{ $selectedPegawai->jabatan ?: '-' }} &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Total Tercatat:</strong> {{ $records->count() }} log
            ({{ $records->where('jenis', 'masuk')->where('status_kehadiran', 'Tepat Waktu')->count() }} Tepat Waktu,
             {{ $records->where('jenis', 'masuk')->where('status_kehadiran', 'Terlambat')->count() }} Terlambat,
             {{ $records->whereIn('status_kehadiran', ['Izin', 'Sakit', 'Dinas Luar'])->count() }} Izin/Sakit/DL,
             {{ $records->where('jenis', 'pulang')->count() }} Pulang)
        </div>

        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Tanggal &amp; Jam</th>
                    <th style="width: 10%;">Jenis</th>
                    <th style="width: 14%;">Status</th>
                    <th style="width: 16%;">Metode</th>
                    <th style="width: 10%;">Jarak</th>
                    <th style="width: 30%;">Catatan / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $r)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="text-center">{{ $r->tanggal->format('d/m/Y') }} {{ $r->waktu_presensi->timezone('Asia/Makassar')->format('H:i') }}</td>
                        <td class="text-center">{{ strtoupper($r->jenis) }}</td>
                        <td class="text-center">{{ $r->status_kehadiran }}</td>
                        <td class="text-center">{{ strtoupper(str_replace('_', ' ', $r->metode ?? 'qr')) }}</td>
                        <td class="text-center">{{ $r->jarak_meter }} m</td>
                        <td>{{ $r->catatan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Belum ada data presensi untuk pegawai ini pada periode tersebut.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        @php($sectionNo = 0)
        @forelse ($groupedRecords as $group)
            @php($sectionNo++)
            <div class="section-title">
                {{ chr(64 + $sectionNo) }}. {{ strtoupper($group['label']) }} ({{ $group['items']->count() }} Catatan)
            </div>
            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 13%;">Tanggal &amp; Jam</th>
                        <th style="width: 22%;">Nama</th>
                        <th style="width: 20%;">Jabatan</th>
                        <th style="width: 9%;">Jenis</th>
                        <th style="width: 12%;">Status</th>
                        <th style="width: 11%;">Metode</th>
                        <th style="width: 8%;">Jarak</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['items'] as $r)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center">{{ $r->tanggal->format('d/m/Y') }} {{ $r->waktu_presensi->timezone('Asia/Makassar')->format('H:i') }}</td>
                            <td><strong>{{ $r->nama_pegawai }}</strong></td>
                            <td>{{ $r->jabatan ?: '-' }}</td>
                            <td class="text-center">{{ strtoupper($r->jenis) }}</td>
                            <td class="text-center">{{ $r->status_kehadiran }}</td>
                            <td class="text-center">{{ strtoupper(str_replace('_', ' ', $r->metode ?? 'qr')) }}</td>
                            <td class="text-center">{{ $r->jarak_meter }} m</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <table class="grid" style="margin-top: 8px;">
                <tbody>
                    <tr><td class="text-center">Belum ada data presensi pada periode ini.</td></tr>
                </tbody>
            </table>
        @endforelse

        @if ($records->isNotEmpty())
            <div class="summary-bar">
                <strong>Ringkasan Total Keseluruhan:</strong>
                {{ $records->count() }} catatan &bull;
                Tepat Waktu: {{ $records->where('jenis', 'masuk')->where('status_kehadiran', 'Tepat Waktu')->count() }} &bull;
                Terlambat: {{ $records->where('jenis', 'masuk')->where('status_kehadiran', 'Terlambat')->count() }} &bull;
                Izin/Sakit/Dinas Luar: {{ $records->whereIn('status_kehadiran', ['Izin', 'Sakit', 'Dinas Luar'])->count() }} &bull;
                Pulang: {{ $records->where('jenis', 'pulang')->count() }}
            </div>
        @endif
    @endif

    <table class="ttd-wrap">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%; text-align: center;">
                {{ $pengaturan?->kota_surat ?: 'Sumbawa Besar' }}, {{ now('Asia/Makassar')->translatedFormat('d F Y') }}<br>
                {{ $pengaturan?->jabatan_penandatangan ?: 'Ketua BAZNAS Kabupaten Sumbawa' }}<br><br><br><br>
                <strong><u>{{ $pengaturan?->nama_ketua ?: 'Pimpinan BAZNAS Kab. Sumbawa' }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
