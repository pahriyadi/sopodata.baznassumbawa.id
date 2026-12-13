@extends('layouts.app')

@section('title', $pengajuan->nomor_surat.' — Pengajuan Dana Amil')
@section('header', 'Detail Pengajuan Dana Amil: '.$pengajuan->nomor_surat)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-bold text-[#005331]">{{ $pengajuan->nomor_surat }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                {{ $pengajuan->status_pengajuan === 'Dicairkan' ? 'bg-emerald-100 text-emerald-800' : ($pengajuan->status_pengajuan === 'Disetujui' ? 'bg-blue-100 text-blue-800' : ($pengajuan->status_pengajuan === 'Ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')) }}">
                {{ $pengajuan->status_pengajuan }}
            </span>
            @if ($pengajuan->kategori_pengeluaran)
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                    {{ $pengajuan->kategori_pengeluaran }}
                </span>
            @endif
        </div>
        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $pengajuan->perihal }}</h2>
        <div class="text-xs text-slate-500">
            Tanggal Surat: {{ $pengajuan->tanggal_surat->format('d/m/Y') }} •
            Diajukan oleh: {{ $pengajuan->pengaju_nama }} ({{ $pengajuan->pengaju_jabatan }})
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('dana-amil.index') }}" title="Kembali" class="inline-flex items-center rounded-lg border border-slate-300 p-2 text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
        @if ($pengajuan->status_pengajuan !== 'Dicairkan')
            <a href="{{ route('dana-amil.edit', $pengajuan) }}" title="Edit Surat" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 p-2 text-amber-800 hover:bg-amber-100">
                <i data-lucide="pencil" class="h-4 w-4"></i>
            </a>
        @endif
        <a href="{{ route('dana-amil.preview', $pengajuan) }}" target="_blank" rel="noopener" title="Preview & Cetak Surat PDF" class="inline-flex items-center rounded-lg bg-[#00812E] p-2 text-white hover:bg-[#005331]">
            <i data-lucide="file-text" class="h-4 w-4"></i>
        </a>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs space-y-3">
            <h3 class="text-sm font-bold text-slate-900">Isi Surat Permohonan</h3>
            <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-3">
                <div class="text-slate-500">Kepada Yth.</div>
                <div class="col-span-2 font-semibold text-slate-900">{{ $pengajuan->kepada_yth }}</div>
                <div class="text-slate-500">Lampiran</div>
                <div class="col-span-2 text-slate-700">{{ $pengajuan->lampiran ?: '-' }}</div>
            </div>
            <p class="leading-relaxed text-slate-700">{{ $pengajuan->paragraf_pembuka }}</p>
            <p class="font-medium text-slate-800">{{ $pengajuan->kalimat_rincian }}</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 w-10">No</th>
                            <th class="px-3 py-2">Uraian Kebutuhan</th>
                            <th class="px-3 py-2 text-right">Estimasi (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($pengajuan->daftar_kebutuhan ?? [] as $item)
                            <tr>
                                <td class="px-3 py-2">{{ $loop->iteration }}.</td>
                                <td class="px-3 py-2 text-slate-800">{{ $item['uraian'] ?? '' }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-slate-900">
                                    {{ ! empty($item['nominal']) ? 'Rp '.number_format((float) $item['nominal'], 0, ',', '.') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-emerald-50 font-bold text-[#005331]">
                            <td colspan="2" class="px-3 py-2 text-right">TOTAL PENGAJUAN DANA AMIL</td>
                            <td class="px-3 py-2 text-right">Rp {{ number_format((float) $pengajuan->total_nominal, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="leading-relaxed text-slate-700">{{ $pengajuan->paragraf_penutup }}</p>
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Persetujuan &amp; Catatan Ketua</h3>
            <form method="POST" action="{{ route('dana-amil.status', $pengajuan) }}" class="space-y-3 text-xs">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block font-semibold text-slate-700">Status Pengajuan *</label>
                    <select name="status_pengajuan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (['Diajukan', 'Disetujui', 'Ditolak', 'Dicairkan'] as $st)
                            <option value="{{ $st }}" @selected($pengajuan->status_pengajuan === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Catatan Ketua</label>
                    <textarea name="catatan_ketua" rows="4" placeholder="Isi catatan / disposisi Ketua (akan tampil di kotak Catatan Ketua pada PDF)..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_ketua', $pengajuan->catatan_ketua) }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-900">
                    Simpan Status &amp; Catatan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
