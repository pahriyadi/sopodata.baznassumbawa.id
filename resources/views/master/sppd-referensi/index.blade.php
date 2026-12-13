@extends('layouts.app')

@section('title', 'Daftar Pegawai — SopoData')
@section('header', 'Referensi Dinamis: Daftar Pegawai & Pimpinan')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Tambah Pegawai / Pimpinan</h2>
        <form method="POST" action="{{ route('master.sppd.pegawai.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700">Nama Lengkap &amp; Gelar *</label>
                <input type="text" name="nama" placeholder="Contoh: Riky Anggara, S.Kom" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Jabatan / Bidang *</label>
                <input type="text" name="jabatan" placeholder="Contoh: Bid. Adm, Sdm dan Umum" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#00812E] px-3 py-2.5 font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="user-plus" class="h-4 w-4"></i> Tambah Pegawai
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Daftar Pegawai &amp; Pimpinan ({{ $pegawais->count() }})</h2>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse ($pegawais as $peg)
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <div>
                        <div class="font-semibold {{ $peg->is_active ? 'text-slate-900' : 'text-slate-400 line-through' }}">{{ $peg->nama }}</div>
                        <div class="text-[11px] text-slate-500">{{ $peg->jabatan }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('master.sppd.pegawai.toggle', $peg) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" title="{{ $peg->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" class="inline-flex items-center rounded-lg bg-slate-100 p-1.5 text-slate-700 hover:bg-slate-200">
                                <i data-lucide="power" class="h-3.5 w-3.5"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('master.sppd.pegawai.destroy', $peg) }}" onsubmit="return confirm('Hapus pegawai ini dari referensi?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-slate-500">Belum ada data pegawai.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
