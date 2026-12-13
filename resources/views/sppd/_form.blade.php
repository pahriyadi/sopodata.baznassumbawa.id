@php
    $isEdit = isset($sppd);
    $initialPengikut = old('pengikut_nama')
        ? collect(old('pengikut_nama'))->map(fn ($n, $i) => [
            'nama' => $n,
            'jabatan' => old('pengikut_jabatan')[$i] ?? '',
            'nominal' => (int) (old('pengikut_nominal')[$i] ?? 0),
        ])->values()->all()
        : ($isEdit && ! empty($sppd->pengikut)
            ? collect($sppd->pengikut)->map(fn ($p) => [
                'nama' => $p['nama'] ?? '',
                'jabatan' => $p['jabatan'] ?? '',
                'nominal' => (int) ($p['nominal'] ?? 0),
            ])->values()->all()
            : [['nama' => '', 'jabatan' => '', 'nominal' => 0]]);

    $defaultKetua = $isEdit ? $sppd->pejabat_nama : ($pengaturan?->nama_ketua ?: 'Syukri Rahmat, S.Ag., M.M.Inov');
    $defaultPejabatJab = $isEdit ? $sppd->pejabat_jabatan : 'Ketua BAZNAS Kab. Sumbawa';
    $defaultPegawaiNama = old('pegawai_nama', $isEdit ? $sppd->pegawai_nama : '');
    $defaultPegawaiJab = old('pegawai_jabatan', $isEdit ? $sppd->pegawai_jabatan : '');
    $defaultNominalPegawai = (int) old('nominal_pegawai', $isEdit ? ($sppd->nominal_pegawai ?? 0) : 0);
    $defaultMaksud = old('maksud_perjalanan', $isEdit ? $sppd->maksud_perjalanan : '');
    $defaultTujuan = old('tempat_tujuan', $isEdit ? $sppd->tempat_tujuan : '');
    $defaultSumber = old('sumber_dana', $isEdit ? ($sppd->sumber_dana ?? 'AMIL') : ($sumberDana ?? 'AMIL'));
    $defaultPembebanan = old('pembebanan_anggaran', $isEdit
        ? $sppd->pembebanan_anggaran
        : ($defaultSumber === 'APBD'
            ? 'Dana Operasional BAZNAS Kab. Sumbawa dari Dana Hibah APBD Tahun '.date('Y')
            : 'Dana AMIL BAZNAS Kab. Sumbawa Tahun '.date('Y')));

    $pegawaiList = $pegawais->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama, 'jabatan' => $p->jabatan])->values()->all();
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6">
    <form method="POST" action="{{ $isEdit ? route('sppd.update', $sppd) : route('sppd.store') }}" class="space-y-5" x-data="{
        pegawais: {{ \Illuminate\Support\Js::from($pegawaiList) }},
        pengikut: {{ \Illuminate\Support\Js::from($initialPengikut) }},
        pejabatNama: {{ \Illuminate\Support\Js::from(old('pejabat_nama', $defaultKetua)) }},
        pejabatJabatan: {{ \Illuminate\Support\Js::from(old('pejabat_jabatan', $defaultPejabatJab)) }},
        pegawaiNama: {{ \Illuminate\Support\Js::from($defaultPegawaiNama) }},
        pegawaiJabatan: {{ \Illuminate\Support\Js::from($defaultPegawaiJab) }},
        nominalPegawai: {{ $defaultNominalPegawai }},
        maksudPerjalanan: {{ \Illuminate\Support\Js::from($defaultMaksud) }},
        tempatTujuan: {{ \Illuminate\Support\Js::from($defaultTujuan) }},
        sumberDana: {{ \Illuminate\Support\Js::from($defaultSumber) }},
        pembebananAnggaran: {{ \Illuminate\Support\Js::from($defaultPembebanan) }},
        totalBiaya() {
            const pUtama = Number(this.nominalPegawai) || 0;
            const pPengikut = this.pengikut.reduce((sum, item) => sum + (Number(item.nominal) || 0), 0);
            return pUtama + pPengikut;
        },
        gantiSumber(val) {
            this.sumberDana = val;
            this.pembebananAnggaran = val === 'APBD'
                ? 'Dana Operasional BAZNAS Kab. Sumbawa dari Dana Hibah APBD Tahun {{ date('Y') }}'
                : 'Dana AMIL BAZNAS Kab. Sumbawa Tahun {{ date('Y') }}';
        },
        pilihPejabat(id) {
            const p = this.pegawais.find(x => String(x.id) === String(id));
            if (p) { this.pejabatNama = p.nama; this.pejabatJabatan = p.jabatan; }
        },
        pilihPegawai(id) {
            const p = this.pegawais.find(x => String(x.id) === String(id));
            if (p) { this.pegawaiNama = p.nama; this.pegawaiJabatan = p.jabatan; }
        },
        pilihPengikut(idx, id) {
            const p = this.pegawais.find(x => String(x.id) === String(id));
            if (p) { this.pengikut[idx].nama = p.nama; this.pengikut[idx].jabatan = p.jabatan; }
        },
        addPengikut() {
            const limit = this.sumberDana === 'APBD' ? 15 : 5;
            if (this.pengikut.length < limit) this.pengikut.push({ nama: '', jabatan: '', nominal: 0 });
        },
        removePengikut(idx) { if (this.pengikut.length > 1) this.pengikut.splice(idx, 1); else { this.pengikut[0].nama = ''; this.pengikut[0].jabatan = ''; this.pengikut[0].nominal = 0; } }
    }">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs">
            <span class="text-[#005331]">Gunakan dropdown referensi untuk mengisi nama pegawai, tempat tujuan, dan maksud perjalanan secara otomatis.</span>
            <a href="{{ route('master.sppd.index') }}" target="_blank" class="font-semibold text-[#00812E] hover:underline">Kelola Data Referensi &nearr;</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Nomor Surat Tugas *</label>
                <input type="text" name="nomor_surat_tugas" value="{{ old('nomor_surat_tugas', $isEdit ? $sppd->nomor_surat_tugas : $defaultSt) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nomor_surat_tugas') <p class="mt-1 text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Nomor SPPD *</label>
                <input type="text" name="nomor_sppd" value="{{ old('nomor_sppd', $isEdit ? $sppd->nomor_sppd : $defaultSppd) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('nomor_sppd') <p class="mt-1 text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tempat Dikeluarkan *</label>
                <input type="text" name="tempat_dikeluarkan" value="{{ old('tempat_dikeluarkan', $isEdit ? $sppd->tempat_dikeluarkan : ($pengaturan?->kota_surat ?: 'Sumbawa Besar')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Dikeluarkan *</label>
                <input type="date" name="tanggal_dikeluarkan" value="{{ old('tanggal_dikeluarkan', $isEdit ? $sppd->tanggal_dikeluarkan->format('Y-m-d') : date('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 text-xs rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-bold text-slate-800">Pejabat Pemberi Perintah</div>
                    <select @change="pilihPejabat($event.target.value)" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px]">
                        <option value="">-- Pilih dari Referensi --</option>
                        @foreach ($pegawais as $peg)
                            <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nama Pejabat *</label>
                    <input type="text" name="pejabat_nama" x-model="pejabatNama" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Jabatan Pejabat *</label>
                    <input type="text" name="pejabat_jabatan" x-model="pejabatJabatan" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-bold text-slate-800">Pegawai yang Diperintahkan</div>
                    <select @change="pilihPegawai($event.target.value)" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px]">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach ($pegawais as $peg)
                            <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Nama Pegawai *</label>
                    <input type="text" name="pegawai_nama" x-model="pegawaiNama" placeholder="Pilih di atas atau ketik manual..." required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Jabatan / Bidang *</label>
                    <input type="text" name="pegawai_jabatan" x-model="pegawaiJabatan" placeholder="Otomatis terisi saat memilih pegawai..." required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-semibold text-slate-700">Nominal SPPD Pegawai Utama (Rp)</label>
                    <input type="number" name="nominal_pegawai" x-model.number="nominalPegawai" min="0" step="1000" placeholder="0" class="mt-1 w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold">
                </div>
            </div>
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700 mb-1">Maksud Perjalanan Dinas *</label>
            <textarea name="maksud_perjalanan" x-model="maksudPerjalanan" rows="3" required placeholder="Ketik maksud perjalanan dinas..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-5 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Alat Angkut *</label>
                <input type="text" name="alat_angkut" value="{{ old('alat_angkut', $isEdit ? $sppd->alat_angkut : 'Darat') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tempat Berangkat *</label>
                <input type="text" name="tempat_berangkat" value="{{ old('tempat_berangkat', $isEdit ? $sppd->tempat_berangkat : 'Sumbawa Besar') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tempat Tujuan *</label>
                <select @change="if ($event.target.value) tempatTujuan = $event.target.value" class="mt-1 mb-1 w-full rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-[11px]">
                    <option value="">-- Pilih Kecamatan --</option>
                    @foreach ($kecamatans as $kec)
                        <option value="Kec. {{ $kec->nama_kecamatan }}">Kec. {{ $kec->nama_kecamatan }}</option>
                    @endforeach
                </select>
                <input type="text" name="tempat_tujuan" x-model="tempatTujuan" placeholder="Atau ketik manual..." required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Berangkat *</label>
                <input type="date" name="tanggal_berangkat" value="{{ old('tanggal_berangkat', $isEdit ? $sppd->tanggal_berangkat->format('Y-m-d') : date('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Tanggal Kembali *</label>
                <input type="date" name="tanggal_kembali" value="{{ old('tanggal_kembali', $isEdit ? $sppd->tanggal_kembali->format('Y-m-d') : date('Y-m-d')) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="mb-2 flex items-center justify-between">
                <label class="text-xs font-bold text-slate-800" x-text="sumberDana === 'APBD' ? 'Anggota Tambahan yang Diperintahkan (Masing-masing mendapat Lembar SPPD Depan & Belakang)' : 'Pengikut (Opsional, Maksimal 5 Orang)'"></label>
                <button type="button" @click="addPengikut()" x-show="pengikut.length < (sumberDana === 'APBD' ? 15 : 5)" class="inline-flex items-center gap-1 rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah Baris
                </button>
            </div>
            <div class="space-y-2">
                <template x-for="(p, idx) in pengikut" :key="idx">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-6 text-center text-xs font-bold text-slate-600" x-text="(idx + 1) + '.'"></span>
                        <select @change="pilihPengikut(idx, $event.target.value)" class="w-48 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs">
                            <option value="">-- Pilih Pegawai --</option>
                            <template x-for="peg in pegawais" :key="peg.id">
                                <option :value="peg.id" x-text="peg.nama"></option>
                            </template>
                        </select>
                        <input type="text" name="pengikut_nama[]" x-model="p.nama" placeholder="Nama pengikut..." class="flex-1 min-w-[140px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="text" name="pengikut_jabatan[]" x-model="p.jabatan" placeholder="Jabatan..." class="flex-1 min-w-[140px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="number" name="pengikut_nominal[]" x-model.number="p.nominal" min="0" step="1000" placeholder="Nominal (Rp)" class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold">
                        <button type="button" @click="removePengikut(idx)" title="Hapus Baris" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-2 text-rose-700 hover:bg-rose-100">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700">Sumber Dana *</label>
                <select name="sumber_dana" x-model="sumberDana" @change="gantiSumber($event.target.value)" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="AMIL">Dana AMIL</option>
                    <option value="APBD">Dana APBD</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Kategori Perjalanan Dinas *</label>
                @php($selectedKategori = old('kategori_perjalanan', $isEdit ? ($sppd->kategori_perjalanan ?? 'Dalam Daerah') : 'Dalam Daerah'))
                <select name="kategori_perjalanan" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach (\App\Models\Sppd::KATEGORI_PERJALANAN_OPTIONS as $val => $label)
                        <option value="{{ $val }}" @selected($selectedKategori === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Pembebanan Anggaran *</label>
                <input type="text" name="pembebanan_anggaran" x-model="pembebananAnggaran" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Total Biaya Perjalanan (Otomatis Per Orang)</label>
                <input type="number" name="biaya_perjalanan" :value="totalBiaya()" readonly class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-bold text-[#005331]">
            </div>
        </div>

        <div class="text-xs">
            <label class="block font-semibold text-slate-700">Keterangan Lain-lain (Opsional)</label>
            <textarea name="keterangan_lain" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('keterangan_lain', $isEdit ? $sppd->keterangan_lain : '') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ $isEdit ? route('sppd.show', $sppd) : route('sppd.index') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Surat Tugas & SPPD' }}
            </button>
        </div>
    </form>
</div>
