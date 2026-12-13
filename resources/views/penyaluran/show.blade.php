@extends('layouts.app')

@section('title', $penyaluran->kode_penyaluran.' — Riwayat Lengkap Penyaluran')
@section('header', 'Informasi Lengkap Penyaluran per Mustahik')

@section('content')
@php
    $p = $penyaluran->permohonan;
    $m = $penyaluran->mustahik;
    $pleno = $p->latestKeputusanPleno;
    $closingItem = $p->closingItem;
@endphp

<!-- Ringkasan Header -->
<div class="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-lg bg-[#005331] px-3 py-1 text-xs font-bold text-white">{{ $penyaluran->kode_penyaluran }}</span>
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-[#005331]">{{ $penyaluran->status_penyaluran }}</span>
            <span class="text-xs text-slate-500">Berita Acara: <strong>{{ $penyaluran->nomor_berita_acara ?: '-' }}</strong></span>
        </div>
        <h2 class="mt-2 text-lg font-bold text-slate-900">{{ $m->nama_lengkap }}</h2>
        <p class="text-xs text-slate-500">
            Kode Mustahik Resmi: <strong class="text-[#00812E]">{{ $m->kode_mustahik ?: '-' }}</strong> •
            NIK: <span class="font-mono">{{ $m->nik }}</span> •
            Asnaf: <strong>{{ $penyaluran->asnaf->nama_asnaf }}</strong>
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('penyaluran.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Kembali
        </a>
        <a href="{{ route('preview.tracking-card', $p) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="printer" class="h-3.5 w-3.5"></i> Preview Tracking
        </a>
        <a href="{{ route('preview.berita-acara', $penyaluran) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="file-text" class="h-3.5 w-3.5"></i> Preview Berita Acara PDF
        </a>
    </div>
</div>

<!-- 5 Tahap Perjalanan Data dari Awal sampai Akhir -->
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-2">
        <!-- Tahap 1: Registrasi Administrasi -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
            <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="flex items-center gap-2 text-sm font-bold text-[#005331]">
                    <i data-lucide="file-plus-2" class="h-4 w-4"></i>
                    1. Tahap Administrasi & Registrasi Awal
                </h3>
                <a href="{{ route('preview.surat-permohonan', $p) }}" target="_blank" rel="noopener" class="font-semibold text-[#00812E] hover:underline">Preview Surat Permohonan</a>
            </div>
            <div class="grid gap-2.5 sm:grid-cols-2">
                <div><span class="text-slate-500">Nomor Registrasi:</span> <strong class="block text-slate-900">{{ $p->nomor_registrasi }}</strong></div>
                <div><span class="text-slate-500">Kode Tracking:</span> <strong class="block text-[#00812E]">{{ $p->kode_tracking }}</strong></div>
                <div><span class="text-slate-500">Tanggal Pengajuan:</span> <strong class="block">{{ $p->tanggal_pengajuan->format('d/m/Y') }}</strong></div>
                <div><span class="text-slate-500">Admin Registrasi:</span> <strong class="block">{{ $p->adminRegistrasi->name }}</strong></div>
                <div><span class="text-slate-500">Program & Jenis:</span> <strong class="block">{{ $p->programBantuan->nama_program }} — {{ $p->jenisPermohonan->nama_jenis }}</strong></div>
                <div><span class="text-slate-500">Pemohon / Pendamping:</span> <strong class="block">{{ $p->pemohon->nama_lengkap }} ({{ $p->pemohon->hubungan_mustahik }})</strong></div>
                <div class="sm:col-span-2"><span class="text-slate-500">Perihal:</span> <strong class="block">{{ $p->perihal }}</strong></div>
            </div>
        </div>

        <!-- Tahap 2: Disposisi -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
            <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="flex items-center gap-2 text-sm font-bold text-[#005331]">
                    <i data-lucide="forward" class="h-4 w-4"></i>
                    2. Lembar Disposisi Pimpinan
                </h3>
                <a href="{{ route('preview.disposisi', $p) }}" target="_blank" rel="noopener" class="font-semibold text-[#00812E] hover:underline">Preview Disposisi</a>
            </div>
            @forelse ($p->lembarDisposisis as $disp)
                <div class="mb-2 rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <div class="flex justify-between font-semibold text-slate-900">
                        <span>{{ $disp->sifat_disposisi }} → {{ $disp->kepadaJabatan->nama_jabatan ?? '-' }}</span>
                        <span class="text-slate-500">{{ $disp->tanggal_disposisi->format('d/m/Y') }}</span>
                    </div>
                    <p class="mt-1 text-slate-700">{{ $disp->isi_disposisi }}</p>
                </div>
            @empty
                <p class="text-slate-500">Tidak ada catatan disposisi.</p>
            @endforelse
        </div>

        <!-- Tahap 3 & 4: Rapat Pleno & Closing Mingguan -->
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                <h3 class="mb-3 flex items-center gap-2 border-b border-slate-100 pb-2.5 text-sm font-bold text-[#005331]">
                    <i data-lucide="gavel" class="h-4 w-4"></i>
                    3. Keputusan Rapat Pleno
                </h3>
                @if ($pleno)
                    <div class="space-y-1.5">
                        <div><span class="text-slate-500">Nomor Pleno:</span> <strong>{{ $pleno->rapatPleno->nomor_pleno }}</strong></div>
                        <div><span class="text-slate-500">Tanggal:</span> <strong>{{ $pleno->rapatPleno->tanggal_pleno->format('d/m/Y') }}</strong></div>
                        <div><span class="text-slate-500">Keputusan:</span> <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-[#005331]">{{ $pleno->keputusan }}</span></div>
                        <div><span class="text-slate-500">Nominal Pleno:</span> <strong class="text-[#00812E]">Rp {{ number_format($pleno->nominal_disetujui, 0, ',', '.') }}</strong></div>
                        <div><span class="text-slate-500">Bentuk:</span> {{ $pleno->bentuk_bantuan }}</div>
                    </div>
                @else
                    <p class="text-slate-500">Belum melalui Rapat Pleno.</p>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
                <h3 class="mb-3 flex items-center gap-2 border-b border-slate-100 pb-2.5 text-sm font-bold text-[#005331]">
                    <i data-lucide="calendar-check-2" class="h-4 w-4"></i>
                    4. Closing Mingguan Bendahara
                </h3>
                @if ($closingItem)
                    <div class="space-y-1.5">
                        <div><span class="text-slate-500">Kode Closing:</span> <strong>{{ $closingItem->closingMingguan->kode_closing }}</strong></div>
                        <div><span class="text-slate-500">Tanggal Cair:</span> <strong>{{ $closingItem->closingMingguan->tanggal_closing->format('d/m/Y') }}</strong></div>
                        <div><span class="text-slate-500">Bendahara:</span> {{ $closingItem->closingMingguan->bendahara->name }}</div>
                        <div><span class="text-slate-500">Nominal Cair:</span> <strong class="text-[#00812E]">Rp {{ number_format($closingItem->nominal_cair, 0, ',', '.') }}</strong></div>
                        <div><span class="text-slate-500">Resmi Mustahik:</span> {{ $m->tanggal_resmi?->format('d/m/Y') ?: '-' }}</div>
                    </div>
                @else
                    <p class="text-slate-500">Belum masuk closing mingguan.</p>
                @endif
            </div>
        </div>

        <!-- Tahap 5: Realisasi Penyaluran Akhir -->
        <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50/50 p-5 text-xs">
            <h3 class="mb-3 flex items-center gap-2 border-b border-emerald-200 pb-2.5 text-sm font-bold text-[#005331]">
                <i data-lucide="hand-heart" class="h-4 w-4"></i>
                5. Realisasi Penyaluran Akhir
            </h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><span class="text-slate-500">Tanggal Penyaluran:</span> <strong class="block text-slate-900">{{ $penyaluran->tanggal_penyaluran->format('d/m/Y') }}</strong></div>
                <div><span class="text-slate-500">Nominal Disalurkan:</span> <strong class="block text-sm text-[#00812E]">Rp {{ number_format($penyaluran->nominal_disalurkan, 0, ',', '.') }}</strong></div>
                <div><span class="text-slate-500">Metode Penyaluran:</span> <strong class="block">{{ $penyaluran->metode_penyaluran }}</strong></div>
                <div><span class="text-slate-500">Penerima Aktual:</span> <strong class="block">{{ $penyaluran->nama_penerima_aktual }}</strong></div>
                <div><span class="text-slate-500">Petugas Penyalur:</span> <strong class="block">{{ $penyaluran->petugasPenyalur->name }}</strong></div>
                <div><span class="text-slate-500">Nomor Berita Acara:</span> <strong class="block">{{ $penyaluran->nomor_berita_acara ?: '-' }}</strong></div>
            </div>
            @if ($penyaluran->bukti_foto_path)
                <div class="mt-4">
                    <div class="mb-1 font-semibold text-slate-700">Foto Bukti Penyaluran:</div>
                    <img src="{{ asset('storage/'.$penyaluran->bukti_foto_path) }}" alt="Bukti Penyaluran" class="max-h-60 rounded-xl border border-slate-200 object-cover">
                </div>
            @endif
        </div>
    </div>

    <!-- Kolom Kanan: Timeline Lengkap dari Awal sampai Akhir -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs">
        <h3 class="mb-4 flex items-center gap-2 text-sm font-bold text-[#005331]">
            <i data-lucide="git-commit-horizontal" class="h-4 w-4"></i>
            Jejak Proses (Awal s.d. Akhir)
        </h3>
        <ol class="relative border-s-2 border-emerald-200 ms-2.5 space-y-4">
            @foreach ($p->trackingBerkas as $tr)
                <li class="ms-5">
                    <span class="absolute -start-2 flex h-4 w-4 items-center justify-center rounded-full bg-[#00812E] ring-4 ring-white"></span>
                    <div class="font-bold text-slate-900">{{ $tr->statusBerkas->nama_status }}</div>
                    <div class="text-[11px] text-slate-500">{{ $tr->created_at->format('d/m/Y H:i') }} • {{ $tr->user->name }}</div>
                    @if ($tr->keterangan)
                        <div class="mt-1 rounded-lg bg-slate-50 p-2 text-[11px] text-slate-700">{{ $tr->keterangan }}</div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</div>
@endsection
