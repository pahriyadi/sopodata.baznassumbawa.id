<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penggunaan Dana Amil - {{ $periodeAwalText }} s.d. {{ $periodeAkhirText }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 14mm 18mm 14mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
            line-height: 1.35;
        }
        .header .judul {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .header .periode {
            font-size: 9px;
        }
        table.summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.summary td {
            border: 1px solid #000000;
            padding: 4px 6px;
            font-size: 8.5px;
        }
        table.laporan {
            width: 100%;
            border-collapse: collapse;
        }
        table.laporan th,
        table.laporan td {
            border: 1px solid #000000;
            padding: 4px 5px;
            vertical-align: top;
            font-size: 8.5px;
        }
        table.laporan th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }
        table.laporan tr {
            page-break-inside: avoid;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .rp-cell {
            text-align: right;
            white-space: nowrap;
        }
        .rp-prefix {
            float: left;
        }
        ol.rincian {
            margin: 2px 0 0 14px;
            padding: 0;
        }
        ol.rincian li {
            margin-bottom: 1px;
        }
        .pimpinan-sign {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    @include('pdf.partials.kop')

    @php
        $namaKetua = $pengaturan?->nama_ketua ?: 'Syukri Rahmat, S. Ag., M. M. Inov.';
        $namaWakil3 = 'Indah Setia Ningsih, A.Ma.PDSD';
    @endphp

    <div class="header">
        <div class="judul">LAPORAN PENGGUNAAN DANA AMIL</div>
        <div class="periode">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}{{ $statusFilter ? ' (Status: '.$statusFilter.')' : '' }}</div>
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Pengajuan:</strong> {{ $pengajuans->count() }} Surat</td>
            <td><strong>Disetujui (Belum Cair):</strong> Rp {{ number_format($totalDisetujui, 0, ',', '.') }}</td>
            <td><strong>Sudah Dicairkan:</strong> Rp {{ number_format($totalDicairkan, 0, ',', '.') }}</td>
            <td><strong>Total Nominal:</strong> Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if ($rekapKategori->isNotEmpty())
        <table class="laporan" style="margin-bottom: 10px;">
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
                    <th style="width: 40%;">Ringkasan per Kategori Pengeluaran</th>
                    <th style="width: 10%;">Surat</th>
                    <th style="width: 15%;">Disetujui</th>
                    <th style="width: 15%;">Dicairkan</th>
                    <th style="width: 15%;">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapKategori as $kat)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="fw-bold">{{ $kat['kategori'] }}</td>
                        <td class="text-center">{{ $kat['jumlah_surat'] }}</td>
                        <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($kat['total_disetujui'], 0, ',', '.') }}</td>
                        <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($kat['total_dicairkan'], 0, ',', '.') }}</td>
                        <td class="rp-cell fw-bold"><span class="rp-prefix">Rp</span>{{ number_format($kat['total_nominal'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #ecfdf5;">
                    <td colspan="2" class="text-center fw-bold">TOTAL</td>
                    <td class="text-center fw-bold">{{ $pengajuans->count() }}</td>
                    <td class="rp-cell fw-bold"><span class="rp-prefix">Rp</span>{{ number_format($totalDisetujui, 0, ',', '.') }}</td>
                    <td class="rp-cell fw-bold"><span class="rp-prefix">Rp</span>{{ number_format($totalDicairkan, 0, ',', '.') }}</td>
                    <td class="rp-cell fw-bold"><span class="rp-prefix">Rp</span>{{ number_format($totalNominal, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <table class="laporan">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 17%;">Nomor &amp; Tanggal</th>
                <th style="width: 34%;">Perihal &amp; Rincian Kebutuhan</th>
                <th style="width: 15%;">Diajukan Oleh</th>
                <th style="width: 15%;">Status &amp; Catatan</th>
                <th style="width: 15%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengajuans as $p)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        <div class="fw-bold">{{ $p->nomor_surat }}</div>
                        <div>{{ $p->tanggal_surat->format('d/m/Y') }}</div>
                    </td>
                    <td>
                        @if ($p->kategori_pengeluaran)
                            <div style="font-size: 8.5px; color: #475569; font-weight: bold;">[{{ $p->kategori_pengeluaran }}]</div>
                        @endif
                        <div class="fw-bold">{{ $p->perihal }}</div>
                        <ol class="rincian">
                            @foreach ($p->daftar_kebutuhan ?? [] as $item)
                                <li>
                                    {{ $item['uraian'] ?? '' }}
                                    @if (! empty($item['nominal']))
                                        (Rp {{ number_format((float) $item['nominal'], 0, ',', '.') }})
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $p->pengaju_nama }}</div>
                        <div>{{ $p->pengaju_jabatan }}</div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $p->status_pengajuan }}</div>
                        @if ($p->catatan_ketua)
                            <div>{{ $p->catatan_ketua }}</div>
                        @endif
                    </td>
                    <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format((float) $p->total_nominal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 12px;">Belum ada data pengajuan Dana Amil pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="fw-bold">
                <td colspan="5" class="text-center">TOTAL PENGGUNAAN DANA AMIL ({{ $pengajuans->count() }} PENGAJUAN)</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($totalNominal, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="pimpinan-sign">
        <div>{{ $tanggalSignText }}</div>
        <div style="font-weight: bold; margin-top: 4px;">PIMPINAN,</div>
        <table style="width: 100%; margin-top: 36px; border-collapse: collapse;">
            <tr>
                <td style="width: 50%; text-align: center; border: none;">
                    <div style="font-weight: bold; text-decoration: underline;">({{ $namaKetua }})</div>
                    <div style="font-weight: bold;">KETUA</div>
                </td>
                <td style="width: 50%; text-align: center; border: none;">
                    <div style="font-weight: bold; text-decoration: underline;">({{ $namaWakil3 }})</div>
                    <div style="font-weight: bold;">WAKIL KETUA 3</div>
                </td>
            </tr>
        </table>
    </div>

    @include('pdf.partials.footer')
</body>
</html>
