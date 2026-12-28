@extends('layouts.app')

@section('title', 'Referensi Program & Syarat — SopoData')
@section('header', 'Master Program, Jenis Permohonan & Dokumen Syarat')

@section('content')
<div x-data="{
    showGuide: false,
    editDokOpen: false,
    editDokAction: '',
    editDok: { kode_dokumen: '', nama_dokumen: '', keterangan: '' },
    editJenisOpen: false,
    editJenisAction: '',
    editJenis: {
        program_bantuan_id: '',
        kode_jenis: '',
        nama_jenis: '',
        judul_disposisi: '',
        butuh_rekomendasi_eksternal: false,
        butuh_rumah_singgah: false,
        dokumen_ids: []
    },
    openEditDok(dok, actionUrl) {
        this.editDok = {
            kode_dokumen: dok.kode_dokumen || '',
            nama_dokumen: dok.nama_dokumen || '',
            keterangan: dok.keterangan || ''
        };
        this.editDokAction = actionUrl;
        this.editDokOpen = true;
    },
    openEditJenis(jp, actionUrl) {
        this.editJenis = {
            program_bantuan_id: String(jp.program_bantuan_id || ''),
            kode_jenis: jp.kode_jenis || '',
            nama_jenis: jp.nama_jenis || '',
            judul_disposisi: jp.judul_disposisi || '',
            butuh_rekomendasi_eksternal: Boolean(jp.butuh_rekomendasi_eksternal),
            butuh_rumah_singgah: Boolean(jp.butuh_rumah_singgah),
            dokumen_ids: (jp.dokumen_ids || []).map(String)
        };
        this.editJenisAction = actionUrl;
        this.editJenisOpen = true;
    }
}" class="space-y-6">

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
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Referensi Dokumen Syarat (Dinamis)</h2>
                <span class="text-[11px] text-slate-500">{{ $dokumens->count() }} dokumen</span>
            </div>
            <form method="POST" action="{{ route('master.dokumen.store') }}" onsubmit="return confirm('Yakin ingin menambahkan Referensi Dokumen baru ini?')" class="mb-4 grid gap-2 sm:grid-cols-3 text-xs">
                @csrf
                <input type="text" name="kode_dokumen" placeholder="Kode (cth: KTP)" required class="rounded-lg border border-slate-300 px-3 py-2">
                <input type="text" name="nama_dokumen" placeholder="Nama Dokumen Syarat" required class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
                <input type="text" name="keterangan" placeholder="Keterangan singkat / panduan berkas (opsional)" class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 font-semibold text-white hover:bg-emerald-800">+ Tambah Dokumen</button>
            </form>
            <div class="space-y-2 text-xs max-h-64 overflow-y-auto pr-1">
                @foreach ($dokumens as $d)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                        <div class="min-w-0">
                            <div class="font-medium text-slate-800 truncate">{{ $d->nama_dokumen }}</div>
                            @if ($d->keterangan)
                                <div class="text-[10px] text-slate-500 truncate">{{ $d->keterangan }}</div>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <code class="rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 border border-slate-200">{{ $d->kode_dokumen }}</code>
                            @php($dokPayload = ['kode_dokumen' => $d->kode_dokumen, 'nama_dokumen' => $d->nama_dokumen, 'keterangan' => $d->keterangan])
                            <button type="button"
                                data-payload="{{ json_encode($dokPayload) }}"
                                data-url="{{ route('master.dokumen.update', $d) }}"
                                @click="openEditDok(JSON.parse($el.dataset.payload), $el.dataset.url)"
                                title="Edit Dokumen"
                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-1 text-slate-700 hover:bg-slate-100">
                                <i data-lucide="pencil" class="h-3 w-3"></i>
                            </button>
                            <form method="POST" action="{{ route('master.dokumen.destroy', $d) }}" class="inline" onsubmit="return confirm('Hapus referensi dokumen {{ $d->nama_dokumen }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Hapus Dokumen" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1 text-rose-700 hover:bg-rose-100">
                                    <i data-lucide="trash-2" class="h-3 w-3"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Jenis Permohonan & Pemetaan Syarat Dokumen -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Jenis Permohonan &amp; Pemetaan Syarat Dokumen</h2>
                <p class="text-xs text-slate-500">Atur syarat dokumen wajib yang muncul otomatis saat pendaftaran &amp; verifikasi permohonan.</p>
            </div>
            <button type="button" @click="showGuide = !showGuide" class="inline-flex items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800 hover:bg-sky-100 transition">
                <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                <span x-text="showGuide ? 'Tutup Panduan' : 'Panduan Pemetaan Dokumen'"></span>
            </button>
        </div>

        <!-- Panduan Penggunaan -->
        <div x-show="showGuide" style="display:none;" class="rounded-xl border border-sky-200 bg-sky-50/70 p-4 text-xs text-slate-700 space-y-2">
            <div class="font-bold text-sky-900 flex items-center gap-1.5">
                <i data-lucide="info" class="h-4 w-4 text-sky-700"></i>
                Panduan Pengelolaan Jenis Permohonan &amp; Syarat Dokumen
            </div>
            <ol class="list-decimal list-inside space-y-1 text-[11.5px] leading-relaxed">
                <li><strong>Referensi Dokumen:</strong> Jika ada syarat berkas baru (misal <em>SKTM Desa</em> atau <em>Rincian Biaya RS</em>), tambahkan atau ubah dulu di panel <strong>Referensi Dokumen Syarat (Dinamis)</strong> di atas kanan.</li>
                <li><strong>Edit Syarat Dokumen Jenis Permohonan:</strong> Klik tombol <strong>Edit (ikon pensil)</strong> pada baris Jenis Permohonan di tabel bawah, lalu centang/hapus centang dokumen wajib yang berlaku untuk jenis bantuan tersebut dan klik <strong>Simpan Perubahan</strong>.</li>
                <li><strong>Opsi Fitur Khusus:</strong>
                    <ul class="list-disc list-inside ml-4 mt-0.5 text-slate-600">
                        <li><em>Rekomendasi Eksternal:</em> Aktifkan jika permohonan jenis ini membutuhkan penerbitan Surat Rekomendasi ke pihak luar (misal BAZNAS NTB / RS).</li>
                        <li><em>Rumah Singgah Mataram:</em> Aktifkan jika pemohon dapat menggunakan fasilitas Rumah Singgah (lampiran formulir penghuni akan tersedia otomatis).</li>
                    </ul>
                </li>
                <li><strong>Dampak Langsung:</strong> Perubahan pemetaan langsung berlaku pada form <em>Registrasi Permohonan</em> dan <em>Checklist Verifikasi Berkas</em> tanpa perlu mengubah kode sistem.</li>
            </ol>
        </div>

        <form method="POST" action="{{ route('master.jenis.store') }}" onsubmit="return confirm('Yakin ingin menambahkan Jenis Permohonan baru ini?')" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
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
                                @if ($jp->butuh_rekomendasi_eksternal)
                                    <span class="ml-1 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] text-sky-800">Rekomendasi</span>
                                @endif
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($jp->referensiDokumens as $dok)
                                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700" title="{{ $dok->nama_dokumen }}">{{ $dok->kode_dokumen }}</span>
                                    @empty
                                        <span class="text-[11px] italic text-slate-400">Belum ada syarat</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $jp->is_active ? 'bg-emerald-100 text-[#005331]' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $jp->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                                @php($jpPayload = [
                                    'program_bantuan_id' => $jp->program_bantuan_id,
                                    'kode_jenis' => $jp->kode_jenis,
                                    'nama_jenis' => $jp->nama_jenis,
                                    'judul_disposisi' => $jp->judul_disposisi,
                                    'butuh_rekomendasi_eksternal' => (bool) $jp->butuh_rekomendasi_eksternal,
                                    'butuh_rumah_singgah' => (bool) $jp->butuh_rumah_singgah,
                                    'dokumen_ids' => $jp->referensiDokumens->pluck('id')->values()->all(),
                                ])
                                <button type="button"
                                    data-payload="{{ json_encode($jpPayload) }}"
                                    data-url="{{ route('master.jenis.update', $jp) }}"
                                    @click="openEditJenis(JSON.parse($el.dataset.payload), $el.dataset.url)"
                                    title="Edit Jenis & Syarat Dokumen"
                                    class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1.5 text-[11px] font-semibold text-[#005331] hover:bg-emerald-100">
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit
                                </button>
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

    <!-- Modal Edit Referensi Dokumen -->
    <template x-teleport="body">
        <div x-show="editDokOpen" style="display:none;" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
            <div @click.away="editDokOpen = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900">Edit Referensi Dokumen Syarat</h3>
                <button type="button" @click="editDokOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" :action="editDokAction" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700">Kode Dokumen *</label>
                    <input type="text" name="kode_dokumen" x-model="editDok.kode_dokumen" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nama Dokumen Syarat *</label>
                    <input type="text" name="nama_dokumen" x-model="editDok.nama_dokumen" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Keterangan / Panduan Berkas</label>
                    <input type="text" name="keterangan" x-model="editDok.keterangan" placeholder="Misal: Fotokopi KTP yang masih berlaku" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editDokOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
        </div>
    </template>

    <!-- Modal Edit Jenis Permohonan & Pemetaan Syarat Dokumen -->
    <template x-teleport="body">
        <div x-show="editJenisOpen" style="display:none;" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
            <div @click.away="editJenisOpen = false" class="w-full max-w-2xl max-h-[88vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Edit Jenis Permohonan &amp; Pemetaan Syarat Dokumen</h3>
                    <p class="text-[11px] text-slate-500">Perbarui nama jenis permohonan, opsi khusus, dan daftar dokumen wajib.</p>
                </div>
                <button type="button" @click="editJenisOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" :action="editJenisAction" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block font-semibold text-slate-700">Program Bantuan *</label>
                        <select name="program_bantuan_id" x-model="editJenis.program_bantuan_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                            @foreach ($programs as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_program }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Kode Jenis *</label>
                        <input type="text" name="kode_jenis" x-model="editJenis.kode_jenis" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Nama Jenis Permohonan *</label>
                        <input type="text" name="nama_jenis" x-model="editJenis.nama_jenis" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Judul Lembar Disposisi (Opsional)</label>
                    <input type="text" name="judul_disposisi" x-model="editJenis.judul_disposisi" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                    <div class="font-semibold text-slate-700">Opsi Fitur Khusus:</div>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center gap-1.5 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="butuh_rekomendasi_eksternal" value="1" x-model="editJenis.butuh_rekomendasi_eksternal" class="rounded border-slate-300 text-[#00812E]">
                            Rekomendasi Eksternal
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-slate-700 cursor-pointer">
                            <input type="checkbox" name="butuh_rumah_singgah" value="1" x-model="editJenis.butuh_rumah_singgah" class="rounded border-slate-300 text-[#00812E]">
                            Layanan Rumah Singgah Mataram
                        </label>
                    </div>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 space-y-2">
                    <div class="font-bold text-[#005331]">Pemetaan Syarat Dokumen Wajib:</div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($dokumens as $d)
                            <label class="inline-flex items-center gap-2 rounded-lg bg-white px-2.5 py-2 border border-slate-200 text-slate-700 cursor-pointer hover:border-emerald-300">
                                <input type="checkbox" name="dokumen_ids[]" value="{{ $d->id }}" x-model="editJenis.dokumen_ids" class="rounded border-slate-300 text-[#00812E]">
                                <span>{{ $d->nama_dokumen }} <code class="text-[10px] text-slate-400">({{ $d->kode_dokumen }})</code></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editJenisOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
        </div>
    </template>
</div>
@endsection
