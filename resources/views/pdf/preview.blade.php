@extends('layouts.app')

@section('title', $title.' — Preview Dokumen')
@section('header', 'Preview Dokumen: '.$title)

@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
    <div class="flex items-center gap-3">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali
        </a>
        <div>
            <div class="text-sm font-bold text-slate-900">{{ $title }}</div>
            <div class="text-xs text-slate-500">Periksa kesesuaian format dokumen sebelum mengunduh atau mencetak.</div>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="document.getElementById('pdfFrame').contentWindow.print()"
            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="printer" class="h-4 w-4"></i>
            Cetak Langsung
        </button>
        <a href="{{ $downloadUrl }}"
            class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331] transition">
            <i data-lucide="download" class="h-4 w-4"></i>
            Download PDF
        </a>
    </div>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-800 shadow-sm">
    <iframe id="pdfFrame" src="{{ $streamUrl }}" class="h-[78vh] w-full bg-white" title="{{ $title }}"></iframe>
</div>
@endsection
