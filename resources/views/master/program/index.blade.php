@extends('layouts.app')

@section('title', 'Referensi Program & Syarat — SopoData')
@section('header', 'Master Program, Jenis Permohonan & Dokumen Syarat')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <!-- Program Bantuan -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Program Bantuan</h2>
        <form method="POST" action="{{ route('master.program.store') }}" onsubmit="return confirm('Yakin ingin menambahkan Program Bantuan baru ini?')" class="mb-4 grid gap-2 sm:grid-cols-3 text-xs">
            @csrf
            <input type="text" name="kode_program" placeholder="Kode (cth: SH)" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="nama_program" placeholder="Nama Program" required class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
            <input type="text" name="deskripsi" placeholder="Deskripsi singkat (opsional)" class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 font-semibold text-white hover:bg-emerald-800">+ Tambah</button>
        </form>
        <div class="space-y-2 text-xs">
            @foreach ($programs as $p)
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                    <div>
                        <span class="font-bold text-emerald-800">{{ $p->kode_program }}</span> — <span class="font-semibold text-slate-900">{{ $p->nama_program }}</span>
                    </div>
                    <span class="text-slate-500">{{ $p->jenis_permohonans_count }} jenis</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Referensi Dokumen Syarat -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Referensi Dokumen Syarat (Dinamis)</h2>
        <form method="POST" action="{{ route('master.dokumen.store') }}" onsubmit="return confirm('Yakin ingin menambahkan Referensi Dokumen baru ini?')" class="mb-4 grid gap-2 sm:grid-cols-3 text-xs">
            @csrf
            <input type="text" name="kode_dokumen" placeholder="Kode (cth: KTP)" required class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="nama_dokumen" placeholder="Nama Dokumen Syarat" required class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 font-semibold text-white hover:bg-emerald-800 sm:col-span-3">+ Tambah Referensi Dokumen</button>
        </form>
        <div class="space-y-2 text-xs max-h-64 overflow-y-auto">
            @foreach ($dokumens as $d)
                <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                    <span class="font-medium text-slate-800">{{ $d->nama_dokumen }}</span>
                    <code class="text-[11px] text-slate-500">{{ $d->kode_dokumen }}</code>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Jenis Permohonan -->
<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="mb-3 text-sm font-bold text-slate-900">Jenis Permohonan & Pemetaan Syarat Dokumen</h2>
    <form method="POST" action="{{ route('master.jenis.store') }}" onsubmit="return confirm('Yakin ingin menambahkan Jenis Permohonan baru ini?')" class="mb-5 space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
        @csrf
        <div class="grid gap-3 sm:grid-cols-3">
            <select name="program_bantuan_id" required class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                <option value="">-- Pilih Program --</option>
                @foreach ($programs as $p)
                    <option value="{{ $p->id }}">{{ $p->nama_program }}</option>
                @endforeach
            </select>
            <input type="text" name="kode_jenis" placeholder="Kode (cth: SH-RUJUK)" required class="rounded-lg border border-slate-300 bg-white px-3 py-2">
            <input type="text" name="nama_jenis" placeholder="Nama Jenis Permohonan" required class="rounded-lg border border-slate-300 bg-white px-3 py-2">
            <input type="text" name="judul_disposisi" placeholder="Judul Lembar Disposisi (opsional, cth: LEMBAR DISPOSISI RUMAH SINGGAH)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 sm:col-span-3">
        </div>
        <div>
            <div class="mb-1.5 font-semibold text-slate-700">Opsi Fitur Khusus (Opsional):</div>
            <div class="flex flex-wrap gap-4 mb-3">
                <label class="inline-flex items-center gap-1.5 text-slate-700">
                    <input type="checkbox" name="butuh_rekomendasi_eksternal" value="1" class="rounded border-slate-300 text-[#00812E]">
                    Dapat Menerbitkan Rekomendasi Eksternal (BAZNAS NTB / Lainnya)
                </label>
                <label class="inline-flex items-center gap-1.5 text-slate-700">
                    <input type="checkbox" name="butuh_rumah_singgah" value="1" class="rounded border-slate-300 text-[#00812E]">
                    Termasuk Layanan Rumah Singgah Mataram
                </label>
            </div>
            <div class="mb-1.5 font-semibold text-slate-700">Pilih Syarat Dokumen Wajib:</div>
            <div class="flex flex-wrap gap-3">
                @foreach ($dokumens as $d)
                    <label class="inline-flex items-center gap-1.5 text-slate-700">
                        <input type="checkbox" name="dokumen_ids[]" value="{{ $d->id }}" class="rounded border-slate-300 text-[#00812E]">
                        {{ $d->nama_dokumen }}
                    </label>
                @endforeach
            </div>
        </div>
        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800">+ Tambah Jenis Permohonan</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 text-slate-500">
                <tr>
                    <th class="py-2.5 pr-3">Kode</th>
                    <th class="py-2.5 pr-3">Program</th>
                    <th class="py-2.5 pr-3">Nama Jenis Permohonan</th>
                    <th class="py-2.5 pr-3">Syarat Dokumen</th>
                    <th class="py-2.5 pr-3">Status</th>
                    <th class="py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($jenisPermohonans as $jp)
                    <tr>
                        <td class="py-2.5 pr-3 font-mono font-semibold">{{ $jp->kode_jenis }}</td>
                        <td class="py-2.5 pr-3">{{ $jp->programBantuan->nama_program }}</td>
                        <td class="py-2.5 pr-3 font-semibold text-slate-900">
                            {{ $jp->nama_jenis }}
                            @if ($jp->butuh_rumah_singgah)
                                <span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] text-[#005331]">Rumah Singgah</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($jp->referensiDokumens as $dok)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">{{ $dok->kode_dokumen }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $jp->is_active ? 'bg-emerald-100 text-[#005331]' : 'bg-slate-200 text-slate-600' }}">
                                {{ $jp->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                            <form method="POST" action="{{ route('master.jenis.toggle', $jp) }}" class="inline" onsubmit="return confirm('Ubah status aktif jenis permohonan ini?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" title="{{ $jp->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-1.5 text-slate-700 hover:bg-slate-50">
                                    <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('master.jenis.destroy', $jp) }}" class="inline" onsubmit="return confirm('Hapus jenis permohonan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
