@extends('layouts.app')

@section('title', 'Laporan Lengkap Penyaluran — SopoData')
@section('header', 'Laporan Lengkap Penyaluran (Asnaf & Bidang Program)')

@section('content')
@php
    $tahunIni = $rekap['tahun_ini'];
    $tahunLalu = $rekap['tahun_lalu'];
    $bulanLabel = $rekap['bulan_label'];
    $cur = $rekap['current'];
    $prev = $rekap['previous'];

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
@endphp

<!-- Filter Periode & Tombol Cetak -->
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <form method="GET" action="{{ route('penyaluran.laporan') }}" class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" value="{{ $tanggalAwal->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                Terapkan Periode
            </button>
            <a href="{{ route('penyaluran.laporan', ['tanggal_awal' => now()->format('Y-m-d'), 'tanggal_akhir' => now()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Hari Ini
            </a>
            <a href="{{ route('penyaluran.laporan', ['tanggal_awal' => now()->startOfMonth()->format('Y-m-d'), 'tanggal_akhir' => now()->endOfMonth()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Bulan Ini
            </a>
            <a href="{{ route('penyaluran.laporan', ['tanggal_awal' => now()->startOfYear()->format('Y-m-d'), 'tanggal_akhir' => now()->endOfYear()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Tahun Ini
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('penyaluran.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Kembali
            </a>
            <a href="{{ route('penyaluran.laporan.preview', ['tanggal_awal' => $tanggalAwal->format('Y-m-d'), 'tanggal_akhir' => $tanggalAkhir->format('Y-m-d')]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="file-text" class="h-4 w-4"></i>
                Preview &amp; Cetak PDF Laporan Lengkap
            </a>
        </div>
    </form>
</div>

<!-- Ringkasan KPI -->
<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Penyaluran Final ({{ $tahunIni }})</div>
        <div class="mt-1 text-lg font-bold text-[#005331]">Rp {{ number_format($cur['total_asnaf'], 0, ',', '.') }}</div>
        <div class="mt-0.5 text-[11px] text-slate-500">{{ $penyalurans->count() }} penyaluran selesai</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Pembanding ({{ $tahunLalu }})</div>
        <div class="mt-1 text-lg font-bold text-slate-700">Rp {{ number_format($prev['total_asnaf'], 0, ',', '.') }}</div>
        <div class="mt-0.5 text-[11px] text-slate-500">Periode sama tahun lalu</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Penyaluran Program Reguler</div>
        <div class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format($cur['total_bidang'], 0, ',', '.') }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Penyaluran Dana Titipan</div>
        <div class="mt-1 text-lg font-bold text-amber-700">Rp {{ number_format($cur['total_bidang_titipan'], 0, ',', '.') }}</div>
    </div>
</div>

<!-- 1. DATA PENYALURAN BERDASARKAN ASNAF -->
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-3 text-center">
        <div class="text-xs font-bold uppercase text-slate-500">BAZNAS KAB. SUMBAWA</div>
        <h2 class="text-sm font-bold uppercase text-slate-900">DATA PENYALURAN BERDASARKAN ASNAF</h2>
        <div class="text-xs text-slate-500">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">PENYALURAN BERDASARKAN JENIS DANA DAN ASNAF</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Jenis Dana dan Asnaf Zakat</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }}</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }}</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($asnafRows as $row)
                    <tr class="{{ $row['bold'] ? 'bg-slate-50 font-bold' : '' }}">
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $row['no'] }}</td>
                        <td class="border border-slate-300 px-3 py-1.5">{{ $row['label'] }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($row['cur'], 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($row['prev'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="2" class="border border-slate-300 px-3 py-2 text-center">TOTAL PENYALURAN ASNAF</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($cur['total_asnaf'], 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($prev['total_asnaf'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="mb-6 overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">PENYALURAN HEWAN KURBAN</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Penyaluran Hewan Kurban</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }} (Ekor)</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }} (Ekor)</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="border border-slate-300 px-2 py-1.5 text-center">1</td>
                    <td class="border border-slate-300 px-3 py-1.5">Sapi/Kerbau</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($cur['kurban']['sapi_kerbau'] ?? 0, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($prev['kurban']['sapi_kerbau'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-2 py-1.5 text-center">2</td>
                    <td class="border border-slate-300 px-3 py-1.5">Domba/Kambing</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($cur['kurban']['domba_kambing'] ?? 0, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($prev['kurban']['domba_kambing'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="2" class="border border-slate-300 px-3 py-2 text-center">TOTAL PENYALURAN HEWAN KURBAN</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">{{ number_format($cur['kurban']['total'] ?? 0, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">{{ number_format($prev['kurban']['total'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- 2. DATA PENYALURAN BERDASARKAN PROGRAM -->
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-3 text-center">
        <div class="text-xs font-bold uppercase text-slate-500">BAZNAS KAB. SUMBAWA</div>
        <h2 class="text-sm font-bold uppercase text-slate-900">DATA PENYALURAN BERDASARKAN PROGRAM</h2>
        <div class="text-xs text-slate-500">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
    </div>

    <div class="mb-6 overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">PENYALURAN BERDASARKAN BIDANG PROGRAM</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Bidang Program</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }}</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }}</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekap['bidang_list'] as $bidang)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-slate-300 px-3 py-1.5">{{ $bidang }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($cur['bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($prev['bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="2" class="border border-slate-300 px-3 py-2 text-center">TOTAL PENYALURAN BERDASARKAN BIDANG PROGRAM</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($cur['total_bidang'], 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($prev['total_bidang'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">PENYALURAN DANA TITIPAN BERDASARKAN BIDANG PROGRAM</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Bidang Program</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }}</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }}</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekap['bidang_list'] as $bidang)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-slate-300 px-3 py-1.5">{{ $bidang }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($cur['bidang_titipan'][$bidang] ?? 0, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">Rp {{ number_format($prev['bidang_titipan'][$bidang] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="2" class="border border-slate-300 px-3 py-2 text-center">TOTAL PENYALURAN DANA TITIPAN BERDASARKAN BIDANG PROGRAM</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($cur['total_bidang_titipan'], 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($prev['total_bidang_titipan'], 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. DATA MUSTAHIK DAN IKK PENYALURAN -->
@php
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
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-3 text-center">
        <div class="text-xs font-bold uppercase text-slate-500">BAZNAS KAB. SUMBAWA</div>
        <h2 class="text-sm font-bold uppercase text-slate-900">DATA MUSTAHIK DAN IKK PENYALURAN</h2>
        <div class="text-xs text-slate-500">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
    </div>

    <div class="mb-6 overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">MUSTAHIK PER BIDANG PROGRAM</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Bidang Program</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }}</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }}</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekap['bidang_list'] as $bidang)
                    <tr>
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-slate-300 px-3 py-1.5">{{ $bidang }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($cur['mustahik_bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($prev['mustahik_bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="2" class="border border-slate-300 px-3 py-2 text-center">TOTAL</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">{{ number_format($cur['total_mustahik_bidang'] ?? 0, 0, ',', '.') }}</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">{{ number_format($prev['total_mustahik_bidang'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100">
                    <th colspan="4" class="border border-slate-300 px-3 py-2 text-center font-bold">DATA INDIKATOR KINERJA KUNCI PENYALURAN NASIONAL</th>
                </tr>
                <tr class="bg-slate-50">
                    <th rowspan="2" class="w-12 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left">Keterangan</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunIni }}</th>
                    <th class="w-44 border border-slate-300 px-3 py-1.5 text-center">{{ $tahunLalu }}</th>
                </tr>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                    <th class="border border-slate-300 px-3 py-1 text-center">{{ $bulanLabel }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ikkRows as $row)
                    <tr class="{{ $row['bold'] ? 'bg-slate-50 font-bold' : '' }}">
                        <td class="border border-slate-300 px-2 py-1.5 text-center">{{ $row['no'] }}</td>
                        <td class="border border-slate-300 px-3 py-1.5">{{ $row['label'] }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($cur['ikk'][$row['no']] ?? 0, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-1.5 text-right">{{ number_format($prev['ikk'][$row['no']] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- 4. Rincian Transaksi Penyaluran Final -->
<div class="rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-3 text-sm font-bold text-slate-900">Rincian Penyaluran Final Selesai ({{ $penyalurans->count() }} Transaksi)</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2">No</th>
                    <th class="px-3 py-2">Kode &amp; Tanggal</th>
                    <th class="px-3 py-2">Mustahik Resmi</th>
                    <th class="px-3 py-2">Bidang &amp; Program</th>
                    <th class="px-3 py-2">Asnaf &amp; Jenis Dana</th>
                    <th class="px-3 py-2 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($penyalurans as $pen)
                    @php
                        $closingItem = $pen->permohonan?->closingItem;
                        $bidang = \App\Support\RekapPenyaluranHelper::resolveBidangProgram($pen->programBantuan);
                    @endphp
                    <tr>
                        <td class="px-3 py-2">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2">
                            <div class="font-bold text-slate-900">{{ $pen->kode_penyaluran }}</div>
                            <div class="text-[11px] text-slate-500">{{ $pen->tanggal_penyaluran->format('d/m/Y') }}</div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="font-semibold text-slate-900">{{ $pen->mustahik->nama_lengkap }}</div>
                            <div class="text-[11px] font-mono text-slate-500">{{ $pen->mustahik->nik }}</div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="font-semibold text-slate-800">{{ $bidang }}</div>
                            <div class="text-[11px] text-slate-500">{{ $pen->programBantuan->nama_program }}</div>
                        </td>
                        <td class="px-3 py-2">
                            <div>{{ $pen->asnaf->nama_asnaf ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $closingItem?->jenis_dana_label ?? 'Zakat Maal' }}{{ $closingItem?->is_dana_titipan ? ' (Titipan)' : '' }}</div>
                        </td>
                        <td class="px-3 py-2 text-right font-bold text-[#00812E]">
                            Rp {{ number_format((float) $pen->nominal_disalurkan, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada data penyaluran final (Selesai) pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
