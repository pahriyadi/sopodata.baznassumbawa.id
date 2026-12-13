@extends('layouts.app')

@section('title', 'Data Penyaluran — SopoData')
@section('header', 'Penyaluran Bantuan')

@section('content')
@if ($siapDisalurkan->isNotEmpty())
    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5">
        <h2 class="flex items-center gap-2 text-sm font-bold text-amber-900">
            <i data-lucide="bell-ring" class="h-4 w-4 text-amber-600"></i>
            Permohonan Siap Disalurkan ({{ $siapDisalurkan->count() }})
        </h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($siapDisalurkan as $siap)
                <div class="rounded-xl border border-amber-200 bg-white p-3.5 text-xs">
                    <div class="font-bold text-slate-900">{{ $siap->mustahik->nama_lengkap }}</div>
                    <div class="text-slate-500">{{ $siap->programBantuan->nama_program }} • {{ $siap->kode_tracking }}</div>
                    <div class="mt-1 font-semibold text-[#00812E]">
                        Closing: {{ $siap->closingItem?->closingMingguan?->kode_closing ?? '-' }} •
                        Rp {{ number_format($siap->closingItem?->nominal_cair ?? 0, 0, ',', '.') }}
                    </div>
                    <a href="{{ route('permohonan.show', ['permohonan' => $siap, 'tab' => 'penyaluran']) }}" class="mt-2 inline-flex items-center gap-1 font-semibold text-amber-800 hover:underline">
                        Proses Penyaluran <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <select id="filterProgramPenyaluran" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
        <option value="">Semua Program</option>
        @foreach ($programs as $prog)
            <option value="{{ $prog->id }}">{{ $prog->nama_program }}</option>
        @endforeach
    </select>
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('penyaluran.laporan') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
            Laporan Lengkap (Asnaf &amp; Program)
        </a>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-bold text-[#005331]">
            Total Tersalurkan: Rp {{ number_format($totalNominal, 0, ',', '.') }}
        </div>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="penyaluranTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Kode & Tanggal</th>
                <th>Mustahik Resmi</th>
                <th>Program & Asnaf</th>
                <th>Nominal & Metode</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const table = $('#penyaluranTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('penyaluran.data')),
            data: function (d) {
                d.program_bantuan_id = $('#filterProgramPenyaluran').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal',
                render: (d, t, r) => `<div class="font-bold text-slate-900">${r.kode_penyaluran}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            {
                data: 'mustahik_nama',
                orderable: false,
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.mustahik_nama}</div><div class="text-[11px] text-slate-500">Penerima: ${r.penerima_aktual}</div>`
            },
            {
                data: 'program',
                orderable: false,
                render: (d, t, r) => `<div>${r.program}</div><div class="text-[11px] text-slate-500">Asnaf: ${r.asnaf}</div>`
            },
            {
                data: 'nominal_formatted',
                render: (d, t, r) => `<div class="font-bold text-[#00812E]">${r.nominal_formatted}</div><div class="text-[11px] text-slate-500">${r.metode}</div>`
            },
            {
                data: 'status',
                render: (d) => `<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-[#005331]">${d}</span>`
            },
            {
                data: null,
                orderable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [
                        { key: 'detail', label: 'Detail Penyaluran', url: r.show_url + '?embed=1' },
                        { key: 'ba', label: 'Berita Acara PDF', url: r.preview_ba_url },
                        { key: 'tracking', label: 'Kartu Tracking PDF', url: r.preview_tracking_url }
                    ];
                    const cfg = JSON.stringify({ title: r.kode_penyaluran, subtitle: r.mustahik_nama + ' • ' + r.nominal_formatted, badge: r.status, width: 'max-w-5xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Detail, Tracking &amp; Berita Acara" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                        </button>
                        <span title="Terkunci: Data penyaluran tidak dapat dihapus" class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                        </span>
                    </div>`;
                }
            }
        ],
        drawCallback: () => { if (window.lucide) lucide.createIcons(); }
    });

    window.sopoRegisterTable(table);
    $('#filterProgramPenyaluran').on('change', () => table.ajax.reload());
});
</script>
@endpush
