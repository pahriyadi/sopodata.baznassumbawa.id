@extends('layouts.app')

@section('title', 'Dashboard — SopoData BAZNAS Sumbawa')
@section('header', 'Dashboard')

@section('content')
@php
    $pctSelesai = $totalPermohonan > 0 ? round(($permohonanSelesai / $totalPermohonan) * 100) : 0;
    $totM = $totalMustahik + $totalCalonMustahik;
    $pctResmi = $totM > 0 ? round(($totalMustahik / $totM) * 100) : 0;
@endphp

<!-- Donezo Page Header Row -->
<div class="mb-5 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h2 class="text-[26px] sm:text-[30px] font-bold tracking-tight text-[#111A15] leading-tight">Dashboard</h2>
        <p class="mt-1 text-xs sm:text-[13px] text-[#6C7771]">Ringkasan layanan mustahik, penyaluran ZIS, dana amil, SPPD, dan kegiatan BAZNAS Kab. Sumbawa.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        @if (\App\Support\RoleAccess::can(auth()->user(), 'permohonan'))
            <a href="{{ route('permohonan.create') }}" class="inline-flex items-center gap-1.5 rounded-full px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:opacity-95" style="background: linear-gradient(145deg, var(--baznas-dark) 0%, #167D4B 100%);">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Registrasi Permohonan
            </a>
        @endif
        @if (\App\Support\RoleAccess::can(auth()->user(), 'laporan.keseluruhan'))
            <a href="{{ route('laporan.keseluruhan') }}" class="inline-flex items-center gap-1.5 rounded-full border border-[#167D4B]/40 bg-white px-5 py-2.5 text-xs font-semibold text-[#005331] hover:bg-[#EAF4EE] transition">
                <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
                Laporan Lengkap
            </a>
        @endif
    </div>
</div>

<!-- Row 1: 4 Signature Donezo KPI Cards -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <!-- Featured Deep Emerald KPI Card -->
    <a href="{{ route('permohonan.index') }}" class="group relative overflow-hidden rounded-[22px] p-5 text-white shadow-sm transition hover:-translate-y-0.5" style="background: linear-gradient(155deg, #004E2E 0%, #0E6B42 58%, #1C8554 100%);">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-medium text-emerald-50">Total Permohonan</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[#005331] transition group-hover:rotate-12">
                <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
            </span>
        </div>
        <div class="mt-3 text-[38px] font-bold tracking-tight leading-none">{{ number_format($totalPermohonan) }}</div>
        <div class="mt-4 flex items-center gap-2 text-[11px] text-emerald-100">
            <span class="inline-flex items-center gap-1 rounded-md bg-white/15 px-1.5 py-0.5 font-semibold text-white">
                {{ $pctSelesai }}% ▲
            </span>
            <span>{{ $permohonanSelesai }} selesai &bull; {{ $permohonanProses }} proses</span>
        </div>
    </a>

    <!-- White KPI Card 2 -->
    <a href="{{ route('mustahik.index') }}" class="group rounded-[22px] border border-[#E7EBE8] bg-white p-5 transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-semibold text-[#18221D]">Mustahik Resmi</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full border border-[#DCE2DE] text-[#18221D] transition group-hover:bg-[#EAF4EE] group-hover:text-[#005331]">
                <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
            </span>
        </div>
        <div class="mt-3 text-[38px] font-bold tracking-tight text-[#111A15] leading-none">{{ number_format($totalMustahik) }}</div>
        <div class="mt-4 flex items-center gap-2 text-[11px] text-[#6C7771]">
            <span class="inline-flex items-center rounded-md bg-[#EAF4EE] px-1.5 py-0.5 font-semibold text-[#005331]">
                +{{ number_format($totalCalonMustahik) }}
            </span>
            <span>calon &bull; {{ $pctResmi }}% ditetapkan</span>
        </div>
    </a>

    <!-- White KPI Card 3 -->
    <a href="{{ route('penyaluran.index') }}" class="group rounded-[22px] border border-[#E7EBE8] bg-white p-5 transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-semibold text-[#18221D]">Realisasi Penyaluran</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full border border-[#DCE2DE] text-[#18221D] transition group-hover:bg-[#EAF4EE] group-hover:text-[#005331]">
                <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
            </span>
        </div>
        <div class="mt-3 text-[24px] xl:text-[26px] font-bold tracking-tight text-[#111A15] leading-tight">Rp {{ number_format($totalPenyaluran, 0, ',', '.') }}</div>
        <div class="mt-4 flex items-center gap-2 text-[11px] text-[#6C7771]">
            <span class="inline-flex items-center rounded-md bg-[#EAF4EE] px-1.5 py-0.5 font-semibold text-[#005331]">
                {{ number_format($jumlahPenyaluran) }}
            </span>
            <span>reguler &bull; kolektif Rp {{ number_format($totalKolektif, 0, ',', '.') }}</span>
        </div>
    </a>

    <!-- White KPI Card 4 -->
    <a href="{{ route('closing.index') }}" class="group rounded-[22px] border border-[#E7EBE8] bg-white p-5 transition hover:-translate-y-0.5">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-semibold text-[#18221D]">Closing Transaksi</span>
            <span class="flex h-8 w-8 items-center justify-center rounded-full border border-[#DCE2DE] text-[#18221D] transition group-hover:bg-[#EAF4EE] group-hover:text-[#005331]">
                <i data-lucide="arrow-up-right" class="h-4 w-4"></i>
            </span>
        </div>
        <div class="mt-3 text-[24px] xl:text-[26px] font-bold tracking-tight text-[#111A15] leading-tight">Rp {{ number_format($totalClosingMingguan + $totalClosingHarian, 0, ',', '.') }}</div>
        <div class="mt-4 flex items-center gap-2 text-[11px] text-[#6C7771]">
            <span class="inline-flex items-center rounded-md bg-[#F2F4F3] px-1.5 py-0.5 font-semibold text-[#18221D]">
                {{ $countClosingMingguan }}M / {{ $countClosingHarian }}H
            </span>
            <span>Mingguan &amp; Harian</span>
        </div>
    </a>
</div>

<!-- Row 2: Donezo Analytics Bento (Wide Trend Chart + Quick Operations Card) -->
<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5 lg:col-span-2">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-[15px] font-bold text-[#111A15]">Tren Keuangan &amp; Operasional</h3>
                <p class="text-[11px] text-[#6C7771]">6 bulan terakhir: Penyaluran ZIS, Dana Amil dicairkan, dan biaya SPPD</p>
            </div>
            <span class="rounded-full bg-[#EAF4EE] px-3 py-1 text-[10.5px] font-semibold text-[#005331]">6 Bulan Terakhir</span>
        </div>
        <div class="h-64">
            <canvas id="monthlyTrendChart"></canvas>
        </div>
    </div>

    <!-- Donezo "Reminders"-style Operational Card -->
    <div class="flex flex-col justify-between rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <div>
            <div class="flex items-center justify-between">
                <h3 class="text-[15px] font-bold text-[#111A15]">Operasional Amil &amp; SPPD</h3>
                <span class="rounded-full border border-[#E2E8E4] px-2.5 py-0.5 text-[10px] font-semibold text-[#6C7771]">Ringkasan</span>
            </div>

            <div class="mt-4 space-y-3">
                <div class="rounded-2xl bg-[#F6F8F7] p-3.5">
                    <div class="flex items-center justify-between text-[11px] text-[#6C7771]">
                        <span class="inline-flex items-center gap-1.5 font-medium"><i data-lucide="wallet" class="h-3.5 w-3.5 text-[#00812E]"></i> Dana Amil Dicairkan</span>
                        <span class="font-semibold text-amber-700">{{ $countDanaAmilMenunggu }} menunggu</span>
                    </div>
                    <div class="mt-1.5 text-lg font-bold text-[#111A15]">Rp {{ number_format($totalDanaAmilCair, 0, ',', '.') }}</div>
                    <div class="text-[10.5px] text-[#6C7771]">{{ $countDanaAmilTotal }} total pengajuan surat</div>
                </div>

                <div class="rounded-2xl bg-[#F6F8F7] p-3.5">
                    <div class="flex items-center justify-between text-[11px] text-[#6C7771]">
                        <span class="inline-flex items-center gap-1.5 font-medium"><i data-lucide="briefcase" class="h-3.5 w-3.5 text-[#106A43]"></i> Perjalanan Dinas (SPPD)</span>
                        <span class="font-semibold text-[#005331]">{{ $countSppd }} SPPD</span>
                    </div>
                    <div class="mt-1.5 text-lg font-bold text-[#111A15]">Rp {{ number_format($totalSppdBiaya, 0, ',', '.') }}</div>
                    <div class="text-[10.5px] text-[#6C7771]">{{ $countSppdDalam }} Dalam Daerah &bull; {{ $countSppdLuar }} Luar Daerah</div>
                </div>
            </div>
        </div>

        <a href="{{ route('closing.index') }}" class="mt-4 flex w-full items-center justify-center gap-2 rounded-full py-2.5 text-xs font-semibold text-white transition hover:opacity-95" style="background: linear-gradient(145deg, var(--baznas-dark) 0%, #167D4B 100%);">
            <i data-lucide="calendar-check-2" class="h-4 w-4"></i>
            Buka Closing Transaksi
        </a>
    </div>
</div>

<!-- Row 3: Donezo Bottom Bento (Program Bar + Sumber Dana Doughnut + Dark Wave Card) -->
<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <h3 class="text-[15px] font-bold text-[#111A15]">Penyaluran per Program</h3>
        <p class="mb-3 text-[11px] text-[#6C7771]">Nominal disalurkan per program bantuan</p>
        <div class="h-52">
            <canvas id="programBarChart"></canvas>
        </div>
    </div>

    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <h3 class="text-[15px] font-bold text-[#111A15]">Distribusi Sumber Dana</h3>
        <p class="mb-3 text-[11px] text-[#6C7771]">Proporsi pencairan berdasarkan klasifikasi dana</p>
        <div class="h-40 flex items-center justify-center">
            <canvas id="sumberDanaChart"></canvas>
        </div>
        <div class="mt-3 space-y-1.5 border-t border-[#ECEFED] pt-3 text-xs">
            @foreach ($sumberDanaStats as $sd)
                <div class="flex items-center justify-between">
                    <span class="font-medium text-[#4F5A54]">{{ $sd['label'] }} ({{ $sd['jumlah'] }})</span>
                    <span class="font-bold text-[#111A15]">Rp {{ number_format($sd['total'], 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Donezo "Time Tracker"-style Dark Emerald Wave Feature Card -->
    <div class="sopo-dark-wave-card flex flex-col justify-between rounded-[22px] p-5 text-white">
        <div class="flex items-center justify-between">
            <span class="text-[13px] font-semibold text-emerald-100">Pleno, Kolektif &amp; BA</span>
            <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-semibold text-emerald-100">Aktif</span>
        </div>

        <div class="my-4 text-center">
            <div class="font-mono text-[42px] font-bold tracking-tight leading-none text-white">{{ str_pad((string) $countRapatPleno, 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) $countBeritaAcara, 2, '0', STR_PAD_LEFT) }}</div>
            <div class="mt-2 text-[11px] text-emerald-200/90">Rapat Pleno &bull; Berita Acara Kegiatan</div>
        </div>

        <div class="rounded-2xl bg-white/10 p-3 text-center text-xs backdrop-blur-xs">
            <div class="text-[10.5px] text-emerald-200">Penyaluran Kolektif</div>
            <div class="mt-0.5 font-bold text-white">{{ number_format($jumlahKolektifPenerima) }} Penerima &bull; {{ $jumlahKolektifDaftar }} Daftar</div>
        </div>

        <div class="mt-4 flex items-center justify-center gap-2">
            <a href="{{ route('pleno.index') }}" class="flex-1 rounded-full bg-white py-2 text-center text-[11.5px] font-bold text-[#005331] hover:bg-emerald-50 transition">Pleno</a>
            <a href="{{ route('berita-acara-kegiatan.index') }}" class="flex-1 rounded-full bg-[#136E43] py-2 text-center text-[11.5px] font-bold text-white hover:bg-[#198552] transition">Berita Acara</a>
        </div>
    </div>
</div>

<!-- Row 4: Permohonan Terbaru & Aktivitas Terkini -->
<div class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5 lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-[15px] font-bold text-[#111A15]">Permohonan Terbaru</h3>
            <a href="{{ route('permohonan.index') }}" class="rounded-full border border-[#DCE2DE] px-3 py-1 text-[11px] font-semibold text-[#18221D] hover:bg-[#F5F7F6] transition">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#ECEFED] text-[#7D8882]">
                    <tr>
                        <th class="py-2.5 pr-3 font-semibold">No. Reg / Tracking</th>
                        <th class="py-2.5 pr-3 font-semibold">Mustahik</th>
                        <th class="py-2.5 pr-3 font-semibold">Program</th>
                        <th class="py-2.5 pr-3 font-semibold">Status</th>
                        <th class="py-2.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0F3F1]">
                    @forelse ($permohonanTerbaru as $p)
                        <tr class="hover:bg-[#F8FAF9] transition">
                            <td class="py-3 pr-3">
                                <div class="font-bold text-[#111A15]">{{ $p->kode_tracking }}</div>
                                <div class="text-[11px] text-[#6C7771]">{{ $p->nomor_registrasi }}</div>
                            </td>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-[#18221D]">{{ $p->mustahik->nama_lengkap }}</div>
                                <div class="text-[11px] text-[#6C7771]">Pemohon: {{ $p->pemohon->nama_lengkap }}</div>
                            </td>
                            <td class="py-3 pr-3 text-[#4F5A54]">{{ $p->programBantuan->nama_program }}</td>
                            <td class="py-3 pr-3">
                                <span class="inline-flex rounded-full bg-[#EAF4EE] px-2.5 py-0.5 text-[10.5px] font-semibold text-[#005331]">
                                    {{ $p->statusBerkas->nama_status }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                <a href="{{ route('permohonan.show', $p) }}" title="Detail" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-[#DCE2DE] text-[#18221D] hover:bg-[#005331] hover:border-[#005331] hover:text-white transition">
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[#6C7771]">Belum ada permohonan masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-[15px] font-bold text-[#111A15]">Aktivitas Terkini</h3>
            @if (\App\Support\RoleAccess::can(auth()->user(), 'laporan.keseluruhan'))
                <a href="{{ route('laporan.keseluruhan') }}" class="rounded-full border border-[#DCE2DE] px-3 py-1 text-[11px] font-semibold text-[#18221D] hover:bg-[#F5F7F6] transition">Laporan</a>
            @endif
        </div>
        <div class="space-y-2.5">
            @forelse ($aktivitasTerkini as $act)
                <a href="{{ $act['url'] }}" class="block rounded-2xl border border-[#EEF1EF] bg-[#F8FAF9] p-3 transition hover:border-[#BFD7C8] hover:bg-[#F1F7F3]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $act['badge_cls'] }}">{{ $act['jenis'] }}</span>
                        <span class="text-[10px] text-[#8D9892]">{{ $act['waktu']?->diffForHumans() }}</span>
                    </div>
                    <div class="mt-1.5 truncate text-xs font-bold text-[#111A15]">{{ $act['judul'] }}</div>
                    <div class="mt-0.5 truncate text-[11px] text-[#6C7771]">{{ $act['sub'] }}</div>
                </a>
            @empty
                <div class="py-6 text-center text-xs text-[#6C7771]">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Row 5: Asnaf & Pipeline Status -->
<div class="mt-4 grid gap-4 lg:grid-cols-2">
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <h3 class="mb-1 text-[15px] font-bold text-[#111A15]">Distribusi Penyaluran per Asnaf</h3>
        <p class="mb-3.5 text-[11px] text-[#6C7771]">Proporsi realisasi penyaluran berdasarkan 8 asnaf</p>
        @php $maxAsnaf = max(1, (float) $asnafStats->max('total_nominal')); @endphp
        <div class="space-y-3 text-xs">
            @foreach ($asnafStats as $asnaf)
                @php $pct = round(($asnaf->total_nominal / $maxAsnaf) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between text-[11.5px]">
                        <span class="font-semibold text-[#18221D]">{{ $asnaf->nama_asnaf }} <span class="text-[#7D8882]">({{ $asnaf->mustahiks_count }})</span></span>
                        <span class="font-bold text-[#005331]">Rp {{ number_format($asnaf->total_nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#EEF2EF]">
                        <div class="h-full rounded-full" style="width: {{ $pct }}%; background: linear-gradient(90deg, #005331, #1C8554);"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
        <h3 class="mb-1 text-[15px] font-bold text-[#111A15]">Pipeline Tahapan Berkas</h3>
        <p class="mb-3.5 text-[11px] text-[#6C7771]">Distribusi berkas permohonan pada setiap tahapan</p>
        @php $maxStatus = max(1, (int) $statusCounts->max('permohonans_count')); @endphp
        <div class="space-y-3 text-xs">
            @foreach ($statusCounts as $st)
                @php $pctSt = round(($st->permohonans_count / $maxStatus) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between text-[11.5px]">
                        <span class="font-medium text-[#18221D]">{{ $st->nama_status }}</span>
                        <span class="font-bold text-[#111A15]">{{ $st->permohonans_count }} berkas</span>
                    </div>
                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#EEF2EF]">
                        <div class="h-full rounded-full bg-[#EAB308]" style="width: {{ $pctSt }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

    // 1. Line Chart: Tren 6 Bulan (Donezo Emerald Palette)
    new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'line',
        data: {
            labels: @json($monthlyLabels),
            datasets: [
                {
                    label: 'Penyaluran ZIS',
                    data: @json($monthlyPenyaluran),
                    borderColor: '#005331',
                    backgroundColor: 'rgba(0, 129, 46, 0.12)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointBackgroundColor: '#005331'
                },
                {
                    label: 'Dana Amil Dicairkan',
                    data: @json($monthlyDanaAmil),
                    borderColor: '#1C8554',
                    backgroundColor: 'rgba(28, 133, 84, 0.08)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2,
                    pointRadius: 3
                },
                {
                    label: 'Biaya SPPD',
                    data: @json($monthlySppd),
                    borderColor: '#EAB308',
                    backgroundColor: 'rgba(234, 179, 8, 0.06)',
                    fill: false,
                    tension: 0.4,
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointRadius: 2.5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } },
                tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + formatRp(ctx.raw) } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#F0F3F1' },
                    border: { display: false },
                    ticks: {
                        font: { size: 10 },
                        color: '#7D8882',
                        callback: (val) => val >= 1000000 ? 'Rp ' + (val / 1000000).toFixed(1) + ' jt' : formatRp(val)
                    }
                },
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font: { size: 10 }, color: '#7D8882' }
                }
            }
        }
    });

    // 2. Doughnut Chart: Sumber Dana
    const sumberData = @json($sumberDanaStats);
    new Chart(document.getElementById('sumberDanaChart'), {
        type: 'doughnut',
        data: {
            labels: sumberData.map(s => s.label),
            datasets: [{
                data: sumberData.map(s => s.total),
                backgroundColor: ['#005331', '#1C8554', '#EAB308'],
                borderWidth: 3,
                borderColor: '#ffffff',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + formatRp(ctx.raw) } }
            }
        }
    });

    // 3. Pill Bar Chart: Program Bantuan
    const progLabels = @json($programPenyaluran->pluck('nama_program'));
    const progValues = @json($programPenyaluran->pluck('total_nominal'));
    new Chart(document.getElementById('programBarChart'), {
        type: 'bar',
        data: {
            labels: progLabels,
            datasets: [{
                label: 'Nominal Disalurkan',
                data: progValues,
                backgroundColor: ['#005331', '#106A43', '#1C8554', '#4EA57D', '#8AC6A9'],
                borderRadius: 999,
                borderSkipped: false,
                barThickness: 18
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => formatRp(ctx.raw) } }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: '#F0F3F1' },
                    border: { display: false },
                    ticks: {
                        font: { size: 10 },
                        color: '#7D8882',
                        callback: (val) => val >= 1000000 ? (val / 1000000).toFixed(1) + ' jt' : val
                    }
                },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font: { size: 10.5 }, color: '#18221D' }
                }
            }
        }
    });
});
</script>
@endpush
