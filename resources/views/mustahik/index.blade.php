@extends('layouts.app')

@section('title', $pageTitle.' — SopoData')
@section('header', $pageTitle)

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 text-xs font-semibold">
        <button type="button" data-status-tab="resmi" class="mustahik-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 transition {{ $status === 'resmi' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <i data-lucide="user-check" class="h-4 w-4"></i>
            <span>Mustahik Resmi</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $status === 'resmi' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $countResmi }}</span>
        </button>
        <button type="button" data-status-tab="calon" class="mustahik-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 transition {{ $status === 'calon' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50' }}">
            <i data-lucide="hourglass" class="h-4 w-4"></i>
            <span>Calon Mustahik</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $status === 'calon' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $countCalon }}</span>
        </button>
    </div>

    <div class="flex flex-wrap gap-2">
        <select id="filterAsnaf" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Asnaf</option>
            @foreach ($asnafs as $a)
                <option value="{{ $a->id }}">{{ $a->nama_asnaf }}</option>
            @endforeach
        </select>
        <select id="filterKecamatan" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Kecamatan</option>
            @foreach ($kecamatans as $k)
                <option value="{{ $k->id }}">{{ $k->nama_kecamatan }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="mustahikTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Kode & NIK</th>
                <th>Nama Lengkap</th>
                <th>Wilayah</th>
                <th>Asnaf</th>
                <th>Riwayat</th>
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
    let activeStatus = @json($status);

    const table = $('#mustahikTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('mustahik.data')),
            data: function (d) {
                d.status = activeStatus;
                d.asnaf_id = $('#filterAsnaf').val();
                d.kecamatan_id = $('#filterKecamatan').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'kode',
                render: (data, type, row) => {
                    const badge = row.status_kepesertaan === 'resmi'
                        ? '<span class="mt-0.5 inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-[#005331]">Mustahik Resmi</span>'
                        : '<span class="mt-0.5 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Calon Mustahik</span>';
                    return `<div class="font-bold text-slate-900">${row.kode || '-'}</div><div class="text-[11px] font-mono text-slate-500">${row.tipe_mustahik === 'lembaga' ? (row.kategori_lembaga || 'Lembaga / Kegiatan') : (row.nik || '-')}</div>${badge}`;
                }
            },
            {
                data: 'nama_lengkap',
                render: (data, type, row) => `<div class="font-semibold text-slate-900">${row.nama_lengkap}</div><div class="text-[11px] text-slate-500">${row.no_hp}</div>`
            },
            {
                data: 'desa',
                orderable: false,
                render: (data, type, row) => `<div>Desa ${row.desa}</div><div class="text-[11px] text-slate-500">Kec. ${row.kecamatan}</div>`
            },
            { data: 'asnaf', orderable: false },
            {
                data: 'permohonans_count',
                orderable: false,
                render: (d) => `${d} permohonan`
            },
            {
                data: null,
                orderable: false,
                className: 'text-right whitespace-nowrap',
                render: (data, type, row) => {
                    const tabs = [{ key: 'detail', label: 'Profil Mustahik', url: row.show_url + '?embed=1' }];
                    if (row.can_edit) tabs.push({ key: 'edit', label: 'Edit Data', url: row.edit_url + '?embed=1' });
                    const cfgDetail = JSON.stringify({ title: row.nama_lengkap, subtitle: row.kode || row.nik || '-', badge: row.status_kepesertaan === 'resmi' ? 'Mustahik Resmi' : 'Calon Mustahik', width: 'max-w-4xl', tabs, activeTab: 'detail' }).replace(/"/g, '&quot;');
                    const cfgEdit = JSON.stringify({ title: row.nama_lengkap, subtitle: row.kode || row.nik || '-', badge: 'Edit Mustahik', width: 'max-w-4xl', tabs, activeTab: 'edit' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgDetail}" title="Lihat Profil" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                        </button>
                        ${row.can_edit
                            ? `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgEdit}" title="Edit" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 p-1.5 text-amber-800 hover:bg-amber-100"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></button>`
                            : `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgDetail}" title="Edit terkunci: ajukan izin ke Admin/Pimpinan" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400 hover:bg-slate-200"><i data-lucide="lock" class="h-3.5 w-3.5"></i></button>`
                        }
                        ${row.can_delete
                            ? `<button type="button" onclick="window.sopoDeleteAjax('${row.destroy_url}', 'Hapus data mustahik ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>`
                            : `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgDetail}" title="Hapus terkunci: ajukan izin ke Admin/Pimpinan" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400 hover:bg-slate-200"><i data-lucide="shield-off" class="h-3.5 w-3.5"></i></button>`
                        }
                    </div>`;
                }
            }
        ],
        drawCallback: () => { if (window.lucide) lucide.createIcons(); }
    });

    window.sopoRegisterTable(table);
    $('#filterAsnaf, #filterKecamatan').on('change', () => table.ajax.reload());

    $('.mustahik-tab').on('click', function () {
        const nextStatus = $(this).data('status-tab');
        if (nextStatus === activeStatus) return;
        activeStatus = nextStatus;

        $('.mustahik-tab').each(function () {
            const st = $(this).data('status-tab');
            const isActive = st === activeStatus;
            $(this).removeClass('bg-[#00812E] bg-amber-600 text-white shadow-sm text-slate-600 hover:bg-slate-50');
            if (isActive) {
                $(this).addClass(st === 'calon' ? 'bg-amber-600 text-white shadow-sm' : 'bg-[#00812E] text-white shadow-sm');
            } else {
                $(this).addClass('text-slate-600 hover:bg-slate-50');
            }
        });

        const url = new URL(window.location.href);
        url.searchParams.set('tab', activeStatus);
        window.history.replaceState({}, '', url.toString());

        table.ajax.reload();
    });
});
</script>
@endpush
