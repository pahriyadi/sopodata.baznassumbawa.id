@php
    $isEdit = isset($daftar);
    $initialHeaders = $isEdit ? $daftar->kolom_headers : ['NAMA', 'NIK/NISN', 'ASAL SEKOLAH'];
    $initialRows = $isEdit ? $daftar->data_baris : [['cells' => ['', '', ''], 'nominal' => 300000]];
    $initialTampilkanNominal = old('tampilkan_nominal', $isEdit ? ($daftar->tampilkan_nominal ? '1' : '0') : '1');
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6" x-data="{
    headers: {{ \Illuminate\Support\Js::from($initialHeaders) }},
    rows: {{ \Illuminate\Support\Js::from($initialRows) }},
    tampilkanNominal: {{ \Illuminate\Support\Js::from((string) $initialTampilkanNominal) }},
    judulUtama: {{ \Illuminate\Support\Js::from(old('judul_utama', $isEdit ? $daftar->judul_utama : 'DAFTAR NAMA GURU TIDAK TETAP (GTT) BANTUAN PENDIDIKAN TINGKAT SD')) }},
    subJudul: {{ \Illuminate\Support\Js::from(old('sub_judul', $isEdit ? ($daftar->sub_judul ?? '') : 'PROGRAM BAZNAS SUMBAWA CERDAS DI KECAMATAN UTAN TAHUN '.date('Y'))) }},
    genJumlah: 10,
    genNominal: 300000,
    pasteText: '',
    showPaste: false,

    applyPreset(type) {
        if (type === 'gtt') {
            this.tampilkanNominal = '1';
            this.judulUtama = 'DAFTAR NAMA GURU TIDAK TETAP (GTT) BANTUAN PENDIDIKAN TINGKAT SD';
            this.subJudul = 'PROGRAM BAZNAS SUMBAWA CERDAS DI KECAMATAN .......... TAHUN {{ date('Y') }}';
            this.setHeaders(['NAMA', 'NIK/NISN', 'ASAL SEKOLAH']);
        } else if (type === 'siswa') {
            this.tampilkanNominal = '1';
            this.judulUtama = 'DAFTAR NAMA PENERIMA BANTUAN PENDIDIKAN SISWA/SISWI';
            this.subJudul = 'PROGRAM BAZNAS SUMBAWA CERDAS DI KECAMATAN .......... TAHUN {{ date('Y') }}';
            this.setHeaders(['NAMA SISWA', 'NISN', 'KELAS', 'ASAL SEKOLAH']);
        } else if (type === 'mustahik') {
            this.tampilkanNominal = '1';
            this.judulUtama = 'DAFTAR NAMA PENERIMA BANTUAN KEPADA 100 MUSTAHIK';
            this.subJudul = 'BAZNAS KABUPATEN SUMBAWA DI DESA .......... KECAMATAN .......... TAHUN {{ date('Y') }}';
            this.setHeaders(['NAMA', 'NIK', 'STATUS', 'ALAMAT']);
        } else if (type === 'absensi') {
            this.tampilkanNominal = '0';
            this.judulUtama = 'DAFTAR HADIR / ABSENSI KEGIATAN BAZNAS KABUPATEN SUMBAWA';
            this.subJudul = 'DI KECAMATAN .......... TAHUN {{ date('Y') }}';
            this.setHeaders(['NAMA', 'JABATAN / ASAL', 'KETERANGAN']);
        }
    },
    setHeaders(newHeaders) {
        this.headers = newHeaders;
        this.rows = this.rows.map(r => {
            const cells = [];
            for (let i = 0; i < newHeaders.length; i++) {
                cells.push((r.cells && r.cells[i]) ? r.cells[i] : '');
            }
            return { cells, nominal: r.nominal || 0 };
        });
    },
    addColumn() {
        this.headers.push('KOLOM ' + (this.headers.length + 1));
        this.rows.forEach(r => r.cells.push(''));
    },
    removeColumn(colIdx) {
        if (this.headers.length <= 1) return;
        this.headers.splice(colIdx, 1);
        this.rows.forEach(r => r.cells.splice(colIdx, 1));
    },
    addRow(nominal = null) {
        const nom = nominal !== null ? nominal : (parseFloat(this.genNominal) || 0);
        this.rows.push({ cells: this.headers.map(() => ''), nominal: nom });
    },
    removeRow(rowIdx) {
        if (this.rows.length > 1) this.rows.splice(rowIdx, 1);
    },
    generateRows() {
        const count = Math.min(300, Math.max(1, parseInt(this.genJumlah) || 1));
        const nom = parseFloat(this.genNominal) || 0;
        const fresh = [];
        for (let i = 0; i < count; i++) {
            fresh.push({ cells: this.headers.map(() => ''), nominal: nom });
        }
        this.rows = fresh;
    },
    importFromPaste() {
        const lines = this.pasteText.split(/\r?\n/).map(l => l.trimEnd()).filter(l => l.length > 0);
        if (!lines.length) return;
        const imported = [];
        const defaultNom = parseFloat(this.genNominal) || 0;
        for (const line of lines) {
            const parts = line.split('\t');
            const cells = [];
            for (let i = 0; i < this.headers.length; i++) {
                cells.push((parts[i] || '').trim());
            }
            let nom = defaultNom;
            if (parts.length > this.headers.length) {
                const rawNom = String(parts[this.headers.length] || '').replace(/[^0-9]/g, '');
                if (rawNom) nom = parseFloat(rawNom) || defaultNom;
            }
            imported.push({ cells, nominal: nom });
        }
        if (imported.length) {
            this.rows = imported;
            this.pasteText = '';
            this.showPaste = false;
        }
    },
    get totalNominal() {
        return this.rows.reduce((s, r) => s + (parseFloat(r.nominal) || 0), 0);
    },
    get payloadJson() {
        return JSON.stringify({ headers: this.headers, rows: this.rows });
    }
}">
    @if ($isEdit)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs">
            <div>
                <span class="font-bold text-[#005331]">{{ $daftar->kode_daftar }}</span> •
                <span>{{ $daftar->jumlah_penerima }} penerima</span> •
                <strong>Rp {{ number_format((float) $daftar->total_nominal, 0, ',', '.') }}</strong>
            </div>
            <a href="{{ route('penyaluran-kolektif.preview', $daftar) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-[#00812E] px-3 py-1.5 font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                Preview &amp; Cetak PDF
            </a>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('penyaluran-kolektif.update', $daftar) : route('penyaluran-kolektif.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="table_payload_json" :value="payloadJson">

        <!-- Preset Cepat -->
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
            <span class="font-bold text-slate-700">Template Header Cepat:</span>
            <button type="button" @click="applyPreset('gtt')" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">GTT (Nama, NIK/NISN, Asal Sekolah)</button>
            <button type="button" @click="applyPreset('siswa')" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">Siswa/Siswi (Nama, NISN, Kelas, Sekolah)</button>
            <button type="button" @click="applyPreset('mustahik')" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">100 Mustahik (Nama, NIK, Status, Alamat)</button>
            <button type="button" @click="applyPreset('absensi')" class="rounded-lg border border-blue-300 bg-blue-50 px-3 py-1.5 font-semibold text-blue-800 hover:bg-blue-100">Absensi / Daftar Hadir (Tanpa Jumlah Terima)</button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Judul Dokumen (Baris 1) *</label>
                <input type="text" name="judul_utama" x-model="judulUtama" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Sub-Judul / Lokasi / Tahun (Baris 2)</label>
                <input type="text" name="sub_judul" x-model="subJudul" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Mode Daftar *</label>
                <select name="tampilkan_nominal" x-model="tampilkanNominal" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="1">Dengan Jumlah Terima (Rp)</option>
                    <option value="0">Absensi / Daftar Hadir (Tanpa Nominal)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tempat &amp; Tanggal Tanda Tangan Ketua *</label>
                <input type="text" name="keterangan_tempat_tanggal" value="{{ old('keterangan_tempat_tanggal', $isEdit ? $daftar->keterangan_tempat_tanggal : $defaultTanggal) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-show="tampilkanNominal === '1'">
                <label class="block font-semibold text-slate-700">Label Baris Total *</label>
                <input type="text" name="label_total" value="{{ old('label_total', $isEdit ? $daftar->label_total : 'TOTAL KESELURUHAN') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tinggi Baris PDF (px) *</label>
                <input type="number" name="tinggi_baris" min="14" max="60" value="{{ old('tinggi_baris', $isEdit ? ($daftar->tinggi_baris ?? 22) : 22) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" title="Atur tinggi kolom/baris tabel PDF (14 - 60 px)">
            </div>
        </div>

        <!-- Pengaturan Header Kolom Fleksibel -->
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-bold text-slate-800">Header Kolom Tabel Fleksibel</span>
                    <span class="text-slate-500">(Kolom <strong>NO</strong><span x-show="tampilkanNominal === '1'">, <strong>JUMLAH TERIMA (Rp)</strong>,</span> dan <strong>TANDA TANGAN</strong> otomatis ditambahkan)</span>
                </div>
                <button type="button" @click="addColumn()" class="rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">+ Tambah Kolom</button>
            </div>
            <div class="flex flex-wrap gap-2">
                <template x-for="(h, colIdx) in headers" :key="colIdx">
                    <div class="flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2 py-1">
                        <input type="text" x-model="headers[colIdx]" class="w-36 border-0 p-0 text-xs font-semibold uppercase focus:ring-0">
                        <button type="button" @click="removeColumn(colIdx)" x-show="headers.length > 1" class="text-rose-600 hover:text-rose-800 font-bold px-1">&times;</button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Generator Baris Kosong & Paste Excel -->
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-[#005331]">Buat Cepat:</span>
                <input type="number" x-model="genJumlah" min="1" max="300" class="w-20 rounded-md border border-slate-300 bg-white px-2 py-1 text-xs" title="Jumlah baris">
                <span>baris</span>
                <template x-if="tampilkanNominal === '1'">
                    <span class="inline-flex items-center gap-1">
                        <span>@ Rp</span>
                        <input type="number" x-model="genNominal" min="0" step="1000" class="w-28 rounded-md border border-slate-300 bg-white px-2 py-1 text-xs" title="Nominal default per baris">
                    </span>
                </template>
                <button type="button" @click="generateRows()" class="rounded-lg bg-[#00812E] px-3 py-1.5 font-semibold text-white hover:bg-[#005331]">Generate Baris</button>
            </div>
            <button type="button" @click="showPaste = !showPaste" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                Paste dari Excel / Spreadsheet
            </button>
        </div>

        <div x-show="showPaste" style="display:none;" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs space-y-2">
            <div class="font-semibold text-amber-900">Tempel (Paste) baris dari Excel di sini (kolom dipisahkan Tab sesuai urutan header di atas, kolom terakhir opsional untuk Nominal):</div>
            <textarea x-model="pasteText" rows="4" placeholder="Contoh:&#10;Ahmad&#9;520401...&#9;SDN 1 Utan&#9;300000" class="w-full rounded-lg border border-amber-300 bg-white p-2 font-mono text-xs"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" @click="showPaste = false" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700">Tutup</button>
                <button type="button" @click="importFromPaste()" class="rounded-lg bg-amber-700 px-3 py-1.5 font-semibold text-white hover:bg-amber-800">Terapkan ke Tabel</button>
            </div>
        </div>

        <!-- Tabel Data Penerima -->
        <div class="overflow-x-auto rounded-xl border border-slate-300">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-300 bg-slate-100 text-slate-700">
                    <tr>
                        <th class="w-10 px-2 py-2 text-center">NO</th>
                        <template x-for="(h, colIdx) in headers" :key="colIdx">
                            <th class="px-2 py-2 uppercase" x-text="h"></th>
                        </template>
                        <th class="w-36 px-2 py-2 text-right" x-show="tampilkanNominal === '1'">JUMLAH TERIMA (Rp)</th>
                        <th class="w-16 px-2 py-2 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="(row, rIdx) in rows" :key="rIdx">
                        <tr class="hover:bg-slate-50">
                            <td class="px-2 py-1.5 text-center font-semibold text-slate-500" x-text="rIdx + 1"></td>
                            <template x-for="(h, colIdx) in headers" :key="colIdx">
                                <td class="px-1.5 py-1">
                                    <input type="text" x-model="row.cells[colIdx]" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                </td>
                            </template>
                            <td class="px-1.5 py-1" x-show="tampilkanNominal === '1'">
                                <input type="number" x-model="row.nominal" min="0" step="1000" class="w-full rounded border border-slate-300 px-2 py-1 text-right text-xs font-semibold">
                            </td>
                            <td class="px-2 py-1 text-center">
                                <button type="button" @click="removeRow(rIdx)" x-show="rows.length > 1" class="text-rose-600 hover:underline font-semibold">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot class="border-t-2 border-slate-300 bg-emerald-50 font-bold text-[#005331]" x-show="tampilkanNominal === '1'">
                    <tr>
                        <td :colspan="headers.length + 1" class="px-3 py-2 text-right">TOTAL (<span x-text="rows.length"></span> Baris)</td>
                        <td class="px-2 py-2 text-right" x-text="'Rp ' + totalNominal.toLocaleString('id-ID')"></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" @click="addRow()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">+ Tambah 1 Baris</button>
            <div class="flex items-center gap-3">
                <a href="{{ route('penyaluran-kolektif.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Daftar Penyaluran' }}
                </button>
            </div>
        </div>
    </form>
</div>
