@extends('layouts.app')

@section('title', 'Berita Acara Kegiatan — SopoData')
@section('header', 'Berita Acara Kegiatan & Dokumentasi')

@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Berita Acara</div>
        <div class="mt-1 text-xl font-bold text-slate-900">{{ $totalBa }} Dokumen</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Kegiatan Rapat</div>
        <div class="mt-1 text-xl font-bold text-[#005331]">{{ $totalRapat }} Berita Acara</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Kegiatan Penyaluran</div>
        <div class="mt-1 text-xl font-bold text-emerald-700">{{ $totalPenyaluran }} Berita Acara</div>
    </div>
</div>

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="text-xs text-slate-500">Terbitkan <strong>Berita Acara Umum</strong> untuk setiap kegiatan (rapat, penyaluran, sosialisasi, koordinasi) lengkap dengan <strong>lampiran foto dokumentasi</strong>.</div>
    <button type="button" onclick="window.sopoOpenDrawer({ title: 'Buat Berita Acara Kegiatan', subtitle: 'Dokumentasi kegiatan & lampiran foto', badge: 'FORM BARU', width: 'max-w-5xl', tabs: [{ key: 'create', label: 'Form Berita Acara', url: @js(route('berita-acara-kegiatan.create', ['embed' => 1])) }] })" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Buat Berita Acara Kegiatan
    </button>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="baKegiatanTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Nomor &amp; Tanggal</th>
                <th>Jenis Kegiatan</th>
                <th>Nama Kegiatan &amp; Tempat</th>
                <th>Dokumentasi</th>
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
    const table = $('#baKegiatanTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: @json(route('berita-acara-kegiatan.data')),
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.nomor}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            {
                data: 'jenis',
                render: (d) => `<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">${d}</span>`
            },
            {
                data: 'nama_kegiatan',
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.nama_kegiatan}</div><div class="text-[11px] text-slate-500">${r.tempat}</div>`
            },
            { data: 'foto_count' },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [
                        { key: 'detail', label: 'Detail & Foto Dokumentasi', url: r.show_url + '?embed=1' },
                        { key: 'pdf', label: 'Preview PDF', url: r.preview_url }
                    ];
                    const cfg = JSON.stringify({ title: r.nomor, subtitle: r.nama_kegiatan, badge: r.jenis, width: 'max-w-5xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Detail, Edit &amp; Cetak PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]"><i data-lucide="eye" class="h-3.5 w-3.5"></i></button>
                        <button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus berita acara ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                    </div>`;
                }
            }
        ]
    });
    window.sopoRegisterTable(table);
});
</script>
@endpush
