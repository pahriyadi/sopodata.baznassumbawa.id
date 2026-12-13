<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Presensi Staf BAZNAS Kab. Sumbawa</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 9.5px; color: #111; }
        .header { text-align: center; margin-bottom: 10px; }
        .judul { font-size: 12px; font-weight: bold; text-decoration: underline; }
        .periode { font-size: 9.5px; color: #334155; }
        table.grid { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 4px 5px; font-size: 8.5px; }
        table.grid th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    <div class="header">
        <div class="judul">REKAPITULASI PRESENSI STAF BAZNAS KABUPATEN SUMBAWA</div>
        <div class="periode">Periode: {{ \Carbon\Carbon::parse($awal)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($akhir)->format('d/m/Y') }} ({{ $setting?->nama_kantor }})</div>
    </div>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 14%;">Tanggal &amp; Jam</th>
                <th style="width: 25%;">Nama Pegawai</th>
                <th style="width: 20%;">Jabatan</th>
                <th style="width: 10%;">Jenis</th>
                <th style="width: 12%;">Status</th>
                <th style="width: 14%;">Jarak Kantor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $r)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $r->tanggal->format('d/m/Y') }} {{ $r->waktu_presensi->timezone('Asia/Makassar')->format('H:i') }}</td>
                    <td><strong>{{ $r->nama_pegawai }}</strong></td>
                    <td>{{ $r->jabatan ?: '-' }}</td>
                    <td class="text-center">{{ strtoupper($r->jenis) }}</td>
                    <td class="text-center">{{ $r->status_kehadiran }}</td>
                    <td class="text-center">{{ $r->jarak_meter }} m</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">Belum ada data presensi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
