@extends('layouts.app')

@section('title', 'Daftar Penyaluran Kolektif — SopoData')
@section('header', 'Daftar Penyaluran Kolektif (Siswa/Siswi, GTT & Mustahik)')

@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Daftar Kolektif</div>
        <div class="mt-1 text-xl font-bold text-slate-900">{{ $totalDaftar }} Dokumen</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Penerima Terdaftar</div>
        <div class="mt-1 text-xl font-bold text-[#005331]">{{ number_format($totalPenerima, 0, ',', '.') }} Orang</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Nominal Penyaluran</div>
        <div class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}</div>
    </div>
</div>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="text-xs text-slate-500">Buat daftar tanda terima penyaluran dengan <strong>header kolom fleksibel</strong> dan <strong>layout tanda tangan zig-zag</strong> standar BAZNAS.</div>
    <button type="button" onclick="window.sopoOpenDrawer({ title: 'Buat Daftar Penyaluran Kolektif', subtitle: 'Header kolom fleksibel & layout tanda tangan zig-zag', badge: 'FORM BARU', width: 'max-w-5xl', tabs: [{ key: 'create', label: 'Form Daftar Kolektif', url: @js(route('penyaluran-kolektif.create', ['embed' => 1])) }] })" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Buat Daftar Penyaluran Baru
    </button>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="kolektifTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Kode &amp; Tanggal</th>
                <th>Judul Daftar Penyaluran</th>
                <th>Jumlah Penerima</th>
                <th>Total Nominal</th>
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
    const table = $('#kolektifTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: @json(route('penyaluran-kolektif.data')),
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.kode_daftar}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            {
                data: 'judul_utama',
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.judul_utama}</div><div class="text-[11px] text-slate-500">${r.sub_judul}</div>`
            },
            { data: 'jumlah_penerima' },
            { data: 'total_nominal', className: 'font-bold text-slate-900' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [
                        { key: 'edit', label: 'Edit & Kelola Daftar', url: r.edit_url + '?embed=1' },
                        { key: 'pdf', label: 'Preview PDF', url: r.preview_url }
                    ];
                    const cfg = JSON.stringify({ title: r.kode_daftar, subtitle: r.judul_utama, badge: r.total_nominal, width: 'max-w-5xl', tabs, activeTab: 'edit' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Edit, Kelola &amp; Cetak PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></button>
                        <button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus daftar penyaluran ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                    </div>`;
                }
            }
        ]
    });
    window.sopoRegisterTable(table);
});
</script>
@endpush
