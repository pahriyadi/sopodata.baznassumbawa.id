@extends('layouts.app')

@section('title', 'SPPD (Dana '.$sumberDana.') — SopoData')
@section('header', 'Surat Perintah Perjalanan Dinas (SPPD)')

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('sppd.index', ['sumber_dana' => 'AMIL']) }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 font-semibold transition {{ $sumberDana === 'AMIL' ? 'bg-[#00812E] text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
            <i data-lucide="briefcase" class="h-4 w-4"></i>
            <span>SPPD Dana AMIL</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $sumberDana === 'AMIL' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $countAmil }}</span>
        </a>
        <a href="{{ route('sppd.index', ['sumber_dana' => 'APBD']) }}"
           class="inline-flex items-center gap-2 rounded-xl px-4 py-2 font-semibold transition {{ $sumberDana === 'APBD' ? 'bg-blue-700 text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
            <i data-lucide="building-2" class="h-4 w-4"></i>
            <span>SPPD Dana APBD</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] {{ $sumberDana === 'APBD' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $countApbd }}</span>
        </a>
    </div>
    <button type="button" onclick="window.sopoOpenDrawer({ title: 'Buat Surat Tugas & SPPD ({{ $sumberDana }})', subtitle: 'Nominal perjalanan dinas dihitung per orang', badge: 'FORM BARU', width: 'max-w-5xl', tabs: [{ key: 'create', label: 'Form Surat Tugas & SPPD', url: @js(route('sppd.create', ['sumber_dana' => $sumberDana, 'embed' => 1])) }] })" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Buat Surat Tugas &amp; SPPD ({{ $sumberDana }})
    </button>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Surat Tugas &amp; SPPD ({{ $sumberDana }})</div>
        <div class="mt-1 text-xl font-bold text-slate-900">{{ $totalSppd }} Dokumen</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">SPPD Disetujui / Selesai ({{ $sumberDana }})</div>
        <div class="mt-1 text-xl font-bold text-[#005331]">{{ $totalDisetujui }} Perjalanan</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="text-xs text-slate-500">Total Anggaran (Dana {{ $sumberDana }})</div>
        <div class="mt-1 text-xl font-bold text-emerald-700">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</div>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="sppdTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Nomor ST &amp; SPPD</th>
                <th>Pegawai / Anggota</th>
                <th>Tujuan &amp; Tanggal</th>
                <th>Biaya &amp; Sumber Dana</th>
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
    const table = $('#sppdTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: @json(route('sppd.data', ['sumber_dana' => $sumberDana])),
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal_berangkat',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.nomor_sppd}</div><div class="text-[11px] text-slate-500">ST: ${r.nomor_st}</div>`
            },
            {
                data: 'pegawai',
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.pegawai}</div><div class="text-[11px] text-slate-500">${r.jabatan}</div>`
            },
            {
                data: 'tujuan',
                render: (d, t, r) => `<div class="font-medium text-slate-900">${r.tujuan}</div><div class="text-[11px] text-slate-500">${r.tanggal_berangkat} (${r.lama_hari})</div>`
            },
            {
                data: 'biaya',
                render: (d, t, r) => {
                    const badge = r.sumber_dana === 'APBD' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800';
                    const katBadge = r.kategori_perjalanan === 'Luar Daerah' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700';
                    return `<div class="font-bold text-slate-900">${r.biaya}</div><div class="mt-0.5 flex flex-wrap gap-1"><span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold ${badge}">Dana ${r.sumber_dana}</span><span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold ${katBadge}">${r.kategori_perjalanan}</span></div>`;
                }
            },
            {
                data: 'status',
                render: (d) => {
                    const cls = {
                        'Draft': 'bg-amber-100 text-amber-800',
                        'Disetujui': 'bg-blue-100 text-blue-800',
                        'Selesai': 'bg-emerald-100 text-emerald-800',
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
                        { key: 'detail', label: 'Detail & Kelola SPPD', url: r.show_url + '?embed=1' },
                        { key: 'pdf', label: 'Preview PDF Lengkap', url: r.preview_url }
                    ];
                    const cfg = JSON.stringify({ title: r.nomor_sppd, subtitle: r.pegawai + ' → ' + r.tujuan + ' (' + r.biaya + ')', badge: r.status, width: 'max-w-5xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    let html = `<div class="inline-flex items-center gap-1">`;
                    html += `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfg}" title="Detail, Edit &amp; Cetak PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]"><i data-lucide="eye" class="h-3.5 w-3.5"></i></button>`;
                    if (r.status !== 'Selesai') {
                        html += `<button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus data SPPD ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>`;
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
