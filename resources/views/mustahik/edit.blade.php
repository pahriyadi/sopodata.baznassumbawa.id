@extends('layouts.app')

@section('title', 'Edit Mustahik — SopoData')
@section('header', 'Edit Data Mustahik')

@section('content')
@php
    $kecamatanData = $kecamatans->map(fn ($k) => [
        'id' => $k->id,
        'nama' => $k->nama_kecamatan,
        'desas' => $k->desas->map(fn ($d) => ['id' => $d->id, 'nama' => $d->nama_desa])->values(),
    ])->values();
@endphp

<div class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6"
    x-data="{
        tipe: @js(old('tipe_mustahik', $mustahik->tipe_mustahik ?? 'perorangan')),
        kecamatans: @js($kecamatanData),
        kecamatan_id: @js((string) old('kecamatan_id', $mustahik->desa?->kecamatan_id ?? '')),
        desa_id: @js((string) old('desa_id', $mustahik->desa_id ?? '')),
        filteredDesas() {
            const k = this.kecamatans.find(x => String(x.id) === String(this.kecamatan_id));
            return k ? k.desas : [];
        }
    }">
    <form method="POST" action="{{ route('mustahik.update', $mustahik) }}" onsubmit="return confirm('Yakin ingin menyimpan perubahan data mustahik ini?')" class="grid gap-4 sm:grid-cols-2 text-xs">
        @csrf
        @method('PUT')
        <input type="hidden" name="tipe_mustahik" :value="tipe">

        <div class="sm:col-span-2 flex items-center justify-between border-b border-slate-100 pb-3">
            <span class="font-bold text-slate-800">Tipe Penerima Manfaat</span>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 font-semibold">
                <button type="button" @click="tipe = 'perorangan'" :class="tipe === 'perorangan' ? 'bg-[#00812E] text-white' : 'text-slate-600'" class="rounded-lg px-3 py-1">Perorangan</button>
                <button type="button" @click="tipe = 'lembaga'" :class="tipe === 'lembaga' ? 'bg-[#00812E] text-white' : 'text-slate-600'" class="rounded-lg px-3 py-1">Masjid / Lembaga / Kegiatan</button>
            </div>
        </div>

        <div x-show="tipe === 'lembaga'" class="sm:col-span-2" style="display:none;">
            <label class="block font-semibold text-slate-700">Kategori Lembaga / Kegiatan *</label>
            <select name="kategori_lembaga" :required="tipe === 'lembaga'" :disabled="tipe !== 'lembaga'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Kategori --</option>
                @foreach (['Masjid / Mushalla', 'Majelis Taklim / TPQ', 'Kegiatan Keagamaan', 'Kegiatan Kampus / Ormawa', 'Kegiatan Sosial / Panitia', 'Lembaga / Organisasi Lainnya'] as $kat)
                    <option value="{{ $kat }}" @selected(old('kategori_lembaga', $mustahik->kategori_lembaga) === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="tipe === 'perorangan'">
            <label class="block font-semibold text-slate-700">NIK (16 Digit) *</label>
            <input type="text" name="nik" maxlength="16" value="{{ old('nik', $mustahik->nik) }}" :required="tipe === 'perorangan'" :disabled="tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div x-show="tipe === 'perorangan'">
            <label class="block font-semibold text-slate-700">Nomor KK (16 Digit) *</label>
            <input type="text" name="no_kk" maxlength="16" value="{{ old('no_kk', $mustahik->no_kk) }}" :required="tipe === 'perorangan'" :disabled="tipe !== 'perorangan'" placeholder="5204xxxxxxxxxxxx" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block font-semibold text-slate-700" x-text="tipe === 'lembaga' ? 'Nama Masjid / Lembaga / Kegiatan *' : 'Nama Lengkap *'"></label>
            <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $mustahik->nama_lengkap) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div x-show="tipe === 'perorangan'">
            <label class="block font-semibold text-slate-700">Jenis Kelamin *</label>
            <select name="jenis_kelamin" :required="tipe === 'perorangan'" :disabled="tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="L" @selected(old('jenis_kelamin', $mustahik->jenis_kelamin) === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $mustahik->jenis_kelamin) === 'P')>Perempuan</option>
            </select>
        </div>
        <div x-show="tipe === 'perorangan'">
            <label class="block font-semibold text-slate-700">Tempat Lahir</label>
            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $mustahik->tempat_lahir) }}" :disabled="tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div x-show="tipe === 'perorangan'">
            <label class="block font-semibold text-slate-700">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $mustahik->tanggal_lahir?->format('Y-m-d')) }}" :disabled="tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block font-semibold text-slate-700">No. HP / WhatsApp</label>
            <input type="text" name="no_hp" value="{{ old('no_hp', $mustahik->no_hp) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block font-semibold text-slate-700">Asnaf</label>
            <select name="asnaf_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Asnaf --</option>
                @foreach ($asnafs as $a)
                    <option value="{{ $a->id }}" @selected(old('asnaf_id', $mustahik->asnaf_id) == $a->id)>{{ $a->nama_asnaf }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700">Kecamatan *</label>
            <select x-model="kecamatan_id" @change="desa_id = ''" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Kecamatan --</option>
                <template x-for="k in kecamatans" :key="k.id">
                    <option :value="String(k.id)" x-text="k.nama" :selected="String(k.id) === String(kecamatan_id)"></option>
                </template>
            </select>
        </div>
        <div>
            <label class="block font-semibold text-slate-700">Desa / Kelurahan *</label>
            <select name="desa_id" x-model="desa_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">-- Pilih Desa/Kelurahan --</option>
                <template x-for="d in filteredDesas()" :key="d.id">
                    <option :value="String(d.id)" x-text="d.nama" :selected="String(d.id) === String(desa_id)"></option>
                </template>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Pekerjaan</label>
            <input type="text" name="pekerjaan" value="{{ old('pekerjaan', $mustahik->pekerjaan) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Alamat Lengkap (RT/RW/Dusun) *</label>
            <textarea name="alamat" rows="2" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat', $mustahik->alamat) }}</textarea>
        </div>
        <div class="sm:col-span-2 flex justify-end gap-2">
            <a href="{{ route('mustahik.show', $mustahik) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                <i data-lucide="x" class="h-4 w-4"></i> Batal
            </a>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-5 py-2 font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="save" class="h-4 w-4"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
