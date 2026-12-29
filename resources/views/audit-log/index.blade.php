@extends('layouts.app')

@section('title', 'Log Aktivitas / Audit Log — SopoData')
@section('header', 'Log Aktivitas / Audit Log')

@section('content')
<div x-data="{ detail: null }" @open-audit-detail.window="detail = $event.detail" class="space-y-5">
    <!-- Header Row -->
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-[24px] sm:text-[26px] font-bold tracking-tight text-[#111A15] leading-tight">Log Aktivitas &amp; Audit</h2>
            <p class="mt-0.5 text-xs text-[#6C7771]">Rekam jejak otomatis login, tambah, ubah, dan hapus data di seluruh modul SopoData.</p>
        </div>
        @if (auth()->user()?->hasRole('Super Admin'))
            <form method="POST" action="{{ route('audit-log.prune') }}" onsubmit="return confirm('Hapus seluruh log aktivitas yang berusia lebih dari 90 hari?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 transition">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Bersihkan Log &gt; 90 Hari
                </button>
            </form>
        @endif
    </div>

    <!-- KPI Cards (Donezo Style) -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-[22px] p-5 text-white" style="background: linear-gradient(155deg, #004E2E 0%, #0E6B42 58%, #1C8554 100%);">
            <div class="text-xs font-medium text-emerald-100">Total Aktivitas Hari Ini</div>
            <div class="mt-2 text-[34px] font-bold leading-none">{{ number_format($totalHariIni) }}</div>
            <div class="mt-3 text-[11px] text-emerald-100/90">Semua aksi pengguna tercatat otomatis</div>
        </div>
        <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
            <div class="text-xs font-semibold text-[#6C7771]">Tambah / Ubah Data</div>
            <div class="mt-2 text-[34px] font-bold leading-none text-[#111A15]">{{ number_format($ubahHariIni) }}</div>
            <div class="mt-3 text-[11px] text-[#005331] font-semibold">CREATE &amp; UPDATE hari ini</div>
        </div>
        <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
            <div class="text-xs font-semibold text-[#6C7771]">Login Hari Ini</div>
            <div class="mt-2 text-[34px] font-bold leading-none text-[#111A15]">{{ number_format($loginHariIni) }}</div>
            <div class="mt-3 text-[11px] text-sky-700 font-semibold">Password &amp; Akun Google</div>
        </div>
        <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-5">
            <div class="text-xs font-semibold text-[#6C7771]">Aktivitas Hapus</div>
            <div class="mt-2 text-[34px] font-bold leading-none text-rose-600">{{ number_format($hapusHariIni) }}</div>
            <div class="mt-3 text-[11px] text-[#6C7771]">DELETE hari ini</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-4">
        <div class="flex flex-wrap items-end gap-3 text-xs">
            <div>
                <label class="block font-semibold text-[#4F5A54]">Tanggal Awal</label>
                <input type="date" id="auditAwal" value="{{ now('Asia/Makassar')->subDays(7)->format('Y-m-d') }}" class="mt-1 rounded-xl border border-[#DCE2DE] px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-[#4F5A54]">Tanggal Akhir</label>
                <input type="date" id="auditAkhir" value="{{ now('Asia/Makassar')->format('Y-m-d') }}" class="mt-1 rounded-xl border border-[#DCE2DE] px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-[#4F5A54]">Modul</label>
                <select id="auditModule" class="mt-1 rounded-xl border border-[#DCE2DE] bg-white px-3 py-1.5 text-xs">
                    <option value="">Semua Modul</option>
                    @foreach ($modules as $mod)
                        <option value="{{ $mod }}">{{ $mod }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4F5A54]">Aksi</label>
                <select id="auditEvent" class="mt-1 rounded-xl border border-[#DCE2DE] bg-white px-3 py-1.5 text-xs">
                    <option value="">Semua Aksi</option>
                    @foreach ($events as $ev)
                        <option value="{{ $ev }}">{{ $ev }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#4F5A54]">Pengguna</label>
                <select id="auditUser" class="mt-1 rounded-xl border border-[#DCE2DE] bg-white px-3 py-1.5 text-xs">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- DataTable -->
    <div class="rounded-[22px] border border-[#E7EBE8] bg-white p-4">
        <table id="auditLogTable" class="display responsive nowrap w-full text-left text-xs">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Modul</th>
                    <th>Keterangan</th>
                    <th class="text-right">Detail</th>
                </tr>
            </thead>
        </table>
    </div>

    <!-- Detail Modal -->
    <template x-teleport="body">
        <div x-show="detail" style="display:none;" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4" @click.self="detail = null">
            <div class="w-full max-w-lg max-h-[85vh] overflow-y-auto rounded-[22px] border border-[#E7EBE8] bg-white p-6 shadow-2xl space-y-4 text-xs">
                <div class="flex items-center justify-between border-b border-[#ECEFED] pb-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#00812E]" x-text="detail?.module"></div>
                        <h3 class="text-sm font-bold text-[#111A15]">Detail Log Aktivitas</h3>
                    </div>
                    <button type="button" @click="detail = null" class="rounded-full p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="grid gap-2.5 sm:grid-cols-2 rounded-2xl bg-[#F6F8F7] p-3.5">
                    <div><span class="text-[#6C7771]">Pengguna:</span><div class="font-bold text-[#111A15]" x-text="detail?.user_name"></div></div>
                    <div><span class="text-[#6C7771]">Role:</span><div class="font-semibold text-[#18221D]" x-text="detail?.user_role"></div></div>
                    <div><span class="text-[#6C7771]">Waktu:</span><div class="font-mono font-semibold" x-text="(detail?.tanggal || '') + ' ' + (detail?.waktu || '')"></div></div>
                    <div><span class="text-[#6C7771]">IP Address:</span><div class="font-mono font-semibold" x-text="detail?.ip_address"></div></div>
                    <div class="sm:col-span-2"><span class="text-[#6C7771]">Endpoint:</span><div class="font-mono text-[11px] break-all" x-text="(detail?.http_method || '') + ' /' + (detail?.url || '')"></div></div>
                    <div class="sm:col-span-2"><span class="text-[#6C7771]">Keterangan:</span><div class="font-medium text-[#111A15]" x-text="detail?.description"></div></div>
                </div>

                <div x-show="detail?.meta && Object.keys(detail.meta).length > 0">
                    <div class="mb-1.5 font-bold text-[#4F5A54]">Data Payload (Tersaring):</div>
                    <pre class="overflow-x-auto rounded-2xl bg-[#0B2318] p-3.5 font-mono text-[10.5px] text-emerald-200" x-text="JSON.stringify(detail?.meta || {}, null, 2)"></pre>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const eventBadge = (ev) => {
        if (ev === 'DELETE') return 'bg-rose-100 text-rose-800';
        if (ev === 'UPDATE') return 'bg-amber-100 text-amber-800';
        if (ev === 'CREATE') return 'bg-[#EAF4EE] text-[#005331]';
        if (ev === 'LOGIN' || ev === 'LOGIN_GOOGLE') return 'bg-sky-100 text-sky-800';
        return 'bg-slate-100 text-slate-700';
    };

    const table = $('#auditLogTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('audit-log.data')),
            data: function (d) {
                d.tanggal_awal = $('#auditAwal').val();
                d.tanggal_akhir = $('#auditAkhir').val();
                d.module = $('#auditModule').val();
                d.event = $('#auditEvent').val();
                d.user_id = $('#auditUser').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'waktu',
                render: (d, t, r) => `<div class="font-bold text-[#111A15]">${r.tanggal}</div><div class="text-[11px] font-mono text-[#6C7771]">${r.waktu}</div>`
            },
            {
                data: 'user_name',
                render: (d, t, r) => `<div class="font-semibold text-[#111A15]">${r.user_name}</div><div class="text-[10.5px] text-[#6C7771]">${r.user_role}</div>`
            },
            {
                data: 'event',
                render: (d) => `<span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${eventBadge(d)}">${d}</span>`
            },
            { data: 'module', render: (d) => `<span class="font-medium text-[#18221D]">${d}</span>` },
            { data: 'description', render: (d) => `<div class="max-w-xs truncate text-[#4F5A54]" title="${d}">${d}</div>` },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-right',
                render: (d, t, r) => {
                    const encoded = btoa(unescape(encodeURIComponent(JSON.stringify(r))));
                    return `<button type="button" onclick="window.dispatchEvent(new CustomEvent('open-audit-detail', { detail: JSON.parse(decodeURIComponent(escape(atob('${encoded}')))) }))" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-[#DCE2DE] text-[#18221D] hover:bg-[#005331] hover:text-white transition" title="Lihat Detail"><i data-lucide="eye" class="h-3.5 w-3.5"></i></button>`;
                }
            }
        ]
    });

    window.sopoRegisterTable(table);
    $('#auditAwal, #auditAkhir, #auditModule, #auditEvent, #auditUser').on('change', () => table.ajax.reload());
});
</script>
@endpush
