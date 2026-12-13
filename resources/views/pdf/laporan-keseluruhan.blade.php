<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Lengkap Aktivitas & Keuangan BAZNAS</title>
    <style>
        @page { margin: 14mm 14mm 16mm 14mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 9.5px; color: #111; line-height: 1.35; }
        .header { text-align: center; margin-bottom: 10px; }
        .judul { font-size: 12px; font-weight: bold; text-decoration: underline; }
        .periode { font-size: 9.5px; color: #334155; margin-top: 2px; }
        h3 { font-size: 10px; margin: 10px 0 4px 0; text-transform: uppercase; color: #005331; }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 3.5px 5px; font-size: 8.5px; vertical-align: top; }
        table.grid th { background-color: #f1f5f9; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; white-space: nowrap; }
        .fw-bold { font-weight: bold; }
        .sign-box { margin-top: 18px; width: 100%; page-break-inside: avoid; }
        .sign-box td { width: 50%; text-align: center; vertical-align: top; font-size: 9px; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $namaKetua = $pengaturan?->nama_ketua ?: 'Syukri Rahmat, S. Ag., M. M. Inov.';
        $namaWakil3 = 'Indah Setia Ningsih, A.Ma.PDSD';
    @endphp

    <div class="header">
        <div class="judul">LAPORAN LENGKAP AKTIVITAS, PENYALURAN &amp; DANA AMIL</div>
        <div class="periode">Periode: {{ $periodeAwalText }} s/d {{ $periodeAkhirText }}</div>
    </div>

    <h3>I. Ringkasan Eksekutif</h3>
    <table class="grid">
        <tr>
            <td style="width: 25%;"><strong>Permohonan Masuk:</strong><br>{{ $permohonans->count() }} berkas</td>
            <td style="width: 25%;"><strong>Penyaluran Reguler &amp; Kolektif:</strong><br>Rp {{ number_format($totalPenyaluranReguler + $totalKolektifNominal, 0, ',', '.') }}</td>
            <td style="width: 25%;"><strong>Dana Amil Dicairkan:</strong><br>Rp {{ number_format($totalDanaAmilDicairkan, 0, ',', '.') }}</td>
            <td style="width: 25%;"><strong>Perjalanan Dinas (SPPD):</strong><br>{{ $sppds->count() }} SPPD (Rp {{ number_format($totalSppdBiaya, 0, ',', '.') }})</td>
        </tr>
        <tr>
            <td><strong>Rapat Pleno:</strong> {{ $plenos->count() }} kali</td>
            <td><strong>Closing Mingguan:</strong> Rp {{ number_format($totalClosingMingguan, 0, ',', '.') }}</td>
            <td><strong>Closing Harian:</strong> Rp {{ number_format($totalClosingHarian, 0, ',', '.') }}</td>
            <td><strong>Berita Acara Kegiatan:</strong> {{ $beritaAcaras->count() }} dokumen</td>
        </tr>
    </table>

    <h3>II. Ringkasan Klasifikasi Sumber Dana &amp; Dana Amil</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 50%;">Sumber Dana (Closing Transaksi)</th>
                <th style="width: 15%;">Item</th>
                <th style="width: 35%;">Total Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapSumberDana as $sd)
                <tr>
                    <td class="fw-bold">{{ $sd['label'] }}</td>
                    <td class="text-center">{{ $sd['jumlah'] }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($sd['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center">Belum ada transaksi closing.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th style="width: 45%;">Kategori Penggunaan Dana Amil</th>
                <th style="width: 15%;">Surat</th>
                <th style="width: 20%;">Dicairkan</th>
                <th style="width: 20%;">Total Pengajuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekapKategoriAmil as $kat)
                <tr>
                    <td class="fw-bold">{{ $kat['kategori'] }}</td>
                    <td class="text-center">{{ $kat['jumlah'] }}</td>
                    <td class="text-right">Rp {{ number_format($kat['dicairkan'], 0, ',', '.') }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($kat['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center">Tidak ada pengajuan Dana Amil pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>III. Rekap Penyaluran per Program &amp; Asnaf</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 55%;">Program Bantuan</th>
                <th style="width: 15%;">Penerima</th>
                <th style="width: 30%;">Nominal Disalurkan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rekapProgram as $rp)
                <tr>
                    <td>{{ $rp['nama'] }}</td>
                    <td class="text-center">{{ $rp['jumlah'] }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($rp['total'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>IV. Daftar Perjalanan Dinas (SPPD) &amp; Berita Acara Kegiatan</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 18%;">Tanggal &amp; Nomor</th>
                <th style="width: 25%;">Jenis Aktivitas</th>
                <th style="width: 37%;">Keterangan / Tujuan</th>
                <th style="width: 20%;">Biaya / Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sppds as $s)
                <tr>
                    <td>{{ $s->tanggal_berangkat?->format('d/m/Y') }}<br><strong>{{ $s->nomor_sppd }}</strong></td>
                    <td>SPPD {{ $s->kategori_perjalanan ?? 'Dalam Daerah' }} ({{ $s->sumber_dana }})</td>
                    <td>{{ $s->pegawai_nama }} &rarr; {{ $s->tempat_tujuan }} ({{ $s->lama_hari }} hari)</td>
                    <td class="text-right">Rp {{ number_format((float) $s->biaya_perjalanan, 0, ',', '.') }} ({{ $s->status_sppd }})</td>
                </tr>
            @endforeach
            @foreach ($beritaAcaras as $ba)
                <tr>
                    <td>{{ $ba->tanggal_kegiatan?->format('d/m/Y') }}<br><strong>{{ $ba->nomor_berita_acara }}</strong></td>
                    <td>Berita Acara ({{ $ba->jenis_kegiatan }})</td>
                    <td>{{ $ba->nama_kegiatan }} — {{ $ba->tempat_kegiatan }}</td>
                    <td class="text-center">Terdokumentasi</td>
                </tr>
            @endforeach
            @if ($sppds->isEmpty() && $beritaAcaras->isEmpty())
                <tr><td colspan="4" class="text-center">Tidak ada SPPD atau Berita Acara Kegiatan pada periode ini.</td></tr>
            @endif
        </tbody>
    </table>

    <table class="sign-box">
        <tr>
            <td>
                Mengetahui,<br>
                Ketua BAZNAS Kab. Sumbawa
                <br><br><br><br>
                <strong><u>{{ $namaKetua }}</u></strong>
            </td>
            <td>
                Sumbawa Besar, {{ $tanggalSignText }}<br>
                Wakil Ketua III (Bid. Keuangan &amp; SDM)
                <br><br><br><br>
                <strong><u>{{ $namaWakil3 }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>
