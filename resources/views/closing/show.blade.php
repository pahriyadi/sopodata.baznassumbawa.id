@extends('layouts.app')

@section('title', $closingMingguan->kode_closing.' — Closing Transaksi')
@section('header', 'Detail Closing '.($closingMingguan->jenis_closing === 'harian' ? 'Harian' : 'Mingguan').': '.$closingMingguan->kode_closing)

@section('content')
@php
    $isAdminOrPimpinan = auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']);
    $nextFriday = $closingMingguan->tanggal_closing->copy()->next(\Carbon\Carbon::FRIDAY);
    $defaultHariTanggal = $nextFriday->locale('id')->translatedFormat('l, j F Y');
    $defaultPukul = '07.45 Wita';
    $defaultLokasi = 'Masjid At-Taqwa Kelurahan Bugis (Sebelah Kantor Bapenda Kab. Sumbawa)';
    $defaultTemplate = "Assalamualaikum Warahmatullahi Wabarakatuh\n\nKami dari Bidang Keuangan BAZNAS Kab. Sumbawa menginformasikan untuk permohonan bantuan dana yang telah diajukan kepada kami telah di tindak lanjuti.\n\nDiharapkan kepada Bapak/Ibu {nama_pemohon} (Mustahik: {nama_mustahik}) untuk datang ke kantor kami untuk mengikuti kegiatan 'NGABAR' (Ngaji Bareng BAZNAS) yang dilaksanakan pada:\n\nHari : {hari_tanggal}\nPukul : {pukul}\nLokasi : {lokasi}\n\nDemikian untuk permakluman, terimakasih.\nWassalamu'alaikum Warahmatullahi Wabarakatuh\n\n\n\n*NOTE*\n*Diwajibkan hadir dan mengikuti pengajian bagi semua penerima manfaat. Pelayanan bantuan hanya akan di lakukan dalam kegiatan pengajian\n*Diharapkan kepada penerima manfaat untuk datang tepat waktu dan berpakaian rapi (muslim/muslimah)\n*Diharapkan untuk seluruh penerima manfaat membawa Materai 10rb (cukup satu saja)\n*Untuk bantuan kepada Mushollah, Masjid, TPQ atau Bantuan kepada organisasi lainnya diharapkan membawa stempel (dikecualikan untuk penerima bantuan pendamping pasien/sakit dan modal usaha)*";

    $waContacts = [];
    foreach ($closingMingguan->items as $it) {
        $raw = $it->permohonan?->pemohon?->no_hp ?: $it->permohonan?->mustahik?->no_hp;
        $digits = preg_replace('/\D/', '', (string) $raw);
        if (strlen($digits) >= 9) {
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62'.$digits;
            }
            $waContacts[$it->id] = [
                'phone' => $digits,
                'pemohon' => $it->permohonan?->pemohon?->nama_lengkap ?? 'Bapak/Ibu',
                'mustahik' => $it->permohonan?->mustahik?->nama_lengkap ?? '-',
                'kode_tracking' => $it->permohonan?->kode_tracking ?? '-',
            ];
        }
    }
    $uniquePhones = collect($waContacts)->pluck('phone')->unique()->values();
@endphp

<div x-data="{
    ...closingWaManager({
        hariTanggal: @js(old('hari_tanggal', $defaultHariTanggal)),
        pukul: @js(old('pukul', $defaultPukul)),
        lokasi: @js(old('lokasi', $defaultLokasi)),
        template: @js(old('template_pesan', $defaultTemplate)),
        uniquePhones: @js($uniquePhones)
    }),
    editHeaderOpen: window.location.hash === '#edit-closing'
}" id="edit-closing" class="space-y-6">

    <!-- Header Ringkasan Closing -->
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-[#005331] border border-emerald-200">{{ $closingMingguan->kode_closing }}</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">{{ $uniquePhones->count() }} nomor WA aktif</span>
            </div>
            <div class="mt-2 text-xs text-slate-600">
                Tanggal Closing: <strong>{{ $closingMingguan->tanggal_closing->format('d/m/Y') }}</strong> &bull;
                Periode: {{ $closingMingguan->periode_awal->format('d/m/Y') }} s.d. {{ $closingMingguan->periode_akhir->format('d/m/Y') }} &bull;
                Bendahara: <strong>{{ $closingMingguan->bendahara->name }}</strong>
            </div>
            <div class="mt-1.5 text-sm font-bold text-slate-900">
                Total Pencairan: <span class="text-[#00812E]">Rp {{ number_format($closingMingguan->total_nominal, 0, ',', '.') }}</span>
                <span class="text-xs font-normal text-slate-500">({{ $closingMingguan->jumlah_berkas }} Mustahik Resmi)</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('closing.index', ['tab' => $closingMingguan->jenis_closing === 'harian' ? 'harian' : 'mingguan']) }}" title="Kembali" class="inline-flex items-center rounded-lg border border-slate-300 p-2 text-slate-700 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
            </a>
            <button type="button" @click="waOpen = !waOpen" class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                <i data-lucide="message-circle" class="h-4 w-4 text-[#25D366]"></i>
                Broadcast WA NGABAR ({{ $uniquePhones->count() }})
            </button>
            <a href="{{ route('preview.closing-mingguan', $closingMingguan) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="file-text" class="h-4 w-4"></i>
                Preview PDF
            </a>
            @if ($isAdminOrPimpinan)
                <button type="button" @click="editHeaderOpen = !editHeaderOpen" title="Edit Info & Tanggal Closing" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                    <i data-lucide="pencil" class="h-4 w-4"></i> Edit Info Closing
                </button>
            @endif
            @if ($isAdminOrPimpinan && ! $closingMingguan->items()->whereHas('permohonan', fn ($q) => $q->whereHas('penyaluran'))->exists())
                <form method="POST" action="{{ route('closing.destroy', $closingMingguan) }}" onsubmit="return confirm('Yakin ingin menghapus riwayat Closing Mingguan ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" title="Hapus Riwayat Closing (Khusus Admin/Pimpinan)" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                        <i data-lucide="trash-2" class="h-4 w-4"></i> Hapus Closing
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if ($isAdminOrPimpinan)
        <div x-show="editHeaderOpen" style="display:none;" class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-xs">
            <h3 class="mb-3 flex items-center gap-1.5 text-sm font-bold text-slate-900">
                <i data-lucide="pencil" class="h-4 w-4 text-amber-700"></i> Edit Informasi Header Closing
            </h3>
            <form method="POST" action="{{ route('closing.update', $closingMingguan) }}" class="grid gap-3 sm:grid-cols-4 items-end">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700">Tanggal Closing *</label>
                    <input type="date" name="tanggal_closing" value="{{ old('tanggal_closing', $closingMingguan->tanggal_closing->format('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Periode Awal *</label>
                    <input type="date" name="periode_awal" value="{{ old('periode_awal', $closingMingguan->periode_awal->format('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Periode Akhir *</label>
                    <input type="date" name="periode_akhir" value="{{ old('periode_akhir', $closingMingguan->periode_akhir->format('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                </div>
                <div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">
                        <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan Info Closing
                    </button>
                </div>
                <div class="sm:col-span-4">
                    <label class="block font-semibold text-slate-700">Catatan Closing</label>
                    <input type="text" name="catatan" value="{{ old('catatan', $closingMingguan->catatan) }}" placeholder="Catatan tambahan..." class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                </div>
            </form>
        </div>
    @endif

    <!-- Panel Broadcast Pemberitahuan WA (NGABAR) -->
    <div x-show="waOpen" class="rounded-2xl border border-emerald-200 bg-white p-5 text-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-[#00812E]">
                    <i data-lucide="message-circle" class="h-4 w-4"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Pemberitahuan WhatsApp Kegiatan NGABAR (Broadcast Sekali Klik)</h3>
                    <p class="text-[11px] text-slate-500">Sesuaikan Hari, Pukul, Lokasi &amp; kalimat template di bawah. Berlaku untuk chat WA per baris maupun kirim massal.</p>
                </div>
            </div>
            <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $waGatewayReady ? 'bg-emerald-100 text-[#005331]' : 'bg-amber-100 text-amber-800' }}">
                {{ $waGatewayReady ? 'WA Gateway API Aktif' : 'Mode WA Business Web / Manual (Gateway Belum Diisi)' }}
            </span>
        </div>

        <form method="POST" action="{{ route('closing.broadcast-wa', $closingMingguan) }}" onsubmit="return confirm('Kirim pesan pemberitahuan NGABAR ke semua nomor WA aktif pada closing ini?')" class="space-y-4">
            @csrf
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="block font-semibold text-slate-700">Hari &amp; Tanggal *</label>
                    <input type="text" name="hari_tanggal" x-model="hariTanggal" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Pukul *</label>
                    <input type="text" name="pukul" x-model="pukul" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Lokasi Kegiatan *</label>
                    <input type="text" name="lokasi" x-model="lokasi" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                    <label class="font-semibold text-slate-700">Template Pesan Dinamis <span class="font-normal text-slate-400">(Placeholder: {nama_pemohon}, {nama_mustahik}, {hari_tanggal}, {pukul}, {lokasi})</span></label>
                    <button type="button" @click="copyMessage()" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                        <i data-lucide="copy" class="h-3 w-3"></i> Salin Template Pesan
                    </button>
                </div>
                <textarea name="template_pesan" x-model="template" rows="9" required class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-3.5 py-2.5 text-xs font-sans leading-relaxed focus:border-[#00812E] focus:bg-white focus:outline-none"></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="copyPhones()" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                        <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i> Salin Semua Nomor WA ({{ $uniquePhones->count() }})
                    </button>
                    <span x-show="copyNotice" x-text="copyNotice" class="text-[11px] font-semibold text-[#00812E]" style="display:none;"></span>
                </div>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331] shadow-sm">
                    <i data-lucide="send" class="h-4 w-4"></i> Kirim ke Semua Nomor Sekarang ({{ $uniquePhones->count() }} Nomor)
                </button>
            </div>
        </form>
    </div>

    <!-- Tabel Rincian Item Closing (Layout Rapi) -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3 w-10">No</th>
                        <th class="px-4 py-3 min-w-[210px]">Mustahik &amp; Pemohon (WA)</th>
                        <th class="px-4 py-3 min-w-[140px]">Program &amp; Nominal</th>
                        <th class="px-4 py-3 min-w-[360px]">Klasifikasi Keuangan (Asnaf, Dana &amp; IKK)</th>
                        <th class="px-4 py-3 text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($closingMingguan->items as $idx => $item)
                        @php
                            $amil = $item->pengajuanDanaAmil;
                            $sppdItem = $item->sppd;
                            $perm = $item->permohonan;
                            $m = $perm?->mustahik;
                            $pemohon = $perm?->pemohon;
                            $wa = $waContacts[$item->id] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/50 align-top">
                            <td class="px-4 py-3.5 text-slate-500 font-semibold">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3.5 space-y-1">
                                @if ($amil && ! $m)
                                    <div class="font-bold text-slate-900">{{ $amil->perihal }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">Dana Amil</span>
                                        <span class="font-semibold text-[#005331]">{{ $amil->nomor_surat }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        Pengaju: <span class="font-medium text-slate-700">{{ $amil->pengaju_nama }}</span>
                                        @if ($amil->kategori_pengeluaran)
                                            <span>&bull; {{ $amil->kategori_pengeluaran }}</span>
                                        @endif
                                    </div>
                                @elseif ($sppdItem && ! $m)
                                    <div class="font-bold text-slate-900">{{ $sppdItem->pegawai_nama }} &rarr; {{ $sppdItem->tempat_tujuan }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#005331]">SPPD ({{ $sppdItem->sumber_dana }})</span>
                                        <span class="font-semibold text-[#005331]">{{ $sppdItem->nomor_sppd }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        ST: <span class="font-medium text-slate-700">{{ $sppdItem->nomor_surat_tugas }}</span>
                                        &bull; {{ $sppdItem->tanggal_berangkat->format('d/m/Y') }} ({{ $sppdItem->lama_hari }} hari, {{ 1 + count($sppdItem->pengikut ?? []) }} orang)
                                    </div>
                                @else
                                    <div class="font-bold text-slate-900">{{ $m?->nama_lengkap ?? '-' }}</div>
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="font-semibold text-[#005331]">{{ $m?->kode_mustahik ?: $m?->kode_calon }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        @if ($m?->isLembaga())
                                            <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">{{ $m->kategori_lembaga ?: 'Lembaga' }}</span>
                                        @else
                                            <span class="font-mono text-slate-500">{{ $m?->nik ?: '-' }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        Pemohon: <span class="font-medium text-slate-700">{{ $pemohon?->nama_lengkap ?? '-' }}</span>
                                        @if ($wa)
                                            <span class="ml-1 font-mono text-emerald-700">({{ $wa['phone'] }})</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 space-y-1">
                                <div class="font-semibold text-slate-800">
                                    @if ($amil && ! $m)
                                        {{ $amil->kategori_pengeluaran ?: 'Operasional Amil' }}
                                    @elseif ($sppdItem && ! $m)
                                        Perjalanan Dinas {{ $sppdItem->kategori_perjalanan ?? 'Dalam Daerah' }} (SPPD {{ $sppdItem->sumber_dana }})
                                    @else
                                        {{ $perm?->programBantuan?->nama_program ?? '-' }}
                                    @endif
                                </div>
                                <div class="text-sm font-bold text-[#00812E]">Rp {{ number_format($item->nominal_cair, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($isAdminOrPimpinan)
                                    <form method="POST" action="{{ route('closing.item.update', [$closingMingguan, $item]) }}"
                                        x-data="{
                                            sumber: @js($item->sumber_dana ?? 'zakat'),
                                            jenis: @js($item->jenis_dana ?? ''),
                                            map: @js($jenisDanaBySumber),
                                            get jenisOptions() {
                                                return Object.entries(this.map[this.sumber] || {}).map(([val, label]) => ({ val, label }));
                                            },
                                            onSumberChange() {
                                                const opts = this.jenisOptions;
                                                if (!opts.length) {
                                                    this.jenis = '';
                                                } else if (!opts.some(o => o.val === this.jenis)) {
                                                    this.jenis = opts[0].val;
                                                }
                                            }
                                        }"
                                        class="grid gap-2 sm:grid-cols-3">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Nominal Cair (Rp) *</label>
                                            <input type="number" name="nominal_cair" value="{{ (int) $item->nominal_cair }}" min="0" step="1000" required
                                                class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px] font-bold text-[#005331]">
                                        </div>
                                        @if ($amil && ! $m)
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-semibold text-slate-400">Kategori Pengeluaran Amil</label>
                                                <select name="kategori_pengeluaran" class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                                    <option value="">-- Pilih Kategori --</option>
                                                    @foreach ($kategorisAmil as $kat)
                                                        <option value="{{ $kat->nama_kategori }}" @selected(($amil->kategori_pengeluaran ?? $item->keterangan_item) === $kat->nama_kategori)>{{ $kat->nama_kategori }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @else
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-semibold text-slate-400">Keterangan Transaksi</label>
                                                <input type="text" name="keterangan_item" value="{{ $item->keterangan_item }}" placeholder="Opsional..."
                                                    class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Sumber Dana</label>
                                            <select name="sumber_dana" x-model="sumber" @change="onSumberChange()" class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                                @foreach ($sumberDanaOptions as $val => $label)
                                                    <option value="{{ $val }}">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Jenis Dana</label>
                                            <select name="jenis_dana" x-model="jenis" :disabled="sumber === 'amil'" class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px] disabled:bg-slate-100 disabled:text-slate-400">
                                                <template x-if="sumber === 'amil'">
                                                    <option value="">-- Tidak Ada --</option>
                                                </template>
                                                <template x-for="opt in jenisOptions" :key="opt.val">
                                                    <option :value="opt.val" x-text="opt.label" :selected="opt.val === jenis"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Asnaf</label>
                                            <select name="asnaf_id" {{ $m ? '' : 'disabled' }} class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px] disabled:bg-slate-100">
                                                <option value="">-- Asnaf --</option>
                                                @foreach ($asnafs as $a)
                                                    <option value="{{ $a->id }}" @selected($m?->asnaf_id === $a->id)>{{ $a->nama_asnaf }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Sifat</label>
                                            <select name="sifat_penyaluran" class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                                @foreach ($sifatOptions as $val => $label)
                                                    <option value="{{ $val }}" @selected(($item->sifat_penyaluran ?? 'pendistribusian') === $val)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Program Prioritas IKK</label>
                                            <select name="program_prioritas_ikk" class="mt-0.5 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                                @foreach ($ikkOptions as $val => $label)
                                                    <option value="{{ $val }}" @selected(($item->program_prioritas_ikk ?? '') === $val)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-400">Kurban &amp; Ekor</label>
                                            <div class="mt-0.5 flex gap-1">
                                                <select name="jenis_hewan_kurban" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-[11px]">
                                                    @foreach ($kurbanOptions as $val => $label)
                                                        <option value="{{ $val }}" @selected(($item->jenis_hewan_kurban ?? '') === $val)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="number" name="jumlah_ekor_kurban" min="0" value="{{ (int) ($item->jumlah_ekor_kurban ?? 0) }}" class="w-14 rounded-lg border border-slate-300 bg-white px-1.5 py-1.5 text-[11px] text-center" title="Jumlah Ekor">
                                            </div>
                                        </div>
                                        <div class="sm:col-span-3 flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                                            <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-600 cursor-pointer">
                                                <input type="checkbox" name="is_dana_titipan" value="1" @checked($item->is_dana_titipan) class="rounded border-slate-300 text-[#00812E]">
                                                Dana Titipan
                                            </label>
                                            <button type="submit" title="Simpan Klasifikasi" class="inline-flex items-center gap-1 rounded-lg bg-slate-800 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-slate-900">
                                                <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <div class="grid gap-1 text-[11px] text-slate-600 sm:grid-cols-2">
                                        <div><strong>Sumber:</strong> {{ $sumberDanaOptions[$item->sumber_dana ?? 'zakat'] ?? '-' }}</div>
                                        <div><strong>Jenis:</strong> {{ $item->jenis_dana_label }} {{ $item->is_dana_titipan ? '(Titipan)' : '' }}</div>
                                        <div><strong>Asnaf:</strong> {{ $m?->asnaf?->nama_asnaf ?? '-' }}</div>
                                        <div class="sm:col-span-2">
                                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">
                                                <i data-lucide="lock" class="h-3 w-3"></i> Perubahan terkunci (Hanya Admin/Pimpinan)
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    @if ($wa)
                                        <a :href="buildWaUrl(@js($wa))" target="_blank" rel="noopener" title="Chat WhatsApp Pemohon ({{ $wa['phone'] }})"
                                            class="inline-flex items-center rounded-lg bg-[#25D366] p-1.5 text-white hover:bg-[#1da851] shadow-sm">
                                            <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                                        </a>
                                    @else
                                        <span title="Nomor WhatsApp belum tersedia" class="inline-flex cursor-not-allowed items-center rounded-lg border border-slate-200 bg-slate-100 p-1.5 text-slate-300">
                                            <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                                        </span>
                                    @endif
                                    @if ($perm)
                                        <a href="{{ route('permohonan.show', $perm) }}" title="Kelola Penyaluran" class="inline-flex items-center rounded-lg bg-[#00812E] p-1.5 text-white hover:bg-[#005331]">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        </a>
                                    @elseif ($amil)
                                        <a href="{{ route('dana-amil.show', $amil) }}" title="Lihat Pengajuan Dana Amil" class="inline-flex items-center rounded-lg bg-blue-600 p-1.5 text-white hover:bg-blue-700">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ringkasan Dinamis: Jenis Dana & Asnaf + Bidang Program -->
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Rekapitulasi Jenis Dana &amp; Asnaf ({{ $rekap['bulan_label'] }} {{ $rekap['tahun_ini'] }} vs {{ $rekap['tahun_lalu'] }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Uraian</th>
                            <th class="px-3 py-2 text-right">{{ $rekap['tahun_ini'] }}</th>
                            <th class="px-3 py-2 text-right">{{ $rekap['tahun_lalu'] }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/70 font-bold">
                            <td class="px-3 py-2">1. Penyaluran Dana Zakat Maal</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_zakat_maal'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['previous']['total_zakat_maal'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-slate-50/70 font-bold">
                            <td class="px-3 py-2">2. Penyaluran Dana Zakat Fitrah</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_zakat_fitrah'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['previous']['total_zakat_fitrah'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="bg-slate-50/70 font-bold">
                            <td class="px-3 py-2">3. Penyaluran Dana Infak/Sedekah</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_infak'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['previous']['total_infak'], 0, ',', '.') }}</td>
                        </tr>
                        <tr class="border-t-2 border-slate-300 font-bold text-[#005331]">
                            <td class="px-3 py-2">TOTAL PENYALURAN ASNAF</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_asnaf'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['previous']['total_asnaf'], 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Rekapitulasi Penyaluran Berdasarkan Bidang Program</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Bidang Program</th>
                            <th class="px-3 py-2 text-right">Reguler ({{ $rekap['tahun_ini'] }})</th>
                            <th class="px-3 py-2 text-right">Titipan ({{ $rekap['tahun_ini'] }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rekap['bidang_list'] as $bidang)
                            <tr>
                                <td class="px-3 py-2">{{ $bidang }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['bidang'][$bidang] ?? 0, 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['bidang_titipan'][$bidang] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr class="border-t-2 border-slate-300 font-bold text-[#005331]">
                            <td class="px-3 py-2">TOTAL BIDANG PROGRAM</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_bidang'], 0, ',', '.') }}</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format($rekap['current']['total_bidang_titipan'], 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function closingWaManager({ hariTanggal, pukul, lokasi, template, uniquePhones }) {
    return {
        waOpen: true,
        hariTanggal,
        pukul,
        lokasi,
        template,
        uniquePhones,
        copyNotice: '',
        renderMessage(contact) {
            return (this.template || '')
                .replaceAll('{nama_pemohon}', contact?.pemohon || 'Bapak/Ibu')
                .replaceAll('{nama_mustahik}', contact?.mustahik || '-')
                .replaceAll('{kode_tracking}', contact?.kode_tracking || '-')
                .replaceAll('{hari_tanggal}', this.hariTanggal || '')
                .replaceAll('{pukul}', this.pukul || '')
                .replaceAll('{lokasi}', this.lokasi || '');
        },
        buildWaUrl(contact) {
            const msg = this.renderMessage(contact);
            return `https://wa.me/${contact.phone}?text=${encodeURIComponent(msg)}`;
        },
        async copyMessage() {
            const sample = this.renderMessage({ pemohon: 'Bapak/Ibu', mustahik: '-', kode_tracking: '-' });
            await navigator.clipboard.writeText(sample);
            this.copyNotice = 'Template pesan disalin!';
            setTimeout(() => this.copyNotice = '', 2500);
        },
        async copyPhones() {
            await navigator.clipboard.writeText((this.uniquePhones || []).join('\n'));
            this.copyNotice = `${(this.uniquePhones || []).length} nomor WA disalin!`;
            setTimeout(() => this.copyNotice = '', 2500);
        }
    };
}
</script>
@endsection
