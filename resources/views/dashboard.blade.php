@extends('layouts.app')

@section('title', 'Dashboard — SopoData BAZNAS Sumbawa')
@section('header', 'Dashboard Ringkasan Satu Data')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-xs text-slate-500">Ikhtisar real-time layanan mustahik, penyaluran ZIS, dana amil, SPPD, dan dokumentasi kegiatan BAZNAS Kab. Sumbawa.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if (\App\Support\RoleAccess::can(auth()->user(), 'laporan.keseluruhan'))
            <a href="{{ route('laporan.keseluruhan') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#00812E] bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
                Laporan Lengkap Keseluruhan
            </a>
        @endif
        @if (\App\Support\RoleAccess::can(auth()->user(), 'permohonan'))
            <a href="{{ route('permohonan.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Registrasi Permohonan
            </a>
        @endif
    </div>
</div>

<!-- Row 1: KPI Utama Layanan & Penyaluran -->
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Total Permohonan</span>
            <span class="rounded-lg bg-slate-100 p-1.5 text-slate-600"><i data-lucide="folder-open" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalPermohonan) }}</div>
        @php $pctSelesai = $totalPermohonan > 0 ? round(($permohonanSelesai / $totalPermohonan) * 100) : 0; @endphp
        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-[#00812E]" style="width: {{ $pctSelesai }}%"></div>
        </div>
        <div class="mt-1.5 flex justify-between text-[11px] text-slate-500">
            <span>{{ $permohonanProses }} proses</span>
            <span class="font-semibold text-[#005331]">{{ $permohonanSelesai }} selesai ({{ $pctSelesai }}%)</span>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Mustahik (Resmi vs Calon)</span>
            <span class="rounded-lg bg-emerald-50 p-1.5 text-[#005331]"><i data-lucide="users" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
            <span class="text-2xl font-bold text-[#005331]">{{ number_format($totalMustahik) }}</span>
            <span class="text-xs font-semibold text-amber-600">+ {{ number_format($totalCalonMustahik) }} calon</span>
        </div>
        @php
            $totM = $totalMustahik + $totalCalonMustahik;
            $pctResmi = $totM > 0 ? round(($totalMustahik / $totM) * 100) : 0;
        @endphp
        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-amber-100">
            <div class="h-full rounded-full bg-[#00812E]" style="width: {{ $pctResmi }}%"></div>
        </div>
        <div class="mt-1.5 text-[11px] text-slate-500">{{ $pctResmi }}% sudah ditetapkan sebagai Mustahik Resmi</div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Realisasi Penyaluran</span>
            <span class="rounded-lg bg-emerald-50 p-1.5 text-[#005331]"><i data-lucide="hand-heart" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-2 text-xl font-bold text-slate-900">Rp {{ number_format($totalPenyaluran, 0, ',', '.') }}</div>
        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
            <span>{{ number_format($jumlahPenyaluran) }} transaksi reguler</span>
            <span class="font-semibold text-emerald-700">+ Kolektif Rp {{ number_format($totalKolektif, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Closing Transaksi</span>
            <span class="rounded-lg bg-amber-50 p-1.5 text-amber-700"><i data-lucide="calendar-check-2" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-2 text-xl font-bold text-slate-900">Rp {{ number_format($totalClosingMingguan + $totalClosingHarian, 0, ',', '.') }}</div>
        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
            <span>{{ $countClosingMingguan }} Mingguan</span>
            <span class="font-semibold text-amber-700">{{ $countClosingHarian }} Harian</span>
        </div>
    </div>
</div>

<!-- Row 2: KPI Operasional Amil, SPPD, Kolektif & Dokumentasi -->
<div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Dana Amil Dicairkan</span>
            <span class="rounded-lg bg-blue-50 p-1.5 text-blue-700"><i data-lucide="wallet" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-1.5 text-lg font-bold text-blue-800">Rp {{ number_format($totalDanaAmilCair, 0, ',', '.') }}</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $countDanaAmilTotal }} total surat &bull; <span class="text-amber-600 font-semibold">{{ $countDanaAmilMenunggu }} menunggu</span></div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Perjalanan Dinas (SPPD)</span>
            <span class="rounded-lg bg-indigo-50 p-1.5 text-indigo-700"><i data-lucide="briefcase" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-1.5 text-lg font-bold text-indigo-800">Rp {{ number_format($totalSppdBiaya, 0, ',', '.') }}</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $countSppd }} SPPD ({{ $countSppdDalam }} Dalam, {{ $countSppdLuar }} Luar Daerah)</div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Penyaluran Kolektif</span>
            <span class="rounded-lg bg-teal-50 p-1.5 text-teal-700"><i data-lucide="table-2" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-1.5 text-lg font-bold text-teal-800">{{ number_format($jumlahKolektifPenerima) }} Penerima</div>
        <div class="mt-1 text-[11px] text-slate-500">{{ $jumlahKolektifDaftar }} daftar kolektif &bull; Rp {{ number_format($totalKolektif, 0, ',', '.') }}</div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Pleno &amp; Berita Acara</span>
            <span class="rounded-lg bg-slate-100 p-1.5 text-slate-700"><i data-lucide="file-check-2" class="h-4 w-4"></i></span>
        </div>
        <div class="mt-1.5 text-lg font-bold text-slate-900">{{ $countRapatPleno }} Pleno &bull; {{ $countBeritaAcara }} BA</div>
        <div class="mt-1 text-[11px] text-slate-500">Rapat Pleno &amp; Berita Acara Kegiatan Umum</div>
    </div>
</div>

<!-- Row 3: Charts (Line Trend 6 Bulan & Doughnut Sumber Dana) -->
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Tren Keuangan &amp; Operasional (6 Bulan Terakhir)</h2>
                <p class="text-[11px] text-slate-500">Perbandingan realisasi penyaluran ZIS, pencairan Dana Amil, dan biaya SPPD</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="monthlyTrendChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-bold text-slate-900">Distribusi Sumber Dana (Closing)</h2>
        <p class="text-[11px] text-slate-500 mb-3">Proporsi pencairan berdasarkan klasifikasi sumber dana</p>
        <div class="h-44 flex items-center justify-center">
            <canvas id="sumberDanaChart"></canvas>
        </div>
        <div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs">
            @foreach ($sumberDanaStats as $sd)
                <div class="flex items-center justify-between">
                    <span class="font-medium text-slate-700">{{ $sd['label'] }} ({{ $sd['jumlah'] }})</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($sd['total'], 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Row 4: Bar Chart Program Bantuan & Linear Progress Asnaf / Pipeline Status -->
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-1 text-sm font-bold text-slate-900">Penyaluran per Program Bantuan</h2>
        <p class="mb-3 text-[11px] text-slate-500">Nominal disalurkan &amp; jumlah berkas per program</p>
        <div class="h-56">
            <canvas id="programBarChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-1 text-sm font-bold text-slate-900">Distribusi Penyaluran per Asnaf</h2>
        <p class="mb-3 text-[11px] text-slate-500">Linear bar proporsi realisasi penyaluran berdasarkan 8 asnaf</p>
        @php $maxAsnaf = max(1, (float) $asnafStats->max('total_nominal')); @endphp
        <div class="space-y-2.5 text-xs">
            @foreach ($asnafStats as $asnaf)
                @php $pct = round(($asnaf->total_nominal / $maxAsnaf) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-slate-700">{{ $asnaf->nama_asnaf }} ({{ $asnaf->mustahiks_count }})</span>
                        <span class="font-bold text-[#005331]">Rp {{ number_format($asnaf->total_nominal, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-[#00812E]" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-1 text-sm font-bold text-slate-900">Pipeline Tahapan Berkas</h2>
        <p class="mb-3 text-[11px] text-slate-500">Distribusi berkas permohonan pada setiap tahapan</p>
        @php $maxStatus = max(1, (int) $statusCounts->max('permohonans_count')); @endphp
        <div class="space-y-2.5 text-xs">
            @foreach ($statusCounts as $st)
                @php $pctSt = round(($st->permohonans_count / $maxStatus) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-medium text-slate-700">{{ $st->nama_status }}</span>
                        <span class="font-bold text-slate-900">{{ $st->permohonans_count }} berkas</span>
                    </div>
                    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-amber-500" style="width: {{ $pctSt }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Row 5: Permohonan Terbaru & Aktivitas Lintas Modul -->
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Permohonan Terbaru</h2>
            <a href="{{ route('permohonan.index') }}" class="text-xs font-semibold text-[#00812E] hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2.5 pr-3">No. Reg / Tracking</th>
                        <th class="py-2.5 pr-3">Mustahik</th>
                        <th class="py-2.5 pr-3">Program</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($permohonanTerbaru as $p)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-slate-900">{{ $p->kode_tracking }}</div>
                                <div class="text-[11px] text-slate-500">{{ $p->nomor_registrasi }}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="font-medium text-slate-900">{{ $p->mustahik->nama_lengkap }}</div>
                                <div class="text-[11px] text-slate-500">Pemohon: {{ $p->pemohon->nama_lengkap }}</div>
                            </td>
                            <td class="py-2.5 pr-3">{{ $p->programBantuan->nama_program }}</td>
                            <td class="py-2.5 pr-3">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                    {{ $p->statusBerkas->nama_status }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <a href="{{ route('permohonan.show', $p) }}" title="Detail" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">Belum ada permohonan masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Aktivitas Terkini Lintas Modul</h2>
            @if (\App\Support\RoleAccess::can(auth()->user(), 'laporan.keseluruhan'))
                <a href="{{ route('laporan.keseluruhan') }}" class="text-xs font-semibold text-[#00812E] hover:underline">Laporan &rarr;</a>
            @endif
        </div>
        <div class="space-y-3">
            @forelse ($aktivitasTerkini as $act)
                <a href="{{ $act['url'] }}" class="block rounded-xl border border-slate-100 bg-slate-50/70 p-3 transition hover:border-emerald-200 hover:bg-emerald-50/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $act['badge_cls'] }}">{{ $act['jenis'] }}</span>
                        <span class="text-[10px] text-slate-400">{{ $act['waktu']?->diffForHumans() }}</span>
                    </div>
                    <div class="mt-1.5 truncate text-xs font-bold text-slate-900">{{ $act['judul'] }}</div>
                    <div class="mt-0.5 truncate text-[11px] text-slate-500">{{ $act['sub'] }}</div>
                </a>
            @empty
                <div class="py-6 text-center text-xs text-slate-500">Belum ada aktivitas tercatat.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

    // 1. Line Chart: Tren 6 Bulan
    new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'line',
        data: {
            labels: @json($monthlyLabels),
            datasets: [
                {
                    label: 'Penyaluran ZIS',
                    data: @json($monthlyPenyaluran),
                    borderColor: '#00812E',
                    backgroundColor: 'rgba(0, 129, 46, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5
                },
                {
                    label: 'Dana Amil Dicairkan',
                    data: @json($monthlyDanaAmil),
                    borderColor: '#1d4ed8',
                    backgroundColor: 'rgba(29, 78, 216, 0.08)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2
                },
                {
                    label: 'Biaya SPPD',
                    data: @json($monthlySppd),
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
                tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + formatRp(ctx.raw) } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 10 },
                        callback: (val) => val >= 1000000 ? 'Rp ' + (val / 1000000).toFixed(1) + ' jt' : formatRp(val)
                    }
                },
                x: { ticks: { font: { size: 10 } } }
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
                backgroundColor: ['#00812E', '#0284c7', '#d97706'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + formatRp(ctx.raw) } }
            }
        }
    });

    // 3. Horizontal Bar Chart: Program Bantuan
    const progLabels = @json($programPenyaluran->pluck('nama_program'));
    const progValues = @json($programPenyaluran->pluck('total_nominal'));
    new Chart(document.getElementById('programBarChart'), {
        type: 'bar',
        data: {
            labels: progLabels,
            datasets: [{
                label: 'Nominal Disalurkan',
                data: progValues,
                backgroundColor: '#00812E',
                borderRadius: 6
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
                    ticks: {
                        font: { size: 10 },
                        callback: (val) => val >= 1000000 ? (val / 1000000).toFixed(1) + ' jt' : val
                    }
                },
                y: { ticks: { font: { size: 10 } } }
            }
        }
    });
});
</script>
@endpush
