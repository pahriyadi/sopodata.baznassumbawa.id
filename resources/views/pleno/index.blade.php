@extends('layouts.app')

@section('title', 'Rapat Pleno — SopoData')
@section('header', 'Rapat Pleno Penetapan Bantuan')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="flex items-center gap-2 text-sm font-bold text-slate-900">
            <i data-lucide="gavel" class="h-4 w-4 text-[#00812E]"></i>
            Buat Sesi Rapat Pleno Baru
        </h2>
        <p class="mt-1 text-xs text-slate-500">Saat ini terdapat <strong>{{ $antreanPlenoCount }}</strong> berkas permohonan yang menunggu pembahasan pleno.</p>

        <form method="POST" action="{{ route('pleno.store') }}" onsubmit="return confirm('Yakin ingin membuka sesi Rapat Pleno baru?')" class="mt-4 space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Rapat Pleno *</label>
                <input type="date" name="tanggal_pleno" value="{{ date('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Judul / Agenda Pleno *</label>
                <input type="text" name="judul_rapat" required placeholder="Contoh: Rapat Pleno Mingguan Pekan I Desember" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Catatan Rapat</label>
                <textarea name="catatan" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2.5 font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="plus" class="h-4 w-4"></i> Buka Sesi Rapat Pleno
            </button>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h2 class="mb-4 text-sm font-bold text-slate-900">Daftar Sesi Rapat Pleno</h2>
        <table id="plenoTable" class="display responsive nowrap w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Nomor & Tanggal</th>
                    <th>Agenda Rapat</th>
                    <th>Hasil Keputusan</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const table = $('#plenoTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: @json(route('pleno.data')),
        order: [[0, 'desc']],
        columns: [
            {
                data: 'tanggal',
                render: (d, t, r) => `<div class="font-bold text-[#005331]">${r.nomor_pleno}</div><div class="text-[11px] text-slate-500">${r.tanggal}</div>`
            },
            {
                data: 'judul_rapat',
                render: (d, t, r) => `<div class="font-semibold text-slate-900">${r.judul_rapat}</div><div class="text-[11px] text-slate-500">Pimpinan: ${r.pimpinan}</div>`
            },
            { data: 'ringkasan', orderable: false },
            {
                data: 'status',
                render: (d) => `<span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${d === 'Selesai' ? 'bg-emerald-100 text-[#005331]' : 'bg-amber-100 text-amber-800'}">${d}</span>`
            },
            {
                data: null,
                orderable: false,
                className: 'text-right whitespace-nowrap',
                render: (d, t, r) => {
                    const tabs = [];
                    if (r.can_open) tabs.push({ key: 'kelola', label: 'Sesi & Keputusan Pleno', url: r.show_url + '?embed=1' });
                    tabs.push({ key: 'ba', label: 'Berita Acara PDF', url: r.preview_ba_url });
                    const cfgPleno = JSON.stringify({ title: r.nomor_pleno, subtitle: r.judul_rapat, badge: r.status, width: 'max-w-5xl', tabs, activeTab: r.can_open ? 'kelola' : 'ba' }).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        ${r.can_open
                            ? `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgPleno}" title="Buka Sesi Pleno &amp; Berita Acara" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]"><i data-lucide="folder-open" class="h-3.5 w-3.5"></i></button>`
                            : `<button type="button" onclick="window.sopoOpenDrawer(JSON.parse(this.dataset.cfg))" data-cfg="${cfgPleno}" title="Lihat Berita Acara Pleno" class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 p-1.5 text-[#005331] hover:bg-emerald-100"><i data-lucide="file-text" class="h-3.5 w-3.5"></i></button>`
                        }
                        ${r.can_delete
                            ? `<button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus sesi rapat pleno ini?')" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>`
                            : `<span title="Terkunci: Sesi Pleno selesai" class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400"><i data-lucide="shield-off" class="h-3.5 w-3.5"></i></span>`
                        }
                    </div>`;
                }
            }
        ],
        drawCallback: () => { if (window.lucide) lucide.createIcons(); }
    });
    window.sopoRegisterTable(table);
});
</script>
@endpush
