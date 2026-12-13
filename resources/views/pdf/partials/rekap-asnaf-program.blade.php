@php
    $tahunIni = $rekap['tahun_ini'];
    $tahunLalu = $rekap['tahun_lalu'];
    $bulanLabel = $rekap['bulan_label'];
    $cur = $rekap['current'];
    $prev = $rekap['previous'];

    $namaKetua = $pengaturan?->nama_ketua ?: 'Syukri Rahmat, S. Ag., M. M. Inov.';
    $namaWakil3 = 'Indah Setia Ningsih, A.Ma.PDSD';

    $asnafRows = [
        ['no' => '1', 'label' => 'PENYALURAN DANA ZAKAT MAAL', 'bold' => true, 'cur' => $cur['total_zakat_maal'], 'prev' => $prev['total_zakat_maal']],
        ['no' => '1.1', 'label' => 'Penyaluran Dana Zakat Maal untuk Fakir', 'bold' => false, 'cur' => $cur['zakat_maal']['FAKIR'] ?? 0, 'prev' => $prev['zakat_maal']['FAKIR'] ?? 0],
        ['no' => '1.2', 'label' => 'Penyaluran Dana Zakat Maal untuk Miskin', 'bold' => false, 'cur' => $cur['zakat_maal']['MISKIN'] ?? 0, 'prev' => $prev['zakat_maal']['MISKIN'] ?? 0],
        ['no' => '1.3', 'label' => 'Penyaluran Dana Zakat Maal untuk Amil', 'bold' => false, 'cur' => $cur['zakat_maal']['AMIL'] ?? 0, 'prev' => $prev['zakat_maal']['AMIL'] ?? 0],
        ['no' => '1.4', 'label' => 'Penyaluran Dana Zakat Maal untuk Muallaf', 'bold' => false, 'cur' => $cur['zakat_maal']['MUALLAF'] ?? 0, 'prev' => $prev['zakat_maal']['MUALLAF'] ?? 0],
        ['no' => '1.5', 'label' => 'Penyaluran Dana Zakat Maal untuk Riqab', 'bold' => false, 'cur' => $cur['zakat_maal']['RIQAB'] ?? 0, 'prev' => $prev['zakat_maal']['RIQAB'] ?? 0],
        ['no' => '1.6', 'label' => 'Penyaluran Dana Zakat Maal untuk Gharim', 'bold' => false, 'cur' => $cur['zakat_maal']['GHARIMIN'] ?? 0, 'prev' => $prev['zakat_maal']['GHARIMIN'] ?? 0],
        ['no' => '1.7', 'label' => 'Penyaluran Dana Zakat Maal untuk Sabilillah', 'bold' => false, 'cur' => $cur['zakat_maal']['FISABILILLAH'] ?? 0, 'prev' => $prev['zakat_maal']['FISABILILLAH'] ?? 0],
        ['no' => '1.8', 'label' => 'Penyaluran Dana Zakat Maal untuk Ibnu Sabil', 'bold' => false, 'cur' => $cur['zakat_maal']['IBNU_SABIL'] ?? 0, 'prev' => $prev['zakat_maal']['IBNU_SABIL'] ?? 0],

        ['no' => '2', 'label' => 'PENYALURAN DANA ZAKAT FITRAH', 'bold' => true, 'cur' => $cur['total_zakat_fitrah'], 'prev' => $prev['total_zakat_fitrah']],
        ['no' => '2.1', 'label' => 'Penyaluran Dana Zakat Fitrah untuk Fakir', 'bold' => false, 'cur' => $cur['zakat_fitrah']['FAKIR'] ?? 0, 'prev' => $prev['zakat_fitrah']['FAKIR'] ?? 0],
        ['no' => '2.2', 'label' => 'Penyaluran Dana Zakat Fitrah untuk Miskin', 'bold' => false, 'cur' => $cur['zakat_fitrah']['MISKIN'] ?? 0, 'prev' => $prev['zakat_fitrah']['MISKIN'] ?? 0],
        ['no' => '2.3', 'label' => 'Penyaluran Dana Zakat Fitrah untuk Amil', 'bold' => false, 'cur' => $cur['zakat_fitrah']['AMIL'] ?? 0, 'prev' => $prev['zakat_fitrah']['AMIL'] ?? 0],

        ['no' => '3', 'label' => 'PENYALURAN DANA INFAK/SEDEKAH', 'bold' => true, 'cur' => $cur['total_infak'], 'prev' => $prev['total_infak']],
        ['no' => '3.1', 'label' => 'Infak/Sedekah Tidak Terikat', 'bold' => false, 'cur' => $cur['infak']['infak_tidak_terikat'] ?? 0, 'prev' => $prev['infak']['infak_tidak_terikat'] ?? 0],
        ['no' => '3.2', 'label' => 'Infak/Sedekah Terikat', 'bold' => false, 'cur' => $cur['infak']['infak_terikat'] ?? 0, 'prev' => $prev['infak']['infak_terikat'] ?? 0],
        ['no' => '3.3', 'label' => 'Infak Penyaluran', 'bold' => false, 'cur' => $cur['infak']['infak_penyaluran'] ?? 0, 'prev' => $prev['infak']['infak_penyaluran'] ?? 0],
        ['no' => '3.4', 'label' => 'CSR', 'bold' => false, 'cur' => $cur['infak']['csr'] ?? 0, 'prev' => $prev['infak']['csr'] ?? 0],
        ['no' => '3.5', 'label' => 'Kurban', 'bold' => false, 'cur' => $cur['infak']['kurban'] ?? 0, 'prev' => $prev['infak']['kurban'] ?? 0],
        ['no' => '3.6', 'label' => 'Fidyah', 'bold' => false, 'cur' => $cur['infak']['fidyah'] ?? 0, 'prev' => $prev['infak']['fidyah'] ?? 0],
        ['no' => '3.7', 'label' => 'DSKL', 'bold' => false, 'cur' => $cur['infak']['dskl'] ?? 0, 'prev' => $prev['infak']['dskl'] ?? 0],
        ['no' => '3.8', 'label' => 'Infak/Sedekah untuk Amil (Hak Amil seluruh jenis Infak/Sedekah dan DSKL serta Penyaluran Infak Operasional)', 'bold' => false, 'cur' => $cur['infak']['infak_amil'] ?? 0, 'prev' => $prev['infak']['infak_amil'] ?? 0],
    ];

    $ikkRows = [
        ['no' => '1', 'label' => 'Data Peningkatan Kualitas Kesejahteraan Ekonomi', 'bold' => true],
        ['no' => '1.1', 'label' => 'Jumlah Mustahik Penerima Pendistribusian', 'bold' => false],
        ['no' => '1.2', 'label' => 'Jumlah Mustahik Penerima Pendayagunaan', 'bold' => false],
        ['no' => '1.3', 'label' => 'Jumlah Mustahik dengan NRM SiMBA', 'bold' => false],
        ['no' => '1.4', 'label' => 'Jumlah Desa Penerima Penyaluran (Pendistribusian dan Pendayagunaan)', 'bold' => false],
        ['no' => '1.5', 'label' => 'Jumlah Desa dengan Program Pendayagunaan', 'bold' => false],
        ['no' => '1.6', 'label' => 'Mustahik Perorangan yang Dikeluarkan dari Garis Kemiskinan', 'bold' => false],
        ['no' => '1.7', 'label' => 'Mustahik yang Menjadi Muzaki', 'bold' => false],
        ['no' => '2', 'label' => 'Realisasi Program Prioritas Nasional', 'bold' => true],
        ['no' => '2.01', 'label' => 'Jumlah Unit Program Siaga Bencana', 'bold' => false],
        ['no' => '2.02', 'label' => 'Jumlah Rumah Sehat/Klinik Pratama', 'bold' => false],
        ['no' => '2.03', 'label' => 'Jumlah Unit RTLH', 'bold' => false],
        ['no' => '2.04', 'label' => 'Jumlah Desa/Kelurahan dengan Program RTLH', 'bold' => false],
        ['no' => '2.05', 'label' => 'Jumlah Unit Z-Mart', 'bold' => false],
        ['no' => '2.06', 'label' => 'Jumlah Desa/Kelurahan dengan Program Z-Mart', 'bold' => false],
        ['no' => '2.07', 'label' => 'Jumlah Unit Z-Chicken', 'bold' => false],
        ['no' => '2.08', 'label' => 'Jumlah Desa/Kelurahan dengan Program Z-Chicken', 'bold' => false],
        ['no' => '2.09', 'label' => 'Jumlah Unit Program Zakat Microfinance', 'bold' => false],
        ['no' => '2.10', 'label' => 'Jumlah Desa/Kelurahan dengan Program Zakat Microfinance', 'bold' => false],
        ['no' => '2.11', 'label' => 'Jumlah Mustahik Penerima Penyaluran Beasiswa', 'bold' => false],
        ['no' => '2.12', 'label' => 'Jumlah Mustahik Penerima Penyaluran Santripreneur', 'bold' => false],
        ['no' => '2.13', 'label' => 'Jumlah Desa/Kampung Zakat', 'bold' => false],
        ['no' => '2.14', 'label' => 'Jumlah Orang Terentaskan dari Kemiskinan Ekstrim dan Stunting', 'bold' => false],
    ];
@endphp

{{-- HALAMAN 1: DATA PENYALURAN BERDASARKAN ASNAF & HEWAN KURBAN --}}
@if (! empty($pageBreakBeforeAsnaf))
    <div class="page-break"></div>
@endif
<div class="rekap-header">
    <div class="instansi">BAZNAS KAB. SUMBAWA</div>
    <div class="judul">DATA PENYALURAN BERDASARKAN ASNAF</div>
    <div class="periode">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
</div>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">PENYALURAN BERDASARKAN JENIS DANA DAN ASNAF</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Jenis Dana dan Asnaf Zakat</th>
            <th style="width: 20%;">{{ $tahunIni }}</th>
            <th style="width: 20%;">{{ $tahunLalu }}</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($asnafRows as $row)
            <tr class="{{ $row['bold'] ? 'fw-bold' : '' }}">
                <td class="text-center">{{ $row['no'] }}</td>
                <td>{{ $row['label'] }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($row['cur'], 0, ',', '.') }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($row['prev'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="fw-bold">
            <td colspan="2" class="text-center">TOTAL PENYALURAN ASNAF</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($cur['total_asnaf'], 0, ',', '.') }}</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($prev['total_asnaf'], 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">PENYALURAN HEWAN KURBAN</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Penyaluran Hewan Kurban</th>
            <th style="width: 20%;">{{ $tahunIni }} (Ekor)</th>
            <th style="width: 20%;">{{ $tahunLalu }} (Ekor)</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="text-center">1</td>
            <td>Sapi/Kerbau</td>
            <td class="right">{{ number_format($cur['kurban']['sapi_kerbau'] ?? 0, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($prev['kurban']['sapi_kerbau'] ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="text-center">2</td>
            <td>Domba/Kambing</td>
            <td class="right">{{ number_format($cur['kurban']['domba_kambing'] ?? 0, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($prev['kurban']['domba_kambing'] ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr class="fw-bold">
            <td colspan="2" class="text-center">TOTAL PENYALURAN HEWAN KURBAN</td>
            <td class="right">{{ number_format($cur['kurban']['total'] ?? 0, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($prev['kurban']['total'] ?? 0, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<div class="pimpinan-sign">
    <div>{{ $tanggalSignText }}</div>
    <div class="jabatan">PIMPINAN,</div>
    <table style="width: 100%; margin-top: 38px; border-collapse: collapse;">
        <tr>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaKetua }})</div>
                <div style="font-weight: bold;">KETUA</div>
            </td>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaWakil3 }})</div>
                <div style="font-weight: bold;">WAKIL KETUA 3</div>
            </td>
        </tr>
    </table>
</div>

{{-- HALAMAN 2: DATA PENYALURAN BERDASARKAN PROGRAM --}}
<div class="page-break"></div>
<div class="rekap-header">
    <div class="instansi">BAZNAS KAB. SUMBAWA</div>
    <div class="judul">DATA PENYALURAN BERDASARKAN PROGRAM</div>
    <div class="periode">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
</div>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">PENYALURAN BERDASARKAN BIDANG PROGRAM</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Bidang Program</th>
            <th style="width: 20%;">{{ $tahunIni }}</th>
            <th style="width: 20%;">{{ $tahunLalu }}</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rekap['bidang_list'] as $bidang)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>{{ $bidang }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($cur['bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($prev['bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="fw-bold">
            <td colspan="2" class="text-center">TOTAL PENYALURAN BERDASARKAN BIDANG PROGRAM</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($cur['total_bidang'], 0, ',', '.') }}</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($prev['total_bidang'], 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">PENYALURAN DANA TITIPAN BERDASARKAN BIDANG PROGRAM</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Bidang Program</th>
            <th style="width: 20%;">{{ $tahunIni }}</th>
            <th style="width: 20%;">{{ $tahunLalu }}</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rekap['bidang_list'] as $bidang)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>{{ $bidang }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($cur['bidang_titipan'][$bidang] ?? 0, 0, ',', '.') }}</td>
                <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($prev['bidang_titipan'][$bidang] ?? 0, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="fw-bold">
            <td colspan="2" class="text-center">TOTAL PENYALURAN DANA TITIPAN BERDASARKAN BIDANG PROGRAM</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($cur['total_bidang_titipan'], 0, ',', '.') }}</td>
            <td class="rp-cell"><span class="rp-prefix">Rp</span>{{ number_format($prev['total_bidang_titipan'], 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<div class="pimpinan-sign">
    <div>{{ $tanggalSignText }}</div>
    <div class="jabatan">PIMPINAN,</div>
    <table style="width: 100%; margin-top: 38px; border-collapse: collapse;">
        <tr>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaKetua }})</div>
                <div style="font-weight: bold;">KETUA</div>
            </td>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaWakil3 }})</div>
                <div style="font-weight: bold;">WAKIL KETUA 3</div>
            </td>
        </tr>
    </table>
</div>

{{-- HALAMAN 3: DATA MUSTAHIK DAN IKK PENYALURAN --}}
<div class="page-break"></div>
<div class="rekap-header">
    <div class="instansi">BAZNAS KAB. SUMBAWA</div>
    <div class="judul">DATA MUSTAHIK DAN IKK PENYALURAN</div>
    <div class="periode">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
</div>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">MUSTAHIK PER BIDANG PROGRAM</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Bidang Program</th>
            <th style="width: 20%;">{{ $tahunIni }}</th>
            <th style="width: 20%;">{{ $tahunLalu }}</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rekap['bidang_list'] as $bidang)
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td>{{ $bidang }}</td>
                <td class="right">{{ number_format($cur['mustahik_bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($prev['mustahik_bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        <tr class="fw-bold">
            <td colspan="2" class="text-center">TOTAL</td>
            <td class="right">{{ number_format($cur['total_mustahik_bidang'] ?? 0, 0, ',', '.') }}</td>
            <td class="right">{{ number_format($prev['total_mustahik_bidang'] ?? 0, 0, ',', '.') }}</td>
        </tr>
    </tbody>
</table>

<table class="rekap">
    <thead>
        <tr>
            <th colspan="4">DATA INDIKATOR KINERJA KUNCI PENYALURAN NASIONAL</th>
        </tr>
        <tr>
            <th rowspan="2" style="width: 6%;">No.</th>
            <th rowspan="2" style="width: 54%; text-align: left;">Keterangan</th>
            <th style="width: 20%;">{{ $tahunIni }}</th>
            <th style="width: 20%;">{{ $tahunLalu }}</th>
        </tr>
        <tr>
            <th>{{ $bulanLabel }}</th>
            <th>{{ $bulanLabel }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($ikkRows as $row)
            <tr class="{{ $row['bold'] ? 'fw-bold' : '' }}">
                <td class="text-center">{{ $row['no'] }}</td>
                <td>{{ $row['label'] }}</td>
                <td class="right">{{ number_format($cur['ikk'][$row['no']] ?? 0, 0, ',', '.') }}</td>
                <td class="right">{{ number_format($prev['ikk'][$row['no']] ?? 0, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="pimpinan-sign">
    <div>{{ $tanggalSignText }}</div>
    <div class="jabatan">PIMPINAN,</div>
    <table style="width: 100%; margin-top: 38px; border-collapse: collapse;">
        <tr>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaKetua }})</div>
                <div style="font-weight: bold;">KETUA</div>
            </td>
            <td style="width: 50%; text-align: center; border: none; padding: 0;">
                <div style="font-weight: bold; text-decoration: underline;">({{ $namaWakil3 }})</div>
                <div style="font-weight: bold;">WAKIL KETUA 3</div>
            </td>
        </tr>
    </table>
</div>
