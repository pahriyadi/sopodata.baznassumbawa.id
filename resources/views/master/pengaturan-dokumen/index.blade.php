@extends('layouts.app')

@section('title', 'Pengaturan Dokumen & KOP — SopoData')
@section('header', 'Pengaturan KOP Surat & Pimpinan')

@section('content')
<div class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6">
    <div class="mb-5 border-b border-slate-100 pb-3">
        <h2 class="flex items-center gap-2 text-sm font-bold text-[#005331]">
            <i data-lucide="file-cog" class="h-4 w-4"></i>
            Pengaturan KOP Resmi & Nama Ketua / Pimpinan
        </h2>
        <p class="mt-1 text-xs text-slate-500">Pengaturan ini otomatis diterapkan sebagai KOP wajib dan penandatangan pada seluruh surat PDF yang dicetak dari sistem.</p>
    </div>

    <form method="POST" action="{{ route('master.pengaturan-dokumen.update') }}" enctype="multipart/form-data"
        onsubmit="return confirm('Yakin ingin menyimpan pengaturan KOP & Pimpinan dokumen ini?')" class="grid gap-4 sm:grid-cols-2 text-xs">
        @csrf
        @method('PUT')

        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Nama Lembaga (Baris 1 KOP) *</label>
            <input type="text" name="nama_lembaga" value="{{ old('nama_lembaga', $pengaturan->nama_lembaga) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Nama Daerah (Baris 2 KOP) *</label>
            <input type="text" name="nama_daerah" value="{{ old('nama_daerah', $pengaturan->nama_daerah) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Kota Surat (Titimangsa) *</label>
            <input type="text" name="kota_surat" value="{{ old('kota_surat', $pengaturan->kota_surat) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Alamat KOP</label>
            <input type="text" name="alamat_kop" value="{{ old('alamat_kop', $pengaturan->alamat_kop) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Kontak KOP (Telp / Email / Website)</label>
            <input type="text" name="kontak_kop" value="{{ old('kontak_kop', $pengaturan->kontak_kop) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Nama Ketua / Pimpinan *</label>
            <input type="text" name="nama_ketua" value="{{ old('nama_ketua', $pengaturan->nama_ketua) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Jabatan Penandatangan *</label>
            <input type="text" name="jabatan_penandatangan" value="{{ old('jabatan_penandatangan', $pengaturan->jabatan_penandatangan) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Logo KOP Resmi (PNG/JPG, maks. 2MB)</label>
            @if ($pengaturan->logo_path)
                <div class="my-2 flex items-center gap-3">
                    <img src="{{ asset('storage/'.$pengaturan->logo_path) }}" alt="Logo KOP" class="h-14 rounded border border-slate-200 p-1">
                    <span class="text-[11px] text-slate-500">Logo KOP aktif saat ini</span>
                </div>
            @endif
            <input type="file" name="logo" accept=".png,.jpg,.jpeg" class="mt-1 w-full text-xs">
        </div>

        <div>
            <label class="block font-semibold text-slate-700">Ukuran Tinggi Logo di PDF (px) *</label>
            <input type="number" name="logo_height" min="40" max="250" step="5" value="{{ old('logo_height', $pengaturan->logo_height ?? 110) }}" required
                class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="mt-1 text-[11px] text-slate-500">Rentang 40px – 250px (default: 110px).</p>
        </div>

        <div class="sm:col-span-2">
            <label class="block font-semibold text-slate-700">Opsi "Dengan Hormat Harap" pada Lembar Disposisi (1 baris = 1 opsi)</label>
            <textarea name="opsi_instruksi_disposisi" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">{{ old('opsi_instruksi_disposisi', $pengaturan->opsi_instruksi_disposisi ?: implode("\n", $pengaturan->instruksiList())) }}</textarea>
        </div>

        <div class="sm:col-span-2 flex justify-end pt-2">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-5 py-2.5 font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="save" class="h-4 w-4"></i> Simpan Pengaturan Dokumen
            </button>
        </div>
    </form>
</div>
@endsection
