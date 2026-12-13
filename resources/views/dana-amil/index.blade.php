@extends('layouts.app')

@section('title', 'Pengajuan Dana Amil — SopoData')
@section('header', 'Pengajuan Pengeluaran Dana Amil (Bendahara)')

@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Menunggu Persetujuan Ketua</div>
        <div class="mt-1 text-xl font-bold text-amber-600">{{ $totalDiajukan }} Pengajuan</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Disetujui / Dicairkan</div>
        <div class="mt-1 text-xl font-bold text-[#005331]">Rp {{ number_format((float) $totalDisetujui, 0, ',', '.') }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Sudah Dicairkan</div>
        <div class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format((float) $totalDicairkan, 0, ',', '.') }}</div>
    </div>
</div>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="text-xs text-slate-500">Khusus pengajuan pengeluaran operasional &amp; kebutuhan menggunakan <strong>Dana Amil</strong>.</div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dana-amil.laporan') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#00812E] bg-emerald-50 px-4 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
            <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
            Laporan Penggunaan Dana Amil
        </a>
        <button type="button" onclick="window.sopoOpenDrawer({ title: 'Buat Pengajuan Dana Amil', subtitle: 'Input rincian pengajuan & kategori pengeluaran amil', badge: 'FORM BARU', width: 'max-w-5xl', tabs: [{ key: 'create', label: 'Form Pengajuan Dana Amil', url: @js(route('dana-amil.create', ['embed' => 1])) }] })" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Buat Pengajuan Dana Amil
        </button>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="danaAmilTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Nomor &amp; Tanggal</th>
                <th>Perihal Pengajuan</th>
                <th>Diajukan Oleh</th>
                <th>Estimasi Nominal</th>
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
    const table = $('#danaAmilTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: @json(route('dana-amil.data')),
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.nomor_surat}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            {
                data: 'perihal',
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.perihal}</div>${r.kategori_pengeluaran ? `<div class="mt-0.5 inline-block rounded bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">${r.kategori_pengeluaran}</div>` : ''}`
            },
            {
                data: 'pengaju',
                render: (d, t, r) => `<div class="font-medium text-slate-900">${r.pengaju}</div><div class="text-[11px] text-slate-500">${r.jabatan}</div>`
            },
            { data: 'total_nominal', className: 'font-bold text-slate-900' },
            {
                data: 'status',
                render: (d) => {
                    const cls = {
                        'Diajukan': 'bg-amber-100 text-amber-800',
                        'Disetujui': 'bg-blue-100 text-blue-800',
                        'Dicairkan': 'bg-emerald-100 text-emerald-800',
                        'Ditolak': 'bg-rose-100 text-rose-800',
                    }[d] || 'bg-slate-100 text-slate-700';
                    return `<span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${cls}">${d}</span>`;
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [
                        { key: 'detail', label: 'Detail & Kelola', url: r.show_url + '?embed=1' },
                        { key: 'pdf', label: 'Preview PDF', url: r.preview_url }
                    ];
                    const cfg = JSON.stringify({ title: r.nomor_surat, subtitle: r.perihal + ' • ' + r.total_nominal, badge: r.status, width: 'max-w-5xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    let html = `<div class="inline-flex items-center gap-1">`;
                    html += `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Detail, Edit &amp; Cetak PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]"><i data-lucide="eye" class="h-3.5 w-3.5"></i></button>`;
                    if (r.status !== 'Dicairkan') {
                        html += `<button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus pengajuan ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>`;
                    }
                    html += `</div>`;
                    return html;
                }
            }
        ]
    });
    window.sopoRegisterTable(table);
});
</script>
@endpush
