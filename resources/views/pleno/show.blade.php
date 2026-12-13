@extends('layouts.app')

@section('title', $rapatPleno->nomor_pleno.' — Rapat Pleno')
@section('header', 'Sidang Rapat Pleno: '.$rapatPleno->nomor_pleno)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5">
    <div>
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-emerald-800">{{ $rapatPleno->nomor_pleno }}</span>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rapatPleno->status_rapat === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $rapatPleno->status_rapat }}
            </span>
        </div>
        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $rapatPleno->judul_rapat }}</h2>
        <div class="text-xs text-slate-500">Tanggal: {{ $rapatPleno->tanggal_pleno->format('d/m/Y') }} • Pimpinan Rapat: {{ $rapatPleno->pimpinanRapat->name }}</div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('preview.berita-acara-pleno', $rapatPleno) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="file-text" class="h-4 w-4"></i>
            Preview Berita Acara Pleno
        </a>
        @if ($rapatPleno->status_rapat !== 'Selesai')
            <form method="POST" action="{{ route('pleno.finish', $rapatPleno) }}" onsubmit="return confirm('Yakin ingin menandai Rapat Pleno ini selesai?')">
                @csrf
                @method('PATCH')
                <button type="submit" title="Tandai Rapat Selesai" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                    <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                    Tandai Rapat Selesai
                </button>
            </form>
        @elseif (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']))
            <form method="POST" action="{{ route('pleno.reopen', $rapatPleno) }}" onsubmit="return confirm('Buka kembali sesi Rapat Pleno ini untuk penambahan/perubahan keputusan?')">
                @csrf
                @method('PATCH')
                <button type="submit" title="Buka Kembali Sesi Pleno" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">
                    <i data-lucide="unlock" class="h-4 w-4"></i>
                    Buka Kembali Sesi Pleno
                </button>
            </form>
        @endif
    </div>
</div>

<!-- Antrean Berkas untuk Diputuskan -->
@if ($rapatPleno->status_rapat === 'Selesai')
    <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-amber-900">
        <div class="flex items-center gap-2.5">
            <i data-lucide="lock" class="h-4 w-4 shrink-0 text-amber-700"></i>
            <span>Sesi Rapat Pleno berstatus <strong>Selesai</strong>. Untuk menambah atau mengubah keputusan, klik tombol <strong>Buka Kembali Sesi Pleno</strong> (khusus Admin / Pimpinan).</span>
        </div>
    </div>
@else
<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-3 text-sm font-bold text-slate-900">Antrean Permohonan Calon Mustahik ({{ $kandidatPermohonans->count() }})</h3>
    <div class="space-y-3">
        @forelse ($kandidatPermohonans as $p)
            <form method="POST" action="{{ route('pleno.decide', $rapatPleno) }}" onsubmit="return confirm('Yakin dengan keputusan Rapat Pleno ini? Status berkas akan langsung diperbarui.')" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                @csrf
                <input type="hidden" name="permohonan_id" value="{{ $p->id }}">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                    <div>
                        <div class="font-bold text-slate-900">{{ $p->mustahik->nama_lengkap }} <span class="font-mono text-slate-500">({{ $p->mustahik->isLembaga() ? ($p->mustahik->kategori_lembaga ?: 'Lembaga') : $p->mustahik->nik }})</span></div>
                        <div class="text-slate-600">{{ $p->nomor_registrasi }} • {{ $p->programBantuan->nama_program }} — {{ $p->jenisPermohonan->nama_jenis }}</div>
                        <div class="text-slate-500">Perihal: {{ $p->perihal }}</div>
                    </div>
                    <a href="{{ route('permohonan.show', $p) }}" target="_blank" class="font-semibold text-emerald-700 hover:underline">Lihat Berkas ↗</a>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block font-semibold text-slate-700">Keputusan Pleno *</label>
                        <select name="keputusan" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <option value="Disetujui">Disetujui</option>
                            <option value="Pending">Pending</option>
                            <option value="Ditolak">Ditolak</option>
                            <option value="Survey">Survey</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Kategori Asnaf *</label>
                        <select name="asnaf_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <option value="">-- Pilih Asnaf --</option>
                            @foreach ($asnafs as $a)
                                <option value="{{ $a->id }}" @selected($p->mustahik->asnaf_id === $a->id)>{{ $a->nama_asnaf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Program Bantuan *</label>
                        <select name="program_bantuan_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            @foreach ($programs as $prog)
                                <option value="{{ $prog->id }}" @selected($p->program_bantuan_id === $prog->id)>{{ $prog->nama_program }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jumlah Bantuan (Rp)</label>
                        <input type="number" name="nominal_disetujui" step="1000" min="0" value="0" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Bentuk Bantuan *</label>
                        <input type="text" name="bentuk_bantuan" value="Uang Tunai" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-lg bg-[#00812E] px-3 py-2 font-semibold text-white hover:bg-[#005331]">
                            Simpan Keputusan
                        </button>
                    </div>
                </div>
                <div class="mt-2">
                    <input type="text" name="catatan_pleno" placeholder="Catatan hasil pleno (opsional)..." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                </div>
            </form>
        @empty
            <p class="text-xs text-slate-500">Semua antrean berkas sudah diputuskan atau belum ada berkas baru.</p>
        @endforelse
    </div>
</div>
@endif

<!-- Hasil Keputusan Pleno -->
<div x-data="{ editItem: null }" class="rounded-2xl border border-slate-200 bg-white p-5">
    <h3 class="mb-3 text-sm font-bold text-slate-900">Hasil Keputusan dalam Pleno Ini ({{ $rapatPleno->keputusans->count() }})</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 text-slate-500">
                <tr>
                    <th class="py-2 pr-3">Calon Mustahik & No. Reg</th>
                    <th class="py-2 pr-3">Program</th>
                    <th class="py-2 pr-3">Keputusan</th>
                    <th class="py-2 pr-3">Nominal Disetujui</th>
                    <th class="py-2 pr-3">Catatan</th>
                    @if ($rapatPleno->status_rapat !== 'Selesai')
                        <th class="py-2 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rapatPleno->keputusans as $k)
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="font-semibold text-slate-900">{{ $k->permohonan->mustahik->nama_lengkap }}</div>
                            <div class="text-[11px] text-slate-500">{{ $k->permohonan->nomor_registrasi }}</div>
                        </td>
                        <td class="py-2.5 pr-3">
                            <div>{{ $k->permohonan->programBantuan->nama_program }}</div>
                            <div class="text-[11px] text-slate-500">Asnaf: {{ $k->permohonan->mustahik->asnaf->nama_asnaf ?? '-' }}</div>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                {{ $k->keputusan === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : ($k->keputusan === 'Pending' ? 'bg-amber-100 text-amber-800' : ($k->keputusan === 'Survey' ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800')) }}">
                                {{ $k->keputusan }}
                            </span>
                        </td>
                        <td class="py-2.5 pr-3 font-bold text-slate-900">
                            {{ (! in_array($k->keputusan, ['Ditolak', 'Survey'], true) && $k->nominal_disetujui > 0) ? 'Rp '.number_format($k->nominal_disetujui, 0, ',', '.') : '-' }}
                        </td>
                        <td class="py-2.5 pr-3 text-slate-600">{{ $k->catatan_pleno ?: '-' }}</td>
                        @if ($rapatPleno->status_rapat !== 'Selesai')
                            <td class="py-2.5 text-right whitespace-nowrap">
                                @if (! $k->permohonan->closingItem)
                                    @php
                                        $editPayload = [
                                            'permohonan_id' => $k->permohonan_id,
                                            'nama' => $k->permohonan->mustahik->nama_lengkap,
                                            'no_reg' => $k->permohonan->nomor_registrasi,
                                            'keputusan' => $k->keputusan,
                                            'asnaf_id' => $k->permohonan->mustahik->asnaf_id ?? '',
                                            'program_bantuan_id' => $k->permohonan->program_bantuan_id,
                                            'nominal_disetujui' => (int) $k->nominal_disetujui,
                                            'bentuk_bantuan' => $k->bentuk_bantuan ?: 'Uang Tunai',
                                            'catatan_pleno' => $k->catatan_pleno ?? '',
                                        ];
                                    @endphp
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" @click="editItem = @js($editPayload)" title="Edit Keputusan" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                            <i data-lucide="pencil" class="h-3 w-3"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('pleno.keputusan.destroy', [$rapatPleno, $k]) }}" class="inline" onsubmit="return confirm('Hapus keputusan pleno untuk berkas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Keputusan" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[11px] font-semibold text-emerald-700">Sudah Closing</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $rapatPleno->status_rapat !== 'Selesai' ? 6 : 5 }}" class="py-6 text-center text-slate-500">Belum ada keputusan tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal Edit Keputusan Pleno -->
    <template x-teleport="body">
        <div x-show="editItem" x-cloak @keydown.escape.window="editItem = null" class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-900/60 backdrop-blur-[1px] p-4" style="display:none;">
            <div @click.outside="editItem = null" class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900">Edit Keputusan Pleno</h4>
                        <p class="mt-0.5 text-[11px] text-slate-500" x-text="editItem ? (editItem.nama + ' (' + editItem.no_reg + ')') : ''"></p>
                    </div>
                    <button type="button" @click="editItem = null" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('pleno.decide', $rapatPleno) }}" class="p-6 space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="permohonan_id" :value="editItem?.permohonan_id">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700">Keputusan *</label>
                            <select name="keputusan" x-model="editItem.keputusan" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                                <option value="Disetujui">Disetujui</option>
                                <option value="Pending">Pending / Ditunda</option>
                                <option value="Survey">Perlu Survey Ulang</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Asnaf</label>
                            <select name="asnaf_id" x-model="editItem.asnaf_id" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                                <option value="">-- Pilih Asnaf --</option>
                                @foreach ($asnafs as $a)
                                    <option value="{{ $a->id }}">{{ $a->nama_asnaf }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Program Bantuan *</label>
                            <select name="program_bantuan_id" x-model="editItem.program_bantuan_id" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                                @foreach ($programs as $prog)
                                    <option value="{{ $prog->id }}">{{ $prog->nama_program }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Nominal (Rp)</label>
                            <input type="number" name="nominal_disetujui" x-model="editItem.nominal_disetujui" min="0" step="1000" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Bentuk Bantuan *</label>
                            <input type="text" name="bentuk_bantuan" x-model="editItem.bentuk_bantuan" required class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Catatan Pleno</label>
                            <input type="text" name="catatan_pleno" x-model="editItem.catatan_pleno" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-[#00812E] focus:outline-none focus:ring-1 focus:ring-[#00812E]">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                        <button type="button" @click="editItem = null" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
