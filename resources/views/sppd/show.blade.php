@extends('layouts.app')

@section('title', $sppd->nomor_sppd.' — SPPD')
@section('header', 'Detail SPPD: '.$sppd->nomor_sppd)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-[#005331]">{{ $sppd->nomor_sppd }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ ($sppd->sumber_dana ?? 'AMIL') === 'APBD' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' }}">
                Dana {{ $sppd->sumber_dana ?? 'AMIL' }}
            </span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                {{ $sppd->status_sppd === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($sppd->status_sppd === 'Disetujui' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800') }}">
                {{ $sppd->status_sppd }}
            </span>
        </div>
        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $sppd->pegawai_nama }} — {{ $sppd->pegawai_jabatan }}</h2>
        <div class="text-xs text-slate-500">
            Surat Tugas: <strong>{{ $sppd->nomor_surat_tugas }}</strong> •
            Tujuan: <strong>{{ $sppd->tempat_tujuan }}</strong> •
            {{ $sppd->tanggal_berangkat->format('d/m/Y') }} s.d. {{ $sppd->tanggal_kembali->format('d/m/Y') }} ({{ $sppd->lama_hari }} hari)
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('sppd.index') }}" title="Kembali" class="inline-flex items-center rounded-lg border border-slate-300 p-2 text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
        @if ($sppd->status_sppd !== 'Selesai')
            <a href="{{ route('sppd.edit', $sppd) }}" title="Edit" class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 p-2 text-amber-800 hover:bg-amber-100">
                <i data-lucide="pencil" class="h-4 w-4"></i>
            </a>
        @endif
        <a href="{{ route('sppd.preview', ['sppd' => $sppd, 'jenis' => 'surat-tugas']) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg border border-[#00812E] bg-emerald-50 px-3 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
            <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
            Surat Tugas
        </a>
        <a href="{{ route('sppd.preview', ['sppd' => $sppd, 'jenis' => 'sppd']) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg border border-[#00812E] bg-emerald-50 px-3 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
            <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
            Lembar SPPD
        </a>
        <a href="{{ route('sppd.preview', ['sppd' => $sppd, 'jenis' => 'lengkap']) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="printer" class="h-4 w-4"></i>
            Cetak Lengkap (ST + SPPD)
        </a>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 text-xs space-y-4">
        <h3 class="text-sm font-bold text-slate-900">Rincian Perjalanan Dinas</h3>
        <div class="grid grid-cols-3 gap-2 border-b border-slate-100 pb-3">
            <div class="text-slate-500">Pejabat Pemberi Perintah</div>
            <div class="col-span-2 font-semibold text-slate-900">{{ $sppd->pejabat_nama }} ({{ $sppd->pejabat_jabatan }})</div>
            <div class="text-slate-500">Kategori Perjalanan</div>
            <div class="col-span-2">
                <span class="inline-block rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($sppd->kategori_perjalanan ?? 'Dalam Daerah') === 'Luar Daerah' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    Perjalanan Dinas {{ $sppd->kategori_perjalanan ?? 'Dalam Daerah' }}
                </span>
            </div>
            <div class="text-slate-500">Alat Angkut</div>
            <div class="col-span-2 text-slate-800">{{ $sppd->alat_angkut }}</div>
            <div class="text-slate-500">Rute Perjalanan</div>
            <div class="col-span-2 text-slate-800">{{ $sppd->tempat_berangkat }} &rarr; {{ $sppd->tempat_tujuan }}</div>
            <div class="text-slate-500">Pembebanan Anggaran</div>
            <div class="col-span-2 font-semibold text-[#005331]">{{ $sppd->pembebanan_anggaran }}</div>
            <div class="text-slate-500">Total Biaya Perjalanan</div>
            <div class="col-span-2 font-bold text-slate-900">Rp {{ number_format((float) $sppd->biaya_perjalanan, 0, ',', '.') }}</div>
            <div class="text-slate-500">Nominal Pegawai Utama</div>
            <div class="col-span-2 text-slate-800">{{ $sppd->pegawai_nama }} &mdash; <span class="font-semibold">Rp {{ number_format((float) ($sppd->nominal_pegawai ?? 0), 0, ',', '.') }}</span></div>
        </div>
        <div>
            <div class="font-semibold text-slate-700 mb-1">Maksud Perjalanan Dinas:</div>
            <p class="leading-relaxed text-slate-700">{{ $sppd->maksud_perjalanan }}</p>
        </div>
        @if (! empty($sppd->pengikut))
            <div>
                <div class="font-semibold text-slate-700 mb-1">Daftar Pengikut &amp; Nominal Per Orang:</div>
                <ul class="list-decimal pl-5 space-y-0.5 text-slate-700">
                    @foreach ($sppd->pengikut as $p)
                        <li>{{ $p['nama'] }} ({{ $p['jabatan'] }}) &mdash; <span class="font-semibold text-slate-900">Rp {{ number_format((float) ($p['nominal'] ?? 0), 0, ',', '.') }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($sppd->keterangan_lain)
            <div>
                <div class="font-semibold text-slate-700 mb-1">Keterangan Lain-lain:</div>
                <p class="text-slate-700">{{ $sppd->keterangan_lain }}</p>
            </div>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Status Perjalanan Dinas</h3>
        <form method="POST" action="{{ route('sppd.status', $sppd) }}" class="space-y-3 text-xs">
            @csrf
            @method('PATCH')
            <div>
                <label class="block font-semibold text-slate-700">Status SPPD *</label>
                <select name="status_sppd" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (['Draft', 'Disetujui', 'Selesai'] as $st)
                        <option value="{{ $st }}" @selected($sppd->status_sppd === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full rounded-xl bg-slate-800 px-4 py-2.5 text-xs font-semibold text-white hover:bg-slate-900">
                Simpan Status
            </button>
        </form>
    </div>
</div>
@endsection
