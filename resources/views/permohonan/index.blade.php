@extends('layouts.app')

@section('title', 'Daftar Permohonan — SopoData')
@section('header', 'Administrasi Permohonan')

@section('content')
<div x-data="{
    drawerItem: null,
    drawerMode: 'preview',
    iframeLoading: false,
    toastMsg: null,
    statusForm: { status_berkas_id: '', keterangan: '', saving: false },
    showToast(msg) {
        this.toastMsg = msg;
        setTimeout(() => { this.toastMsg = null; }, 3500);
    },
    openCreate() {
        this.drawerItem = { is_create: true, mustahik_nama: 'Registrasi Permohonan Baru', kode_tracking: 'FORM BARU', status: 'Draft', nomor_registrasi: 'Input Data Pemohon, Mustahik & Lampiran', program: '' };
        this.drawerMode = 'create';
        this.iframeLoading = true;
    },
    openDrawer(item, mode = 'preview') {
        this.drawerItem = item;
        this.statusForm = { status_berkas_id: String(item.status_id || ''), keterangan: '', saving: false };
        this.setMode(mode);
    },
    setMode(mode) {
        this.drawerMode = mode;
        if (mode !== 'preview') {
            this.iframeLoading = true;
        }
    },
    closeDrawer() {
        this.drawerItem = null;
        if (window.permohonanTableInstance) {
            window.permohonanTableInstance.ajax.reload(null, false);
        }
    },
    async submitQuickStatus() {
        if (!this.drawerItem?.status_url || this.statusForm.saving) return;
        this.statusForm.saving = true;
        try {
            const res = await fetch(this.drawerItem.status_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({
                    status_berkas_id: this.statusForm.status_berkas_id,
                    keterangan: this.statusForm.keterangan,
                    tampil_ke_publik: true
                })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                this.drawerItem.status = data.status;
                this.drawerItem.status_id = data.status_id;
                this.statusForm.keterangan = '';
                this.showToast(data.message);
                if (window.permohonanTableInstance) {
                    window.permohonanTableInstance.ajax.reload(null, false);
                }
            } else {
                alert(data.message || 'Gagal memperbarui status berkas.');
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan.');
        } finally {
            this.statusForm.saving = false;
        }
    },
    get iframeSrc() {
        if (!this.drawerItem || this.drawerMode === 'preview') return 'about:blank';
        if (this.drawerMode === 'create') return @js(route('permohonan.create', ['embed' => 1]));
        if (this.drawerMode === 'kelola') return this.drawerItem.show_url + '?embed=1';
        if (this.drawerMode === 'edit') return this.drawerItem.edit_url + '?embed=1';
        if (this.drawerMode === 'print') return this.drawerItem.preview_tracking_url;
        return 'about:blank';
    },
    get drawerWidthClass() {
        if (['create', 'kelola', 'edit'].includes(this.drawerMode)) return 'max-w-5xl';
        if (this.drawerMode === 'print') return 'max-w-3xl';
        return 'max-w-lg';
    }
}" @open-permohonan-drawer.window="openDrawer($event.detail.row, $event.detail.mode || 'preview')" @sopo-close-drawer.window="if (drawerItem) closeDrawer()">
<!-- Floating Toast Notification -->
<div x-show="toastMsg" x-transition x-cloak style="display:none;" class="fixed bottom-5 right-5 z-[1050] flex items-center gap-2 rounded-xl border border-emerald-200 bg-[#005331] px-4 py-3 text-xs font-semibold text-white shadow-lg">
    <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-300"></i>
    <span x-text="toastMsg"></span>
</div>
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap gap-2">
        <select id="filterProgram" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Program</option>
            @foreach ($programs as $prog)
                <option value="{{ $prog->id }}">{{ $prog->nama_program }}</option>
            @endforeach
        </select>
        <select id="filterStatus" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->id }}">{{ $st->nama_status }}</option>
            @endforeach
        </select>
    </div>

    <button type="button" @click="openCreate()" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331] transition">
        <i data-lucide="plus" class="h-4 w-4"></i>
        Registrasi Permohonan
    </button>
</div>

<div class="rounded-2xl border border-slate-200 bg-white p-4">
    <table id="permohonanTable" class="display responsive nowrap w-full text-left text-xs">
        <thead>
            <tr>
                <th>Tanggal & Kode</th>
                <th>Calon / Mustahik</th>
                <th>Pemohon / Pendamping</th>
                <th>Program & Jenis</th>
                <th>Status Berkas</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>

<!-- Unified Workspace Right Drawer: Pratinjau, Kelola (6 Tab), Edit, & Print PDF -->
<template x-teleport="body">
    <div x-show="drawerItem" x-cloak @keydown.escape.window="closeDrawer()" class="fixed inset-0 z-[999] overflow-hidden" style="display:none;">
        <div x-show="drawerItem"
            x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            @click="closeDrawer()"
            class="fixed inset-0 bg-slate-900/55 backdrop-blur-[1px]"></div>

        <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
            <div x-show="drawerItem"
                x-transition:enter="transform transition ease-out duration-250" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                :class="drawerWidthClass"
                class="w-screen flex flex-col bg-white shadow-2xl border-l border-slate-200 transition-all duration-200">
                <!-- Header + Mode Switcher -->
                <div class="shrink-0 border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="font-bold text-[#005331]" x-text="drawerItem?.kode_tracking"></span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-semibold text-slate-900 truncate" x-text="drawerItem?.mustahik_nama"></span>
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-[#005331]" x-text="drawerItem?.status"></span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-slate-500" x-text="drawerItem?.nomor_registrasi + ' • ' + (drawerItem?.program || '')"></div>
                        </div>
                        <button type="button" @click="closeDrawer()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700" title="Tutup &amp; Segarkan Tabel">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>

                    <!-- Mode Tabs inside Drawer -->
                    <div x-show="drawerMode !== 'create'" class="mt-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[11px] font-semibold">
                            <button type="button" @click="setMode('preview')"
                                :class="drawerMode === 'preview' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:bg-slate-50'"
                                class="rounded-md px-3 py-1.5 transition">Ringkasan</button>
                            <button type="button" @click="setMode('kelola')"
                                :class="drawerMode === 'kelola' ? 'bg-[#00812E] text-white' : 'text-slate-600 hover:bg-slate-50'"
                                class="rounded-md px-3 py-1.5 transition">Kelola &amp; Tab Dokumen</button>
                            <template x-if="drawerItem?.can_edit">
                                <button type="button" @click="setMode('edit')"
                                    :class="drawerMode === 'edit' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                                    class="rounded-md px-3 py-1.5 transition">Edit Data</button>
                            </template>
                            <button type="button" @click="setMode('print')"
                                :class="drawerMode === 'print' ? 'bg-blue-700 text-white' : 'text-slate-600 hover:bg-slate-50'"
                                class="rounded-md px-3 py-1.5 transition">Cetak Tracking</button>
                        </div>
                        <a :href="drawerItem?.show_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#005331] hover:underline">
                            Tab Baru &nearr;
                        </a>
                    </div>
                </div>

                <!-- Mode: Preview Ringkas -->
                <div x-show="drawerMode === 'preview'" class="flex-1 overflow-y-auto p-6 space-y-4 text-xs">
                    <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3">
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-500">Status Berkas Saat Ini</div>
                            <div class="mt-0.5 font-bold text-[#005331]" x-text="drawerItem?.status"></div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] text-slate-500" x-text="drawerItem?.tanggal"></div>
                            <template x-if="drawerItem?.is_jalur_harian">
                                <span class="mt-0.5 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Jalur Harian / Direktif</span>
                            </template>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Calon / Mustahik</div>
                            <div class="mt-0.5 font-bold text-slate-900" x-text="drawerItem?.mustahik_nama"></div>
                            <div class="text-[11px] text-slate-500" x-text="drawerItem?.mustahik_tipe === 'lembaga' ? (drawerItem?.mustahik_kategori || 'Lembaga') : ('NIK: ' + (drawerItem?.mustahik_nik || '-'))"></div>
                            <div class="text-[11px] text-slate-500" x-text="'HP: ' + (drawerItem?.mustahik_hp || '-')"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Pemohon / Pendamping</div>
                            <div class="mt-0.5 font-bold text-slate-900" x-text="drawerItem?.pemohon_nama"></div>
                            <div class="text-[11px] text-slate-500" x-text="drawerItem?.pemohon_hubungan"></div>
                            <div class="text-[11px] text-slate-500" x-text="'HP: ' + (drawerItem?.pemohon_hp || '-')"></div>
                        </div>
                        <div class="sm:col-span-2 border-t border-slate-200 pt-2.5">
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Wilayah</div>
                            <div class="mt-0.5 font-medium text-slate-800" x-text="drawerItem?.wilayah"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Program Bantuan</div>
                            <div class="mt-0.5 font-semibold text-[#005331]" x-text="drawerItem?.program"></div>
                        </div>
                        <div>
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Jenis Permohonan</div>
                            <div class="mt-0.5 font-medium text-slate-800" x-text="drawerItem?.jenis"></div>
                        </div>
                        <div class="sm:col-span-2">
                            <div class="text-[10px] font-semibold uppercase text-slate-400">Perihal</div>
                            <div class="mt-0.5 text-slate-700 leading-relaxed" x-text="drawerItem?.perihal"></div>
                        </div>
                    </div>

                    <form @submit.prevent="submitQuickStatus()" class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                        <div class="font-bold text-slate-900">Perbarui Progres Status Berkas (Tanpa Reload)</div>
                        <div>
                            <label class="block font-semibold text-slate-700">Tahapan Status Baru *</label>
                            <select x-model="statusForm.status_berkas_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->id }}">{{ $st->nama_status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Catatan Progres</label>
                            <input type="text" x-model="statusForm.keterangan" placeholder="Catatan singkat pembaruan berkas..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <button type="submit" :disabled="statusForm.saving" class="w-full rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331] disabled:opacity-60">
                            <span x-text="statusForm.saving ? 'Menyimpan...' : 'Simpan Status Berkas'"></span>
                        </button>
                    </form>
                </div>

                <!-- Mode: Kelola / Edit / Print (Embedded Workspace) -->
                <div x-show="drawerMode !== 'preview'" class="relative flex-1 bg-[#F4F7F5]">
                    <div x-show="iframeLoading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/80 text-xs font-semibold text-[#005331]">
                        Memuat ruang kerja permohonan...
                    </div>
                    <iframe :src="iframeSrc" @load="iframeLoading = false" class="h-full w-full border-0"></iframe>
                </div>
            </div>
        </div>
    </div>
</template>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const table = $('#permohonanTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('permohonan.data')),
            data: function (d) {
                d.program_bantuan_id = $('#filterProgram').val();
                d.status_berkas_id = $('#filterStatus').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'kode_tracking',
                render: (data, type, row) => `
                    <div class="font-bold text-[#005331]">${row.kode_tracking}</div>
                    <div class="text-[11px] text-slate-500">${row.nomor_registrasi}</div>
                    <div class="text-[11px] text-slate-400">${row.tanggal}</div>`
            },
            {
                data: 'mustahik_nama',
                render: (data, type, row) => `
                    <div class="font-semibold text-slate-900">${row.mustahik_nama}</div>
                    <div class="text-[11px] font-mono text-slate-500">${row.mustahik_tipe === 'lembaga' ? `<span class="font-sans rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">${row.mustahik_kategori || 'Lembaga / Kegiatan'}</span>` : `NIK: ${row.mustahik_nik || '-'}`}</div>
                    <div class="text-[11px] text-slate-400">${row.wilayah}</div>`
            },
            {
                data: 'pemohon_nama',
                orderable: false,
                render: (data, type, row) => `
                    <div class="font-medium text-slate-800">${row.pemohon_nama}</div>
                    <div class="text-[11px] text-slate-500">${row.pemohon_hubungan}</div>`
            },
            {
                data: 'program',
                orderable: false,
                render: (data, type, row) => `
                    <div class="font-semibold text-slate-800">${row.program}</div>
                    <div class="text-[11px] text-slate-500">${row.jenis}</div>`
            },
            {
                data: 'status',
                orderable: false,
                render: (data) => `<span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-[#005331] border border-emerald-200">${data}</span>`
            },
            {
                data: null,
                orderable: false,
                className: 'text-right whitespace-nowrap',
                render: (data, type, row) => {
                    const rowJson = JSON.stringify(row).replace(/"/g, '&quot;');
                    return `
                    <div class="inline-flex items-center gap-1">
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-permohonan-drawer', { detail: { row: JSON.parse(this.dataset.row), mode: 'kelola' } }))" data-row="${rowJson}" title="Kelola, Ringkasan &amp; Cetak" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                        </button>
                        ${row.can_edit
                            ? `<button type="button" onclick="window.dispatchEvent(new CustomEvent('open-permohonan-drawer', { detail: { row: JSON.parse(this.dataset.row), mode: 'edit' } }))" data-row="${rowJson}" title="Edit Permohonan" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 p-1.5 text-amber-800 hover:bg-amber-100"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></button>`
                            : `<span title="Terkunci: sudah selesai Rapat Pleno" class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400"><i data-lucide="lock" class="h-3.5 w-3.5"></i></span>`
                        }
                        ${row.can_delete
                            ? `<button type="button" onclick="window.deletePermohonanAjax('${row.destroy_url}')" title="Hapus (Tanpa Reload)" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>`
                            : `<button type="button" onclick="window.dispatchEvent(new CustomEvent('open-permohonan-drawer', { detail: { row: JSON.parse(this.dataset.row), mode: 'kelola' } }))" data-row="${rowJson}" title="Hapus terkunci: ajukan izin ke Admin/Pimpinan" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-400 hover:bg-slate-200"><i data-lucide="shield-off" class="h-3.5 w-3.5"></i></button>`
                        }
                    </div>`;
                }
            }
        ],
        drawCallback: () => { if (window.lucide) lucide.createIcons(); }
    });

    window.permohonanTableInstance = table;
    $('#filterProgram, #filterStatus').on('change', () => table.ajax.reload());

    window.addEventListener('message', function (event) {
        if (!event.data) return;
        if (event.data.type === 'sopo-table-refresh') {
            table.ajax.reload(null, false);
        }
        if (event.data.type === 'sopo-close-drawer') {
            window.dispatchEvent(new CustomEvent('sopo-close-drawer'));
        }
    });

    window.deletePermohonanAjax = async function (url) {
        if (!confirm('Hapus permohonan ini?')) return;
        try {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                table.ajax.reload(null, false);
            } else {
                alert(data.message || 'Gagal menghapus permohonan.');
            }
        } catch (e) {
            alert('Terjadi kesalahan jaringan saat menghapus.');
        }
    };
});
</script>
@endpush
