@extends('layouts.app')

@section('title', 'Edit Permohonan — SopoData')
@section('header', 'Edit Data Permohonan (Terpusat)')

@section('content')
@php
    $kecamatanData = $kecamatans->map(fn ($k) => [
        'id' => $k->id,
        'nama' => $k->nama_kecamatan,
        'desas' => $k->desas->map(fn ($d) => ['id' => $d->id, 'nama' => $d->nama_desa])->values(),
    ])->values();

    $jenisData = $jenisPermohonans->map(fn ($j) => [
        'id' => $j->id,
        'kode' => $j->kode_jenis,
        'program' => $j->programBantuan->nama_program,
        'nama' => $j->nama_jenis,
        'butuh_rumah_singgah' => (bool) $j->butuh_rumah_singgah,
        'dokumen_ids' => $j->referensiDokumens->pluck('id')->values(),
    ])->values();

    $mustahik = $permohonan->mustahik;
    $pemohon = $permohonan->pemohon;
    $surat = $permohonan->suratPermohonan;
    $existingLampirans = $permohonan->lampirans->whereNotNull('referensi_dokumen_id')->keyBy('referensi_dokumen_id');
    $checkedIds = old('dokumen_ids', $existingLampirans->keys()->map(fn ($id) => (string) $id)->values()->all());
    $samaDenganMustahikDefault = old('pemohon_sama_mustahik', $pemohon->hubungan_mustahik === 'Diri Sendiri');
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-3 text-xs">
    <div>
        <span class="font-bold text-[#005331]">{{ $permohonan->nomor_registrasi }}</span>
        <span class="mx-1.5 text-slate-400">&bull;</span>
        <span class="font-semibold text-slate-700">Tracking: {{ $permohonan->kode_tracking }}</span>
    </div>
    <span class="rounded-full bg-white px-3 py-1 font-semibold text-[#005331] border border-emerald-200">
        Status: {{ $permohonan->statusBerkas->nama_status }}
    </span>
</div>

<form method="POST" action="{{ route('permohonan.update', $permohonan) }}" enctype="multipart/form-data"
    @submit="if (!validateAlamat($event)) return;"
    x-data="editPermohonanForm({
        kecamatans: @js($kecamatanData),
        jenisList: @js($jenisData),
        samaDenganMustahik: @js((bool) $samaDenganMustahikDefault),
        pemohonHubungan: @js(old('pemohon_hubungan', $pemohon->hubungan_mustahik === 'Diri Sendiri' ? 'Keluarga' : $pemohon->hubungan_mustahik)),
        selectedJenisId: @js((string) old('jenis_permohonan_id', $permohonan->jenis_permohonan_id)),
        checkedDokumens: @js($checkedIds),
        mustahik: {
            tipe: @js(old('mustahik_tipe', $mustahik->tipe_mustahik ?? 'perorangan')),
            kategori_lembaga: @js(old('mustahik_kategori_lembaga', $mustahik->kategori_lembaga)),
            nik: @js(old('mustahik_nik', $mustahik->nik)),
            no_kk: @js(old('mustahik_no_kk', $mustahik->no_kk)),
            nama_lengkap: @js(old('mustahik_nama', $mustahik->nama_lengkap)),
            jenis_kelamin: @js(old('mustahik_jk', $mustahik->jenis_kelamin)),
            tempat_lahir: @js(old('mustahik_tempat_lahir', $mustahik->tempat_lahir)),
            tanggal_lahir: @js(old('mustahik_tanggal_lahir', $mustahik->tanggal_lahir?->format('Y-m-d'))),
            no_hp: @js(old('mustahik_no_hp', $mustahik->no_hp)),
            pekerjaan: @js(old('mustahik_pekerjaan', $mustahik->pekerjaan)),
            kecamatan_id: @js((string) ($mustahik->desa?->kecamatan_id ?? '')),
            desa_id: @js((string) old('mustahik_desa_id', $mustahik->desa_id)),
            alamat: @js(old('mustahik_alamat', $mustahik->alamat)),
        }
    })" class="space-y-6">
    @csrf
    @method('PUT')
    @if (request()->boolean('embed'))
        <input type="hidden" name="_embed" value="1">
    @endif

    <!-- 1. Data Mustahik -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">1. Data Mustahik / Penerima Manfaat</h2>
                <p class="text-xs text-slate-500">Perubahan biodata mustahik di sini otomatis memperbarui data terpusat mustahik.</p>
            </div>
            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs font-semibold">
                <button type="button" @click="mustahik.tipe = 'perorangan'"
                    :class="mustahik.tipe === 'perorangan' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition">
                    <i data-lucide="user" class="h-3.5 w-3.5"></i> Perorangan
                </button>
                <button type="button" @click="mustahik.tipe = 'lembaga'; samaDenganMustahik = false"
                    :class="mustahik.tipe === 'lembaga' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition">
                    <i data-lucide="building-2" class="h-3.5 w-3.5"></i> Masjid / Lembaga / Kegiatan
                </button>
            </div>
        </div>

        <input type="hidden" name="mustahik_tipe" :value="mustahik.tipe">

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div x-show="mustahik.tipe === 'lembaga'" style="display:none;">
                <label class="block text-xs font-semibold text-slate-700">Kategori Lembaga / Kegiatan *</label>
                <select name="mustahik_kategori_lembaga" x-model="mustahik.kategori_lembaga" :required="mustahik.tipe === 'lembaga'" :disabled="mustahik.tipe !== 'lembaga'"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Kategori --</option>
                    <option value="Masjid / Mushalla">Masjid / Mushalla</option>
                    <option value="Majelis Taklim / TPQ">Majelis Taklim / TPQ</option>
                    <option value="Kegiatan Keagamaan">Kegiatan Keagamaan</option>
                    <option value="Kegiatan Kampus / Ormawa">Kegiatan Kampus / Ormawa</option>
                    <option value="Kegiatan Sosial / Panitia">Kegiatan Sosial / Panitia</option>
                    <option value="Lembaga / Organisasi Lainnya">Lembaga / Organisasi Lainnya</option>
                </select>
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">NIK Mustahik (16 Digit) *</label>
                <input type="text" name="mustahik_nik" x-model="mustahik.nik" maxlength="16" :required="mustahik.tipe === 'perorangan'" :disabled="mustahik.tipe !== 'perorangan'"
                    placeholder="5204xxxxxxxxxxxx"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">Nomor KK (16 Digit) *</label>
                <input type="text" name="mustahik_no_kk" x-model="mustahik.no_kk" maxlength="16" :required="mustahik.tipe === 'perorangan'" :disabled="mustahik.tipe !== 'perorangan'"
                    placeholder="5204xxxxxxxxxxxx"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700" x-text="mustahik.tipe === 'lembaga' ? 'Nama Masjid / Lembaga / Kegiatan *' : 'Nama Lengkap Mustahik *'"></label>
                <input type="text" name="mustahik_nama" x-model="mustahik.nama_lengkap" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">Jenis Kelamin *</label>
                <select name="mustahik_jk" x-model="mustahik.jenis_kelamin" :required="mustahik.tipe === 'perorangan'" :disabled="mustahik.tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">Tempat Lahir</label>
                <input type="text" name="mustahik_tempat_lahir" x-model="mustahik.tempat_lahir" :disabled="mustahik.tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">Tanggal Lahir</label>
                <input type="date" name="mustahik_tanggal_lahir" x-model="mustahik.tanggal_lahir" :disabled="mustahik.tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">No. HP / WhatsApp</label>
                <input type="text" name="mustahik_no_hp" x-model="mustahik.no_hp" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-show="mustahik.tipe === 'perorangan'">
                <label class="block text-xs font-semibold text-slate-700">Pekerjaan</label>
                <input type="text" name="mustahik_pekerjaan" x-model="mustahik.pekerjaan" :disabled="mustahik.tipe !== 'perorangan'" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Kecamatan *</label>
                <select x-model="mustahik.kecamatan_id" @change="mustahik.desa_id = ''" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Kecamatan --</option>
                    <template x-for="k in kecamatans" :key="k.id">
                        <option :value="String(k.id)" x-text="k.nama" :selected="String(k.id) === String(mustahik.kecamatan_id)"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Desa / Kelurahan *</label>
                <select name="mustahik_desa_id" x-model="mustahik.desa_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Desa/Kelurahan --</option>
                    <template x-for="d in filteredDesas(mustahik.kecamatan_id)" :key="d.id">
                        <option :value="String(d.id)" x-text="d.nama" :selected="String(d.id) === String(mustahik.desa_id)"></option>
                    </template>
                </select>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-semibold text-slate-700">Alamat Lengkap (Wajib memuat RT, RW, dan Dusun/Lingkungan) *</label>
                    <button type="button" @click="sisipkanFormatAlamat()" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                        <i data-lucide="map-pin" class="h-3 w-3 text-[#00812E]"></i> Sisipkan Format RT/RW/Dusun
                    </button>
                </div>
                <textarea name="mustahik_alamat" x-ref="alamatInput" x-model="mustahik.alamat" rows="2" required
                    placeholder="Contoh: Dusun Karya, RT 002 / RW 001 (Jl. Lintas Sumbawa)"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-none"></textarea>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="text-slate-500">Kelengkapan alamat:</span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                        :class="hasAlamatPart('dusun') ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-700'">
                        <i :data-lucide="hasAlamatPart('dusun') ? 'check' : 'alert-circle'" class="h-3 w-3"></i> Dusun / Lingkungan
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                        :class="hasAlamatPart('rt') ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-700'">
                        <i :data-lucide="hasAlamatPart('rt') ? 'check' : 'alert-circle'" class="h-3 w-3"></i> RT
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                        :class="hasAlamatPart('rw') ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-50 text-rose-700'">
                        <i :data-lucide="hasAlamatPart('rw') ? 'check' : 'alert-circle'" class="h-3 w-3"></i> RW
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Data Pemohon / Pendamping -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <h2 class="text-sm font-bold text-slate-900">2. Data Pemohon / Pendamping Bantuan</h2>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-700 cursor-pointer">
                <input type="checkbox" name="pemohon_sama_mustahik" value="1" x-model="samaDenganMustahik" class="rounded border-slate-300 text-emerald-700">
                Pemohon adalah Mustahik itu sendiri
            </label>
        </div>

        <input type="hidden" name="pemohon_hubungan" :value="samaDenganMustahik ? 'Diri Sendiri' : pemohonHubungan">

        <div x-show="!samaDenganMustahik" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" style="display:none;">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Nama Pemohon / Pendamping *</label>
                <input type="text" name="pemohon_nama" value="{{ old('pemohon_nama', $pemohon->nama_lengkap) }}" :required="!samaDenganMustahik" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">No. HP Pemohon *</label>
                <input type="text" name="pemohon_no_hp" value="{{ old('pemohon_no_hp', $pemohon->no_hp) }}" :required="!samaDenganMustahik" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">NIK Pemohon (Opsional)</label>
                <input type="text" name="pemohon_nik" value="{{ old('pemohon_nik', $pemohon->nik) }}" maxlength="16" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Hubungan dengan Mustahik *</label>
                <select x-model="pemohonHubungan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="Keluarga">Keluarga</option>
                    <option value="Pendamping">Pendamping / Relawan</option>
                    <option value="UPZ/Lembaga">UPZ / Lembaga / Desa</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Nama Lembaga / UPZ (jika ada)</label>
                <input type="text" name="pemohon_lembaga" value="{{ old('pemohon_lembaga', $pemohon->nama_lembaga) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Alamat Pemohon</label>
                <input type="text" name="pemohon_alamat" value="{{ old('pemohon_alamat', $pemohon->alamat) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div x-show="samaDenganMustahik" class="text-xs text-slate-500" style="display:none;">
            Data pemohon akan otomatis disalin dari data mustahik di atas.
        </div>
    </div>

    <!-- 3. Detail Permohonan & Lampiran Dinamis -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="mb-4 border-b border-slate-100 pb-3 text-sm font-bold text-slate-900">3. Detail Permohonan &amp; Kelengkapan Dokumen</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Tanggal Pengajuan *</label>
                <input type="date" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', $permohonan->tanggal_pengajuan->format('Y-m-d')) }}" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700">Jenis Permohonan *</label>
                <select name="jenis_permohonan_id" x-model="selectedJenisId" @change="syncDokumenSyarat()" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- Pilih Jenis Permohonan --</option>
                    @foreach ($jenisPermohonans as $jp)
                        <option value="{{ $jp->id }}">[{{ $jp->programBantuan->nama_program }}] {{ $jp->nama_jenis }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Perihal Permohonan *</label>
                <input type="text" name="perihal" value="{{ old('perihal', $permohonan->perihal) }}" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Catatan Admin Layanan</label>
                <textarea name="catatan_admin" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan_admin', $permohonan->catatan_admin) }}</textarea>
            </div>
        </div>

        <!-- Detail Khusus Layanan -->
        <div x-show="isLayananPasien()" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4" style="display:none;">
            <div class="mb-2 text-xs font-bold text-[#005331]">Detail Medis Pasien &amp; Rumah Sakit (untuk Surat Permohonan Dana)</div>
            <div class="grid gap-3 sm:grid-cols-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700">Sakit / Diagnosa</label>
                    <input type="text" name="diagnosa_sakit" value="{{ old('diagnosa_sakit', $surat?->diagnosa_sakit) }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Status Perawatan</label>
                    <input type="text" name="tindakan_perawatan" list="listPerawatan" value="{{ old('tindakan_perawatan', $surat?->tindakan_perawatan ?? 'rawat inap') }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <datalist id="listPerawatan">
                        <option value="rawat inap">
                        <option value="dirujuk">
                        <option value="rawat jalan">
                        <option value="tindakan operasi">
                    </datalist>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Rumah Sakit Tujuan</label>
                    <input type="text" name="rumah_sakit" list="listRumahSakit" value="{{ old('rumah_sakit', $surat?->rumah_sakit) }}"
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <datalist id="listRumahSakit">
                        <option value="RSUD Provinsi NTB (Mataram)">
                        <option value="RSUD Kabupaten Sumbawa">
                        <option value="RSUD H.L. Manambai Abdulkadir">
                        <option value="RS Harapan Keluarga Mataram">
                        <option value="RSUP Prof. Ngoerah (Sanglah) Bali">
                    </datalist>
                </div>
            </div>
        </div>

        <div x-show="isLayananUsaha()" class="mt-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4" style="display:none;">
            <div class="mb-2 text-xs font-bold text-amber-900">Detail Usaha (untuk Surat Permohonan Modal Usaha / Gerobak)</div>
            <div class="text-xs">
                <label class="block font-semibold text-slate-700">Lokasi Usaha</label>
                <input type="text" name="lokasi_usaha" value="{{ old('lokasi_usaha', $surat?->lokasi_usaha) }}"
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
        </div>

        <div class="mt-6">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold text-slate-800">Checklist &amp; Unggah Lampiran Syarat (Sesuai Jenis Permohonan)</h3>
                <span x-show="selectedJenisId" class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#005331]" style="display:none;"
                    x-text="activeDokumenIds().length + ' syarat dokumen'"></span>
            </div>

            <div x-show="selectedJenisId && activeDokumenIds().length === 0" class="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-4 text-center text-xs text-amber-800" style="display:none;">
                Jenis permohonan ini belum memiliki daftar syarat dokumen khusus di Master Program &amp; Syarat.
            </div>

            <div x-show="selectedJenisId && activeDokumenIds().length > 0" class="grid gap-3 sm:grid-cols-2" style="display:none;">
                @foreach ($referensiDokumens as $dok)
                    @php $existingLamp = $existingLampirans->get($dok->id); @endphp
                    <div x-show="isDokumenSyarat({{ $dok->id }})" class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/50 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                                <input type="checkbox" name="dokumen_ids[]" value="{{ $dok->id }}" x-model="checkedDokumens"
                                    :disabled="!isDokumenSyarat({{ $dok->id }})"
                                    class="rounded border-slate-300 text-emerald-700">
                                <span>{{ $dok->nama_dokumen }}</span>
                            </label>
                            @if ($existingLamp?->file_path)
                                <a href="{{ asset('storage/'.$existingLamp->file_path) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:underline shrink-0">
                                    <i data-lucide="external-link" class="h-3 w-3"></i> File Lama
                                </a>
                            @endif
                        </div>
                        <input type="file" name="dokumen_files[{{ $dok->id }}]" accept=".pdf,.jpg,.jpeg,.png"
                            :disabled="!isDokumenSyarat({{ $dok->id }})"
                            class="text-[11px] text-slate-500 file:mr-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('permohonan.show', $permohonan) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="x" class="h-4 w-4"></i> Batal
        </a>
        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#005331] transition">
            <i data-lucide="save" class="h-4 w-4"></i> Simpan Perubahan
        </button>
    </div>
</form>

<script>
function editPermohonanForm({ kecamatans, jenisList, samaDenganMustahik, pemohonHubungan, selectedJenisId, checkedDokumens, mustahik }) {
    return {
        kecamatans,
        jenisList,
        samaDenganMustahik,
        pemohonHubungan,
        selectedJenisId,
        checkedDokumens: checkedDokumens.map(String),
        mustahik,
        filteredDesas(kecId) {
            const found = this.kecamatans.find(k => String(k.id) === String(kecId));
            return found ? found.desas : [];
        },
        activeDokumenIds() {
            const found = this.jenisList.find(j => String(j.id) === String(this.selectedJenisId));
            return found ? found.dokumen_ids.map(String) : [];
        },
        isDokumenSyarat(id) {
            return this.activeDokumenIds().includes(String(id));
        },
        syncDokumenSyarat() {
            this.checkedDokumens = this.activeDokumenIds();
        },
        hasAlamatPart(part) {
            const val = (this.mustahik.alamat || '').toLowerCase();
            if (part === 'rt') return /\brt\b|\brt[\s.:/-]*\d+/i.test(val);
            if (part === 'rw') return /\brw\b|\brw[\s.:/-]*\d+/i.test(val);
            if (part === 'dusun') return /\b(dusun|dsn|lingkungan|lingk)\b/i.test(val);
            return false;
        },
        sisipkanFormatAlamat() {
            const cur = (this.mustahik.alamat || '').trim();
            if (!cur) {
                this.mustahik.alamat = 'Dusun ..., RT ..., RW ...';
            } else {
                const parts = [];
                if (!this.hasAlamatPart('dusun')) parts.push('Dusun ...');
                if (!this.hasAlamatPart('rt')) parts.push('RT ...');
                if (!this.hasAlamatPart('rw')) parts.push('RW ...');
                if (parts.length) this.mustahik.alamat = cur + ', ' + parts.join(', ');
            }
            this.$nextTick(() => this.$refs.alamatInput?.focus());
        },
        validateAlamat(e) {
            const missing = [];
            if (!this.hasAlamatPart('dusun')) missing.push('Dusun / Lingkungan');
            if (!this.hasAlamatPart('rt')) missing.push('RT');
            if (!this.hasAlamatPart('rw')) missing.push('RW');
            if (missing.length) {
                e.preventDefault();
                alert('Alamat Lengkap wajib mencantumkan keterangan: ' + missing.join(', ') + '.');
                this.$refs.alamatInput?.focus();
                return false;
            }
            if (!confirm('Yakin ingin menyimpan perubahan data permohonan ini?')) {
                e.preventDefault();
                return false;
            }
            return true;
        },
        isLayananPasien() {
            const found = this.jenisList.find(j => String(j.id) === String(this.selectedJenisId));
            return found ? (found.butuh_rumah_singgah || (found.kode || '').includes('PASIEN')) : false;
        },
        isLayananUsaha() {
            const found = this.jenisList.find(j => String(j.id) === String(this.selectedJenisId));
            const kode = found ? (found.kode || '') : '';
            return kode.includes('MODAL') || kode.includes('GEROBAK');
        }
    };
}
</script>
@endsection
