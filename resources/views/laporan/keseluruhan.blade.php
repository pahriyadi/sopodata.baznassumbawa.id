@extends('layouts.app')

@section('title', 'Laporan Lengkap Keseluruhan — SopoData')
@section('header', 'Laporan Lengkap Aktivitas & Keuangan BAZNAS')

@section('content')
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <form method="GET" action="{{ route('laporan.keseluruhan') }}" class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Awal</label>
                <input type="date" name="tanggal_awal" value="{{ $tanggalAwal->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Akhir</label>
                <input type="date" name="tanggal_akhir" value="{{ $tanggalAkhir->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-900">
                <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                Tampilkan Periode
            </button>
        </div>
        <a href="{{ route('laporan.keseluruhan.preview', ['tanggal_awal' => $tanggalAwal->format('Y-m-d'), 'tanggal_akhir' => $tanggalAkhir->format('Y-m-d')]) }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="printer" class="h-4 w-4"></i>
            Preview &amp; Cetak PDF Lengkap
        </a>
    </form>
</div>

<!-- Executive Summary Cards -->
<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Penyaluran Reguler &amp; Kolektif</div>
        <div class="mt-1 text-lg font-bold text-[#005331]">Rp {{ number_format($totalPenyaluranReguler + $totalKolektifNominal, 0, ',', '.') }}</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $penyalurans->count() }} reguler &bull; {{ $kolektifs->count() }} kolektif ({{ $totalKolektifPenerima }} org)</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Penggunaan Dana Amil</div>
        <div class="mt-1 text-lg font-bold text-blue-800">Rp {{ number_format($totalDanaAmilDicairkan, 0, ',', '.') }}</div>
        <div class="mt-1 text-[11px] text-slate-500">Dicairkan dari Rp {{ number_format($totalDanaAmil, 0, ',', '.') }} ({{ $danaAmils->count() }} surat)</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Perjalanan Dinas (SPPD)</div>
        <div class="mt-1 text-lg font-bold text-indigo-800">Rp {{ number_format($totalSppdBiaya, 0, ',', '.') }}</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $sppds->count() }} SPPD ({{ $sppds->where('kategori_perjalanan', 'Dalam Daerah')->count() }} Dalam, {{ $sppds->where('kategori_perjalanan', 'Luar Daerah')->count() }} Luar)</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Aktivitas &amp; Tata Kelola</div>
        <div class="mt-1 text-lg font-bold text-slate-900">{{ $permohonans->count() }} Permohonan</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $plenos->count() }} Pleno &bull; {{ $closings->count() }} Closing &bull; {{ $beritaAcaras->count() }} BA Kegiatan</div>
    </div>
</div>

<!-- Rekap Klasifikasi Summary Grid -->
<div class="mb-6 grid gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Ringkasan Sumber Dana (Closing Transaksi)</h3>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2 text-left">Sumber Dana</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Transaksi</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekapSumberDana as $sd)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2 font-semibold text-slate-800">{{ $sd['label'] }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $sd['jumlah'] }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold text-[#005331]">Rp {{ number_format($sd['total'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Belum ada closing pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Ringkasan Penggunaan Dana Amil per Kategori</h3>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2 text-left">Kategori Pengeluaran</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Surat</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Dicairkan</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Pengajuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekapKategoriAmil as $kat)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2 font-semibold text-slate-800">{{ $kat['kategori'] }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $kat['jumlah'] }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right text-[#005331] font-semibold">Rp {{ number_format($kat['dicairkan'], 0, ',', '.') }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold">Rp {{ number_format($kat['total'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Belum ada pengajuan Dana Amil pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Rekap Penyaluran per Program Bantuan</h3>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2 text-left">Program Bantuan</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Penerima</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Disalurkan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapProgram as $rp)
                    <tr>
                        <td class="border border-slate-200 px-3 py-1.5 font-medium text-slate-800">{{ $rp['nama'] }}</td>
                        <td class="border border-slate-200 px-3 py-1.5 text-center">{{ $rp['jumlah'] }}</td>
                        <td class="border border-slate-200 px-3 py-1.5 text-right font-semibold text-[#005331]">Rp {{ number_format($rp['total'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Rekap Penyaluran per Asnaf</h3>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2 text-left">Asnaf</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Penerima</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Disalurkan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rekapAsnaf as $ra)
                    <tr>
                        <td class="border border-slate-200 px-3 py-1.5 font-medium text-slate-800">{{ $ra['nama'] }}</td>
                        <td class="border border-slate-200 px-3 py-1.5 text-center">{{ $ra['jumlah'] }}</td>
                        <td class="border border-slate-200 px-3 py-1.5 text-right font-semibold text-[#005331]">Rp {{ number_format($ra['total'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Visualisasi Grafik Analitik Lengkap (Multi-Style Charts) -->
<div class="mb-6 space-y-6">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <div class="mb-2 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">1. Tren Keuangan Periode Ini (Line &amp; Area Chart)</h3>
                    <p class="text-[11px] text-slate-500">Pergerakan Penyaluran ZIS, Dana Amil Dicairkan, dan Biaya SPPD</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="lapTrendChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-bold text-slate-900">2. Proporsi Sumber Dana (Doughnut)</h3>
            <p class="mb-2 text-[11px] text-slate-500">Distribusi pencairan Zakat, Infak/Sedekah &amp; Amil</p>
            <div class="h-64">
                <canvas id="lapSumberChart"></canvas>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-bold text-slate-900">3. Penyaluran per Program Bantuan (Bar Chart)</h3>
            <p class="mb-2 text-[11px] text-slate-500">Perbandingan nominal realisasi antar program BAZNAS</p>
            <div class="h-60">
                <canvas id="lapProgramChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-bold text-slate-900">4. Penggunaan Dana Amil per Kategori (Horizontal Bar)</h3>
            <p class="mb-2 text-[11px] text-slate-500">Realisasi dicairkan vs total pengajuan per kategori pengeluaran</p>
            <div class="h-60">
                <canvas id="lapAmilKatChart"></canvas>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-bold text-slate-900">5. Distribusi 8 Asnaf (Polar Area Chart)</h3>
            <p class="mb-2 text-[11px] text-slate-500">Sebaran penyaluran dana berdasarkan golongan mustahik</p>
            <div class="h-64">
                <canvas id="lapAsnafPolarChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="text-sm font-bold text-slate-900">6. Profil Volume Aktivitas Operasional (Radar Chart)</h3>
            <p class="mb-2 text-[11px] text-slate-500">Keseimbangan aktivitas lintas modul pada periode terpilih</p>
            <div class="h-64">
                <canvas id="lapAktivitasRadarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tabbed Detailed Tables -->
<div x-data="{ tab: 'penyaluran' }" class="rounded-2xl border border-slate-200 bg-white p-5">
    <div class="mb-4 flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-xs">
        <button type="button" @click="tab = 'penyaluran'" :class="tab === 'penyaluran' ? 'bg-[#00812E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            Penyaluran ({{ $penyalurans->count() + $kolektifs->count() }})
        </button>
        <button type="button" @click="tab = 'permohonan'" :class="tab === 'permohonan' ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            Permohonan ({{ $permohonans->count() }})
        </button>
        <button type="button" @click="tab = 'amil'" :class="tab === 'amil' ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            Dana Amil ({{ $danaAmils->count() }})
        </button>
        <button type="button" @click="tab = 'sppd'" :class="tab === 'sppd' ? 'bg-indigo-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            SPPD ({{ $sppds->count() }})
        </button>
        <button type="button" @click="tab = 'closing'" :class="tab === 'closing' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            Closing ({{ $closings->count() }})
        </button>
        <button type="button" @click="tab = 'kegiatan'" :class="tab === 'kegiatan' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'" class="rounded-lg px-3 py-1.5 font-semibold">
            Pleno &amp; Berita Acara ({{ $plenos->count() + $beritaAcaras->count() }})
        </button>
    </div>

    <!-- Tab Penyaluran -->
    <div x-show="tab === 'penyaluran'" class="space-y-4 overflow-x-auto">
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Kode</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Mustahik</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Program &amp; Asnaf</th>
                    <th class="border border-slate-200 px-3 py-2">Status</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penyalurans as $p)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $p->tanggal_penyaluran?->format('d/m/Y') }} &bull; <span class="font-semibold">{{ $p->kode_penyaluran }}</span></td>
                        <td class="border border-slate-200 px-3 py-2 font-semibold">{{ $p->mustahik?->nama_lengkap ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $p->programBantuan?->nama_program ?? '-' }} ({{ $p->asnaf?->nama_asnaf ?? '-' }})</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $p->status_penyaluran }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold text-[#005331]">Rp {{ number_format((float) $p->nominal_disalurkan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Belum ada penyaluran reguler pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        @if ($kolektifs->isNotEmpty())
            <h4 class="text-xs font-bold text-slate-800 pt-2">Daftar Penyaluran Kolektif</h4>
            <table class="w-full border-collapse border border-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-700">
                    <tr>
                        <th class="border border-slate-200 px-3 py-2 text-left">Kode &amp; Judul Daftar</th>
                        <th class="border border-slate-200 px-3 py-2 text-center">Jumlah Penerima</th>
                        <th class="border border-slate-200 px-3 py-2 text-right">Total Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kolektifs as $k)
                        <tr>
                            <td class="border border-slate-200 px-3 py-2"><span class="font-semibold">{{ $k->kode_daftar }}</span> — {{ $k->judul_utama }}</td>
                            <td class="border border-slate-200 px-3 py-2 text-center">{{ $k->jumlah_penerima }} orang</td>
                            <td class="border border-slate-200 px-3 py-2 text-right font-bold text-[#005331]">Rp {{ number_format((float) $k->total_nominal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <!-- Tab Dana Amil -->
    <div x-show="tab === 'amil'" style="display:none;" class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Nomor</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Kategori &amp; Perihal</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Pengaju</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Status</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($danaAmils as $a)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $a->tanggal_surat?->format('d/m/Y') }} &bull; <a href="{{ route('dana-amil.show', $a) }}" class="font-semibold text-[#005331] hover:underline">{{ $a->nomor_surat }}</a></td>
                        <td class="border border-slate-200 px-3 py-2"><span class="font-semibold">[{{ $a->kategori_pengeluaran ?: 'Operasional' }}]</span> {{ $a->perihal }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $a->pengaju_nama }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $a->status_pengajuan }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold">Rp {{ number_format((float) $a->total_nominal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Tidak ada pengajuan Dana Amil pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab SPPD -->
    <div x-show="tab === 'sppd'" style="display:none;" class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Nomor SPPD</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Pegawai &amp; Tujuan</th>
                    <th class="border border-slate-200 px-3 py-2">Kategori &amp; Sumber</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Status</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Biaya</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sppds as $s)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $s->tanggal_berangkat?->format('d/m/Y') }} &bull; <a href="{{ route('sppd.show', $s) }}" class="font-semibold text-[#005331] hover:underline">{{ $s->nomor_sppd }}</a></td>
                        <td class="border border-slate-200 px-3 py-2">{{ $s->pegawai_nama }} &rarr; {{ $s->tempat_tujuan }} ({{ $s->lama_hari }} hari)</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $s->kategori_perjalanan ?? 'Dalam Daerah' }} ({{ $s->sumber_dana }})</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $s->status_sppd }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold">Rp {{ number_format((float) $s->biaya_perjalanan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Tidak ada SPPD pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab Closing -->
    <div x-show="tab === 'closing'" style="display:none;" class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Kode</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Jenis Closing</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Jumlah Item</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Bendahara</th>
                    <th class="border border-slate-200 px-3 py-2 text-right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($closings as $c)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $c->tanggal_closing?->format('d/m/Y') }} &bull; <a href="{{ route('closing.show', $c) }}" class="font-semibold text-[#005331] hover:underline">{{ $c->kode_closing }}</a></td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ ucfirst($c->jenis_closing ?? 'mingguan') }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $c->jumlah_berkas }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $c->bendahara?->name ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-right font-bold text-[#005331]">Rp {{ number_format((float) $c->total_nominal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Tidak ada transaksi closing pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab Pleno & Berita Acara -->
    <div x-show="tab === 'kegiatan'" style="display:none;" class="space-y-4 overflow-x-auto">
        <h4 class="text-xs font-bold text-slate-800">Berita Acara Kegiatan Umum</h4>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Nomor BA</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Nama Kegiatan</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Tempat &amp; Jenis</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($beritaAcaras as $ba)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $ba->tanggal_kegiatan?->format('d/m/Y') }} &bull; <a href="{{ route('berita-acara-kegiatan.show', $ba) }}" class="font-semibold text-[#005331] hover:underline">{{ $ba->nomor_berita_acara }}</a></td>
                        <td class="border border-slate-200 px-3 py-2 font-semibold">{{ $ba->nama_kegiatan }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $ba->tempat_kegiatan }} ({{ $ba->jenis_kegiatan }})</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Belum ada Berita Acara Kegiatan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h4 class="text-xs font-bold text-slate-800 pt-2">Rapat Pleno</h4>
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; Nomor Pleno</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Judul Rapat</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Jumlah Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($plenos as $pl)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $pl->tanggal_pleno?->format('d/m/Y') }} &bull; <a href="{{ route('pleno.show', $pl) }}" class="font-semibold text-[#005331] hover:underline">{{ $pl->nomor_pleno }}</a></td>
                        <td class="border border-slate-200 px-3 py-2 font-semibold">{{ $pl->judul_rapat }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $pl->keputusans_count }} berkas</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Belum ada Rapat Pleno pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Tab Permohonan -->
    <div x-show="tab === 'permohonan'" style="display:none;" class="overflow-x-auto">
        <table class="w-full border-collapse border border-slate-200 text-xs">
            <thead class="bg-slate-50 text-slate-700">
                <tr>
                    <th class="border border-slate-200 px-3 py-2">Tanggal &amp; No. Registrasi</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Calon / Mustahik</th>
                    <th class="border border-slate-200 px-3 py-2 text-left">Program &amp; Perihal</th>
                    <th class="border border-slate-200 px-3 py-2 text-center">Status Berkas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($permohonans as $pm)
                    <tr>
                        <td class="border border-slate-200 px-3 py-2">{{ $pm->tanggal_pengajuan?->format('d/m/Y') }} &bull; <a href="{{ route('permohonan.show', $pm) }}" class="font-semibold text-[#005331] hover:underline">{{ $pm->nomor_registrasi }}</a></td>
                        <td class="border border-slate-200 px-3 py-2 font-semibold">{{ $pm->mustahik?->nama_lengkap ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2"><strong>{{ $pm->programBantuan?->nama_program ?? '-' }}</strong> — {{ $pm->perihal ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $pm->statusBerkas?->nama_status ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="border border-slate-200 px-3 py-4 text-center text-slate-400">Tidak ada permohonan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

    // 1. Line & Area Chart: Tren Periode
    new Chart(document.getElementById('lapTrendChart'), {
        type: 'line',
        data: {
            labels: @json($dailyLabels),
            datasets: [
                {
                    label: 'Penyaluran ZIS',
                    data: @json($dailyPenyaluran),
                    borderColor: '#00812E',
                    backgroundColor: 'rgba(0, 129, 46, 0.14)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2
                },
                {
                    label: 'Dana Amil Dicairkan',
                    data: @json($dailyDanaAmil),
                    borderColor: '#1d4ed8',
                    backgroundColor: 'rgba(29, 78, 216, 0.10)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2
                },
                {
                    label: 'Biaya SPPD',
                    data: @json($dailySppd),
                    borderColor: '#d97706',
                    backgroundColor: 'rgba(217, 119, 6, 0.08)',
                    fill: false,
                    tension: 0.35,
                    borderWidth: 2,
                    borderDash: [4, 4]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: (c) => c.dataset.label + ': ' + formatRp(c.raw) } }
            },
            scales: {
                y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: (v) => v >= 1000000 ? (v / 1000000).toFixed(1) + ' jt' : formatRp(v) } },
                x: { ticks: { font: { size: 10 }, maxRotation: 0 } }
            }
        }
    });

    // 2. Doughnut Chart: Sumber Dana
    const sumberList = @json($rekapSumberDana);
    new Chart(document.getElementById('lapSumberChart'), {
        type: 'doughnut',
        data: {
            labels: sumberList.length ? sumberList.map(s => s.label) : ['Belum ada data'],
            datasets: [{
                data: sumberList.length ? sumberList.map(s => s.total) : [1],
                backgroundColor: sumberList.length ? ['#00812E', '#0284c7', '#d97706', '#6366f1'] : ['#e2e8f0'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: (c) => sumberList.length ? (c.label + ': ' + formatRp(c.raw)) : 'Belum ada data' } }
            }
        }
    });

    // 3. Vertical Bar Chart: Program Bantuan
    const progList = @json($rekapProgram);
    new Chart(document.getElementById('lapProgramChart'), {
        type: 'bar',
        data: {
            labels: progList.map(p => p.nama),
            datasets: [{
                label: 'Nominal Disalurkan',
                data: progList.map(p => p.total),
                backgroundColor: ['#00812E', '#059669', '#0284c7', '#d97706', '#7c3aed'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (c) => formatRp(c.raw) } }
            },
            scales: {
                y: { beginAtZero: true, ticks: { font: { size: 10 }, callback: (v) => v >= 1000000 ? (v / 1000000).toFixed(1) + ' jt' : v } },
                x: { ticks: { font: { size: 10 } } }
            }
        }
    });

    // 4. Horizontal Bar Chart: Kategori Dana Amil
    const amilKatList = @json($rekapKategoriAmil);
    new Chart(document.getElementById('lapAmilKatChart'), {
        type: 'bar',
        data: {
            labels: amilKatList.length ? amilKatList.map(k => k.kategori) : ['Belum ada pengajuan'],
            datasets: [
                {
                    label: 'Sudah Dicairkan',
                    data: amilKatList.length ? amilKatList.map(k => k.dicairkan) : [0],
                    backgroundColor: '#1d4ed8',
                    borderRadius: 4
                },
                {
                    label: 'Total Pengajuan',
                    data: amilKatList.length ? amilKatList.map(k => k.total) : [0],
                    backgroundColor: '#93c5fd',
                    borderRadius: 4
                }
            ]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: { callbacks: { label: (c) => c.dataset.label + ': ' + formatRp(c.raw) } }
            },
            scales: {
                x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: (v) => v >= 1000000 ? (v / 1000000).toFixed(1) + ' jt' : v } },
                y: { ticks: { font: { size: 10 } } }
            }
        }
    });

    // 5. Polar Area Chart: Distribusi 8 Asnaf
    const asnafList = @json($rekapAsnaf);
    new Chart(document.getElementById('lapAsnafPolarChart'), {
        type: 'polarArea',
        data: {
            labels: asnafList.map(a => a.nama),
            datasets: [{
                data: asnafList.map(a => a.total),
                backgroundColor: [
                    'rgba(0, 129, 46, 0.75)',
                    'rgba(5, 150, 105, 0.75)',
                    'rgba(2, 132, 199, 0.75)',
                    'rgba(217, 119, 6, 0.75)',
                    'rgba(124, 58, 237, 0.75)',
                    'rgba(225, 29, 72, 0.75)',
                    'rgba(13, 148, 136, 0.75)',
                    'rgba(71, 85, 105, 0.75)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10 } } },
                tooltip: { callbacks: { label: (c) => c.label + ': ' + formatRp(c.raw) } }
            }
        }
    });

    // 6. Radar Chart: Volume Aktivitas Operasional
    new Chart(document.getElementById('lapAktivitasRadarChart'), {
        type: 'radar',
        data: {
            labels: ['Permohonan', 'Rapat Pleno', 'Closing', 'Penyaluran', 'Kolektif', 'Dana Amil', 'SPPD', 'Berita Acara'],
            datasets: [{
                label: 'Jumlah Aktivitas / Dokumen',
                data: [
                    {{ $permohonans->count() }},
                    {{ $plenos->count() }},
                    {{ $closings->count() }},
                    {{ $penyalurans->count() }},
                    {{ $kolektifs->count() }},
                    {{ $danaAmils->count() }},
                    {{ $sppds->count() }},
                    {{ $beritaAcaras->count() }}
                ],
                backgroundColor: 'rgba(0, 129, 46, 0.18)',
                borderColor: '#00812E',
                pointBackgroundColor: '#005331',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            },
            scales: {
                r: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 9 } },
                    pointLabels: { font: { size: 10 } }
                }
            }
        }
    });
});
</script>
@endpush
