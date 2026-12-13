@php
    $isEdit = isset($ba);
    $namaKetua = $pengaturan?->nama_ketua ?: 'Syukri Rahmat, S.Ag., M.M.Inov';
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6" x-data="{
    photoSlots: [0],
    addSlot() { this.photoSlots.push(this.photoSlots.length); }
}">
    <form method="POST" action="{{ $isEdit ? route('berita-acara-kegiatan.update', $ba) : route('berita-acara-kegiatan.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Nomor Berita Acara *</label>
                <input type="text" name="nomor_berita_acara" value="{{ old('nomor_berita_acara', $isEdit ? $ba->nomor_berita_acara : $defaultNomor) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nomor_berita_acara') <p class="mt-1 text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Jenis Kegiatan *</label>
                <select name="jenis_kegiatan" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach (['Rapat', 'Penyaluran', 'Sosialisasi', 'Koordinasi', 'Survey', 'Lainnya'] as $j)
                        <option value="{{ $j }}" @selected(old('jenis_kegiatan', $isEdit ? $ba->jenis_kegiatan : 'Rapat') === $j)>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Kegiatan *</label>
                <input type="date" name="tanggal_kegiatan" value="{{ old('tanggal_kegiatan', $isEdit ? $ba->tanggal_kegiatan->format('Y-m-d') : date('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Nama / Judul Kegiatan *</label>
                <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $isEdit ? $ba->nama_kegiatan : '') }}" placeholder="Contoh: Rapat Evaluasi Program Pendistribusian" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tempat Kegiatan *</label>
                <input type="text" name="tempat_kegiatan" value="{{ old('tempat_kegiatan', $isEdit ? $ba->tempat_kegiatan : 'Meeting Room BAZNAS Kabupaten Sumbawa') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Waktu Pelaksanaan</label>
                <input type="text" name="waktu_kegiatan" value="{{ old('waktu_kegiatan', $isEdit ? $ba->waktu_kegiatan : '09.00 WITA s.d. Selesai') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Peserta / Pihak yang Hadir</label>
                <input type="text" name="peserta_kegiatan" value="{{ old('peserta_kegiatan', $isEdit ? $ba->peserta_kegiatan : 'Pimpinan dan Pelaksana BAZNAS Kab. Sumbawa') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700">Uraian / Hasil / Kesimpulan Kegiatan *</label>
            <textarea name="uraian_kegiatan" rows="5" required placeholder="Tuliskan jalannya kegiatan, poin pembahasan, atau hasil penyaluran..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('uraian_kegiatan', $isEdit ? $ba->uraian_kegiatan : '') }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-xs rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="space-y-2">
                <div class="font-bold text-slate-800">Penandatangan 1 (Kiri)</div>
                <input type="text" name="penandatangan_1_jabatan" value="{{ old('penandatangan_1_jabatan', $isEdit ? $ba->penandatangan_1_jabatan : 'Pelaksana / Notulen') }}" required placeholder="Jabatan..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <input type="text" name="penandatangan_1_nama" value="{{ old('penandatangan_1_nama', $isEdit ? $ba->penandatangan_1_nama : auth()->user()->name) }}" required placeholder="Nama lengkap..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
            <div class="space-y-2">
                <div class="font-bold text-slate-800">Penandatangan 2 / Mengetahui (Kanan)</div>
                <input type="text" name="penandatangan_2_jabatan" value="{{ old('penandatangan_2_jabatan', $isEdit ? $ba->penandatangan_2_jabatan : 'Ketua BAZNAS Kab. Sumbawa') }}" required placeholder="Jabatan..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <input type="text" name="penandatangan_2_nama" value="{{ old('penandatangan_2_nama', $isEdit ? $ba->penandatangan_2_nama : $namaKetua) }}" required placeholder="Nama lengkap..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            </div>
        </div>

        @if ($isEdit && ! empty($ba->lampiran_fotos))
            <div class="rounded-xl border border-slate-200 p-4 text-xs">
                <div class="mb-2 font-bold text-slate-800">Foto Dokumentasi Tersimpan (Centang untuk menghapus)</div>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($ba->lampiran_fotos as $idx => $foto)
                        <div class="rounded-lg border border-slate-200 p-2">
                            <img src="{{ asset('storage/'.$foto['path']) }}" alt="Foto Kegiatan" class="h-32 w-full rounded object-cover">
                            <div class="mt-1.5 text-[11px] font-medium text-slate-700">{{ $foto['keterangan'] ?? 'Dokumentasi' }}</div>
                            <label class="mt-1 inline-flex items-center gap-1 text-[11px] text-rose-700">
                                <input type="checkbox" name="hapus_foto[]" value="{{ $idx }}" class="rounded border-slate-300 text-rose-600">
                                Hapus foto ini
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
            <div class="mb-2 flex items-center justify-between">
                <label class="font-bold text-slate-800">Upload Lampiran Foto Kegiatan (Opsional, Maks 5MB/foto)</label>
                <button type="button" @click="addSlot()" class="rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">+ Tambah Foto</button>
            </div>
            <div class="space-y-2">
                <template x-for="slot in photoSlots" :key="slot">
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="file" name="fotos[]" accept="image/*" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                        <input type="text" name="foto_keterangan[]" placeholder="Keterangan foto (contoh: Penyerahan bantuan / Suasana rapat)..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    </div>
                </template>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ $isEdit ? route('berita-acara-kegiatan.show', $ba) : route('berita-acara-kegiatan.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Berita Acara' }}
            </button>
        </div>
    </form>
</div>
