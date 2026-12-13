@extends('layouts.guest')

@section('title', 'Cek Progres Berkas — BAZNAS Kabupaten Sumbawa')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
        <div class="text-center">
            <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                Layanan Transparansi Pemohon
            </span>
            <h1 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">Lacak Progres Berkas Permohonan</h1>
            <p class="mt-2 text-sm text-slate-600">Masukkan <strong>Kode Tracking</strong> (contoh: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">SBW-XXXXXX</code>) atau <strong>Nomor Registrasi</strong> yang diberikan oleh petugas layanan.</p>
        </div>

        <form method="GET" action="{{ route('public.tracking.cek') }}" class="mt-6 flex flex-col gap-3 sm:flex-row">
            <input type="text" name="kode" value="{{ $kode }}" required
                placeholder="Masukkan Kode Tracking atau Nomor Registrasi..."
                class="flex-1 rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20">
            <button type="submit" class="rounded-xl bg-emerald-700 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-800 transition">
                Cek Progres
            </button>
        </form>

        @if ($notFound)
            <div class="mt-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-center text-sm text-rose-800">
                Berkas dengan kode <strong>{{ $kode }}</strong> tidak ditemukan. Pastikan kode tracking atau nomor registrasi sudah sesuai.
            </div>
        @endif

        @if ($permohonan)
            <div class="mt-8 space-y-6 border-t border-slate-200 pt-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-slate-50 p-3.5">
                        <div class="text-[11px] font-medium text-slate-500">Nomor Registrasi</div>
                        <div class="mt-1 text-sm font-bold text-slate-900">{{ $permohonan->nomor_registrasi }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3.5">
                        <div class="text-[11px] font-medium text-slate-500">Nama Mustahik</div>
                        <div class="mt-1 text-sm font-bold text-slate-900">{{ $permohonan->mustahik->nama_lengkap }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-3.5">
                        <div class="text-[11px] font-medium text-slate-500">Program / Jenis</div>
                        <div class="mt-1 text-sm font-semibold text-slate-800">{{ $permohonan->programBantuan->nama_program }}</div>
                        <div class="text-xs text-slate-500">{{ $permohonan->jenisPermohonan->nama_jenis }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-3.5 border border-emerald-200">
                        <div class="text-[11px] font-medium text-emerald-700">Status Terkini</div>
                        <div class="mt-1 text-sm font-bold text-emerald-900">{{ $permohonan->statusBerkas->nama_status }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold text-slate-900 mb-4">Riwayat Perjalanan Berkas</h2>
                    <ol class="relative border-s-2 border-emerald-200 ms-3 space-y-5">
                        @forelse ($permohonan->trackingBerkas as $track)
                            <li class="ms-6">
                                <span class="absolute -start-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-emerald-700 text-[10px] font-bold text-white ring-4 ring-white">
                                    {{ $loop->iteration }}
                                </span>
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-slate-900">{{ $track->statusBerkas->nama_status }}</span>
                                        <time class="text-xs text-slate-500">{{ $track->created_at->translatedFormat('d M Y, H:i') }} WITA</time>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600">
                                        {{ $track->keterangan ?: $track->statusBerkas->keterangan_publik }}
                                    </p>
                                </div>
                            </li>
                        @empty
                            <li class="ms-6 text-xs text-slate-500">Belum ada catatan progres publik.</li>
                        @endforelse
                    </ol>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
