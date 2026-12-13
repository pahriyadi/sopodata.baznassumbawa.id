<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Lengkap Penyaluran - {{ $periodeAwalText }} s.d. {{ $periodeAkhirText }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 14mm 14mm 14mm 14mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .page-break { page-break-before: always; }

        .rekap-header {
            text-align: center;
            margin-bottom: 12px;
            line-height: 1.35;
        }
        .rekap-header .instansi {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .rekap-header .judul {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .rekap-header .periode {
            font-size: 9.5px;
        }

        table.rekap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.rekap th,
        table.rekap td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: middle;
            font-size: 9px;
        }
        table.rekap th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
        }
        .fw-bold { font-weight: bold; }
        .text-center { text-align: center; }
        .right { text-align: right !important; }
        .rp-cell {
            position: relative;
            text-align: right;
            white-space: nowrap;
        }
        .rp-prefix {
            float: left;
        }
        .pimpinan-sign {
            margin-top: 24px;
            text-align: center;
            font-size: 9.5px;
            page-break-inside: avoid;
        }
        .pimpinan-sign .jabatan {
            font-weight: bold;
            margin-top: 6px;
        }
        table.detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.detail-table th,
        table.detail-table td {
            border: 1px solid #000000;
            padding: 4px 5px;
            vertical-align: top;
            font-size: 8.5px;
        }
        table.detail-table th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @include('pdf.partials.rekap-asnaf-program', [
        'rekap' => $rekap,
        'pengaturan' => $pengaturan ?? null,
        'periodeAwalText' => $periodeAwalText,
        'periodeAkhirText' => $periodeAkhirText,
        'tanggalSignText' => $tanggalSignText,
        'pageBreakBeforeAsnaf' => false,
    ])

    {{-- HALAMAN 3: LAMPIRAN RINCIAN PENYALURAN --}}
    <div class="page-break"></div>
    <div class="rekap-header">
        <div class="instansi">BAZNAS KAB. SUMBAWA</div>
        <div class="judul">LAMPIRAN RINCIAN PENYALURAN BANTUAN</div>
        <div class="periode">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
    </div>

    <table class="detail-table">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 15%;">Kode &amp; Tanggal</th>
                <th style="width: 22%;">Mustahik Resmi</th>
                <th style="width: 18%;">Bidang &amp; Program</th>
                <th style="width: 18%;">Asnaf &amp; Jenis Dana</th>
                <th style="width: 9%;">Metode</th>
                <th style="width: 14%;">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($penyalurans as $pen)
                @php
                    $closingItem = $pen->permohonan?->closingItem;
                    $bidang = \App\Support\RekapPenyaluranHelper::resolveBidangProgram($pen->programBantuan);
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        <div class="fw-bold">{{ $pen->kode_penyaluran }}</div>
                        <div>{{ $pen->tanggal_penyaluran->format('d/m/Y') }}</div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $pen->mustahik->nama_lengkap }}</div>
                        <div>NIK: {{ $pen->mustahik->nik }}</div>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $bidang }}</div>
                        <div>{{ $pen->programBantuan->nama_program }}</div>
                    </td>
                    <td>
                        <div>{{ $pen->asnaf->nama_asnaf ?? '-' }}</div>
                        <div>{{ $closingItem?->jenis_dana_label ?? 'Zakat Maal' }}{{ $closingItem?->is_dana_titipan ? ' (Titipan)' : '' }}</div>
                    </td>
                    <td class="text-center">{{ $pen->metode_penyaluran }}</td>
                    <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format((float) $pen->nominal_disalurkan, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 12px;">Belum ada data penyaluran final (Selesai) pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="fw-bold">
                <td colspan="6" class="text-center">TOTAL PENYALURAN PERIODE INI ({{ $penyalurans->count() }} TRANSAKSI)</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format((float) $penyalurans->sum('nominal_disalurkan'), 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
