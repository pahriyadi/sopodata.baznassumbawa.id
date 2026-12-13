@extends('layouts.app')

@section('title', 'Tahapan Status Berkas — SopoData')
@section('header', 'Master Tahapan Status Berkas')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Tambah Tahapan Baru</h2>
        <form method="POST" action="{{ route('master.status.store') }}" onsubmit="return confirm('Yakin ingin menambahkan tahapan status berkas baru ini?')" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="kode_status" placeholder="Kode Status (cth: SURVEY_ULANG)" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="nama_status" placeholder="Nama Status" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="number" name="urutan" placeholder="Urutan (angka)" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <select name="warna_badge" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="sky">Biru (Sky)</option>
                <option value="amber">Kuning (Amber)</option>
                <option value="violet">Ungu (Violet)</option>
                <option value="emerald">Hijau (Emerald)</option>
                <option value="rose">Merah (Rose)</option>
            </select>
            <textarea name="keterangan_publik" rows="2" placeholder="Keterangan yang dilihat pemohon..." required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            <label class="inline-flex items-center gap-2 text-slate-700">
                <input type="checkbox" name="is_final" value="1" class="rounded border-slate-300 text-emerald-700">
                Status Akhir (Final)
            </label>
            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">Simpan Status</button>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Daftar Tahapan Progres Berkas</h2>
        <div class="space-y-2 text-xs">
            @foreach ($statuses as $st)
                <div class="flex items-start justify-between rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <div>
                        <div class="font-bold text-slate-900">{{ $st->urutan }}. {{ $st->nama_status }} <span class="font-mono text-[11px] text-slate-500">({{ $st->kode_status }})</span></div>
                        <div class="mt-0.5 text-slate-600">{{ $st->keterangan_publik }}</div>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-0.5 font-semibold text-slate-700 border border-slate-200">
                        {{ $st->permohonans_count }} berkas
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
