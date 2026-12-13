@extends('layouts.app')

@section('title', 'Laporan Penggunaan Dana Amil — SopoData')
@section('header', 'Laporan Penggunaan Dana Amil')

@section('content')
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <form method="GET" action="{{ route('dana-amil.laporan') }}" class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" value="{{ $tanggalAwal->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Status</label>
                <select name="status" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    <option value="">Semua Status</option>
                    @foreach (['Diajukan', 'Disetujui', 'Dicairkan', 'Ditolak'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                Terapkan Filter
            </button>
            <a href="{{ route('dana-amil.laporan', ['tanggal_awal' => now()->format('Y-m-d'), 'tanggal_akhir' => now()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Hari Ini
            </a>
            <a href="{{ route('dana-amil.laporan', ['tanggal_awal' => now()->startOfMonth()->format('Y-m-d'), 'tanggal_akhir' => now()->endOfMonth()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Bulan Ini
            </a>
            <a href="{{ route('dana-amil.laporan', ['tanggal_awal' => now()->startOfYear()->format('Y-m-d'), 'tanggal_akhir' => now()->endOfYear()->format('Y-m-d')]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Tahun Ini
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dana-amil.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Kembali
            </a>
            <a href="{{ route('dana-amil.laporan.preview', ['tanggal_awal' => $tanggalAwal->format('Y-m-d'), 'tanggal_akhir' => $tanggalAkhir->format('Y-m-d'), 'status' => $statusFilter]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="file-text" class="h-4 w-4"></i>
                Preview &amp; Cetak PDF Laporan
            </a>
        </div>
    </form>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Pengajuan (Periode Ini)</div>
        <div class="mt-1 text-lg font-bold text-slate-900">{{ $pengajuans->count() }} Surat</div>
        <div class="mt-0.5 text-[11px] text-amber-600">{{ $totalDiajukanCount }} menunggu persetujuan</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Nominal Pengajuan</div>
        <div class="mt-1 text-lg font-bold text-slate-900">Rp {{ number_format($totalNominal, 0, ',', '.') }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Disetujui (Belum Cair)</div>
        <div class="mt-1 text-lg font-bold text-blue-700">Rp {{ number_format($totalDisetujui, 0, ',', '.') }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Sudah Dicairkan (Realisasi)</div>
        <div class="mt-1 text-lg font-bold text-[#005331]">Rp {{ number_format($totalDicairkan, 0, ',', '.') }}</div>
    </div>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-3 text-sm font-bold text-slate-900">Ringkasan Penggunaan Dana Amil per Kategori Pengeluaran</h3>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100 text-slate-700">
                    <th class="w-10 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Kategori Pengeluaran</th>
                    <th class="w-28 border border-slate-300 px-3 py-2 text-center">Jumlah Surat</th>
                    <th class="w-40 border border-slate-300 px-3 py-2 text-right">Disetujui (Belum Cair)</th>
                    <th class="w-40 border border-slate-300 px-3 py-2 text-right">Sudah Dicairkan</th>
                    <th class="w-40 border border-slate-300 px-3 py-2 text-right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekapKategori as $kat)
                    <tr class="hover:bg-slate-50">
                        <td class="border border-slate-300 px-2 py-2 text-center">{{ $loop->iteration }}</td>
                        <td class="border border-slate-300 px-3 py-2 font-semibold text-slate-900">{{ $kat['kategori'] }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-center">{{ $kat['jumlah_surat'] }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right text-blue-700">Rp {{ number_format($kat['total_disetujui'], 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-semibold text-[#005331]">Rp {{ number_format($kat['total_dicairkan'], 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-bold text-slate-900">Rp {{ number_format($kat['total_nominal'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-3 py-4 text-center text-slate-500">Belum ada data kategori pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($rekapKategori->isNotEmpty())
                <tfoot>
                    <tr class="bg-emerald-50 font-bold text-[#005331]">
                        <td colspan="2" class="border border-slate-300 px-3 py-2 text-right">TOTAL KESELURUHAN</td>
                        <td class="border border-slate-300 px-3 py-2 text-center">{{ $pengajuans->count() }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($totalDisetujui, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($totalDicairkan, 0, ',', '.') }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-4 text-center">
        <div class="text-xs font-bold uppercase text-slate-500">BAZNAS KAB. SUMBAWA</div>
        <h2 class="text-sm font-bold uppercase text-slate-900">LAPORAN PENGGUNAAN DANA AMIL</h2>
        <div class="text-xs text-slate-500">Periode per {{ $periodeAwalText }} - {{ $periodeAkhirText }}</div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-300 text-xs">
            <thead>
                <tr class="bg-slate-100 text-slate-700">
                    <th class="w-10 border border-slate-300 px-2 py-2 text-center">No.</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Nomor Surat &amp; Tanggal</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Perihal &amp; Rincian Kebutuhan</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Diajukan Oleh</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Status &amp; Catatan Ketua</th>
                    <th class="w-36 border border-slate-300 px-3 py-2 text-right">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajuans as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="border border-slate-300 px-2 py-2 text-center align-top">{{ $loop->iteration }}</td>
                        <td class="border border-slate-300 px-3 py-2 align-top">
                            <a href="{{ route('dana-amil.show', $p) }}" class="font-bold text-[#005331] hover:underline">{{ $p->nomor_surat }}</a>
                            <div class="text-[11px] text-slate-500">{{ $p->tanggal_surat->format('d/m/Y') }}</div>
                        </td>
                        <td class="border border-slate-300 px-3 py-2 align-top">
                            @if ($p->kategori_pengeluaran)
                                <div class="mb-0.5 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">{{ $p->kategori_pengeluaran }}</div>
                            @endif
                            <div class="font-semibold text-slate-900">{{ $p->perihal }}</div>
                            <ul class="mt-1 list-decimal pl-4 text-[11px] text-slate-600 space-y-0.5">
                                @foreach ($p->daftar_kebutuhan ?? [] as $item)
                                    <li>
                                        {{ $item['uraian'] ?? '' }}
                                        @if (! empty($item['nominal']))
                                            <span class="font-semibold text-slate-800">(Rp {{ number_format((float) $item['nominal'], 0, ',', '.') }})</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="border border-slate-300 px-3 py-2 align-top">
                            <div class="font-medium text-slate-900">{{ $p->pengaju_nama }}</div>
                            <div class="text-[11px] text-slate-500">{{ $p->pengaju_jabatan }}</div>
                        </td>
                        <td class="border border-slate-300 px-3 py-2 align-top">
                            <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold
                                {{ $p->status_pengajuan === 'Dicairkan' ? 'bg-emerald-100 text-emerald-800' : ($p->status_pengajuan === 'Disetujui' ? 'bg-blue-100 text-blue-800' : ($p->status_pengajuan === 'Ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')) }}">
                                {{ $p->status_pengajuan }}
                            </span>
                            @if ($p->catatan_ketua)
                                <div class="mt-1 text-[11px] text-slate-600">{{ $p->catatan_ketua }}</div>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-bold text-slate-900 align-top">
                            Rp {{ number_format((float) $p->total_nominal, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-3 py-8 text-center text-slate-500">
                            Belum ada data pengajuan Dana Amil pada periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-emerald-50 font-bold text-[#005331]">
                    <td colspan="5" class="border border-slate-300 px-3 py-2 text-center">TOTAL PENGGUNAAN DANA AMIL ({{ $pengajuans->count() }} PENGAJUAN)</td>
                    <td class="border border-slate-300 px-3 py-2 text-right">Rp {{ number_format($totalNominal, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
