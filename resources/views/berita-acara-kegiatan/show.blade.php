@extends('layouts.app')

@section('title', $ba->nomor_berita_acara.' — Berita Acara Kegiatan')
@section('header', 'Berita Acara: '.$ba->nomor_berita_acara)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-[#005331]">{{ $ba->nomor_berita_acara }}</span>
            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">{{ $ba->jenis_kegiatan }}</span>
        </div>
        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $ba->nama_kegiatan }}</h2>
        <div class="text-xs text-slate-500">
            {{ $ba->tanggal_kegiatan->translatedFormat('l, d F Y') }} • {{ $ba->waktu_kegiatan ?: '-' }} • {{ $ba->tempat_kegiatan }}
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('berita-acara-kegiatan.index') }}" title="Kembali" class="inline-flex items-center rounded-lg border border-slate-300 p-2 text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
        <a href="{{ route('berita-acara-kegiatan.edit', $ba) }}" title="Edit & Kelola Foto" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 p-2 text-amber-800 hover:bg-amber-100">
            <i data-lucide="pencil" class="h-4 w-4"></i>
        </a>
        <a href="{{ route('berita-acara-kegiatan.preview', $ba) }}" target="_blank" rel="noopener" title="Preview & Cetak PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-2 text-white hover:bg-[#005331]">
            <i data-lucide="file-text" class="h-4 w-4"></i>
        </a>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 text-xs space-y-4">
        <h3 class="text-sm font-bold text-slate-900">Rincian Berita Acara</h3>
        <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-3">
            <div class="text-slate-500">Peserta / Pihak Terlibat</div>
            <div class="col-span-2 font-medium text-slate-900">{{ $ba->peserta_kegiatan ?: '-' }}</div>
            <div class="text-slate-500">Penandatangan 1</div>
            <div class="col-span-2 text-slate-800">{{ $ba->penandatangan_1_nama }} ({{ $ba->penandatangan_1_jabatan }})</div>
            <div class="text-slate-500">Penandatangan 2</div>
            <div class="col-span-2 text-slate-800">{{ $ba->penandatangan_2_nama }} ({{ $ba->penandatangan_2_jabatan }})</div>
        </div>
        <div>
            <div class="font-semibold text-slate-700 mb-1">Uraian / Hasil Kegiatan:</div>
            <div class="leading-relaxed text-slate-700 whitespace-pre-line">{{ $ba->uraian_kegiatan }}</div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Lampiran Foto Dokumentasi ({{ count($ba->lampiran_fotos ?? []) }})</h3>
        @if (! empty($ba->lampiran_fotos))
            <div class="space-y-3">
                @foreach ($ba->lampiran_fotos as $foto)
                    <div class="rounded-xl border border-slate-200 p-2">
                        <img src="{{ asset('storage/'.$foto['path']) }}" alt="Dokumentasi" class="h-40 w-full rounded-lg object-cover">
                        <div class="mt-1.5 text-xs text-slate-600">{{ $foto['keterangan'] ?? 'Dokumentasi Kegiatan' }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-500">Belum ada foto dokumentasi terlampir. Klik <strong>Edit &amp; Kelola Foto</strong> untuk mengunggah.</p>
        @endif
    </div>
</div>
@endsection
