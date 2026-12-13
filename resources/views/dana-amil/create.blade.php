@extends('layouts.app')

@section('title', 'Buat Pengajuan Dana Amil — SopoData')
@section('header', 'Buat Pengajuan Pengeluaran Dana Amil')

@section('content')
@php
    $initialItems = old('uraian')
        ? collect(old('uraian'))->map(fn ($u, $i) => ['uraian' => $u, 'nominal' => old('nominal')[$i] ?? 0])->values()->all()
        : [['uraian' => '', 'nominal' => 0]];
@endphp
<div class="rounded-2xl border border-slate-200 bg-white p-6">
    <form method="POST" action="{{ route('dana-amil.store') }}" class="space-y-5" x-data="{
        items: {{ \Illuminate\Support\Js::from($initialItems) }},
        kategoris: @js($kategoris->pluck('nama_kategori')->values()),
        selectedKategori: @js(old('kategori_pengeluaran', '')),
        showAddKategori: false,
        newKategori: '',
        savingKategori: false,
        async tambahKategori() {
            const nama = (this.newKategori || '').trim();
            if (!nama || this.savingKategori) return;
            this.savingKategori = true;
            try {
                const res = await fetch(@js(route('dana-amil.kategori.store')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ nama_kategori: nama })
                });
                if (res.ok) {
                    const data = await res.json();
                    if (!this.kategoris.includes(data.nama_kategori)) {
                        this.kategoris.push(data.nama_kategori);
                        this.kategoris.sort((a, b) => a.localeCompare(b));
                    }
                    this.selectedKategori = data.nama_kategori;
                    this.newKategori = '';
                    this.showAddKategori = false;
                }
            } finally {
                this.savingKategori = false;
            }
        },
        addRow() { this.items.push({ uraian: '', nominal: 0 }); },
        removeRow(idx) { if (this.items.length > 1) this.items.splice(idx, 1); },
        get total() { return this.items.reduce((s, r) => s + (parseFloat(r.nominal) || 0), 0); }
    }">
        @csrf

        <div class="grid gap-4 sm:grid-cols-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Nomor Surat *</label>
                <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $defaultNomor) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nomor_surat') <p class="mt-1 text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Surat *</label>
                <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', date('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Lampiran</label>
                <input type="text" name="lampiran" value="{{ old('lampiran', '-') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Kepada Yth. *</label>
                <input type="text" name="kepada_yth" value="{{ old('kepada_yth', 'Ketua BAZNAS Kab. Sumbawa') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between gap-2">
                    <label class="block font-semibold text-slate-700">Kategori Pengeluaran *</label>
                    <button type="button" @click="showAddKategori = !showAddKategori" class="text-[11px] font-semibold text-[#00812E] hover:underline">+ Tambah Kategori</button>
                </div>
                <select name="kategori_pengeluaran" x-model="selectedKategori" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">-- Pilih Kategori Pengeluaran --</option>
                    <template x-for="kat in kategoris" :key="kat">
                        <option :value="kat" x-text="kat" :selected="kat === selectedKategori"></option>
                    </template>
                </select>
                <div x-show="showAddKategori" style="display:none;" class="mt-1.5 flex gap-1.5">
                    <input type="text" x-model="newKategori" placeholder="Contoh: Pemeliharaan Gedung Kantor" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <button type="button" @click="tambahKategori()" :disabled="savingKategori" class="rounded-lg bg-[#00812E] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#005331]">Simpan</button>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Perihal Pengajuan *</label>
                <input type="text" name="perihal" value="{{ old('perihal') }}" placeholder="Contoh: Permohonan Perbaikan Kendaraan Dinas" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700">Paragraf Pembuka Surat *</label>
            <textarea name="paragraf_pembuka" rows="2" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('paragraf_pembuka', 'Bersama ini kami sampaikan surat permohonan pengeluaran dana amil untuk kebutuhan operasional BAZNAS Kabupaten Sumbawa.') }}</textarea>
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700">Kalimat Pengantar Rincian *</label>
            <input type="text" name="kalimat_rincian" value="{{ old('kalimat_rincian', 'Adapun rincian kebutuhan yang harus dipenuhi adalah sebagai berikut :') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="mb-2 flex items-center justify-between">
                <label class="text-xs font-bold text-slate-800">Daftar Rincian Kebutuhan (Bernomor 1, 2, 3...) *</label>
                <button type="button" @click="addRow()" class="inline-flex items-center gap-1 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah Baris
                </button>
            </div>
            <div class="space-y-2">
                <template x-for="(item, idx) in items" :key="idx">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-6 text-center text-xs font-bold text-slate-600" x-text="(idx + 1) + '.'"></span>
                        <input type="text" name="uraian[]" x-model="item.uraian" required placeholder="Uraian kebutuhan / item pengeluaran..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="number" name="nominal[]" x-model="item.nominal" min="0" step="1000" placeholder="Nominal (Rp)" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-right">
                        <button type="button" @click="removeRow(idx)" title="Hapus Baris" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-700 hover:bg-rose-100" x-show="items.length > 1">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                    </div>
                </template>
            </div>
            <div class="mt-3 flex items-center justify-end gap-3 border-t border-slate-200 pt-3 text-xs">
                <span class="font-semibold text-slate-600">Total Estimasi Dana Amil:</span>
                <span class="text-sm font-bold text-[#005331]" x-text="'Rp ' + total.toLocaleString('id-ID')"></span>
            </div>
            @error('uraian') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700">Paragraf Penutup Surat *</label>
            <textarea name="paragraf_penutup" rows="2" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('paragraf_penutup', 'Demikian Surat Permohonan ini kami sampaikan agar dapat terealisasi. Atas perhatiannya kami ucapkan terima kasih.') }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-xs rounded-xl border border-slate-200 p-4">
            <div class="space-y-3">
                <div class="font-bold text-slate-800">Mengetahui (Kiri)</div>
                <div>
                    <label class="block font-semibold text-slate-700">Jabatan *</label>
                    <input type="text" name="mengetahui_jabatan" value="{{ old('mengetahui_jabatan', 'Wakil Ketua IV') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nama Lengkap *</label>
                    <input type="text" name="mengetahui_nama" value="{{ old('mengetahui_nama', 'M. Lutfi Makki, S.Pd.,M. Si') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="space-y-3">
                <div class="font-bold text-slate-800">Diajukan Oleh (Kanan)</div>
                <div>
                    <label class="block font-semibold text-slate-700">Jabatan *</label>
                    <input type="text" name="pengaju_jabatan" value="{{ old('pengaju_jabatan', 'Kabid P2-ASMU') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nama Lengkap *</label>
                    <input type="text" name="pengaju_nama" value="{{ old('pengaju_nama', 'Zulfa Azizah, A.Md') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('dana-amil.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">Simpan Pengajuan Dana Amil</button>
        </div>
    </form>
</div>
@endsection
