@extends('layouts.app')

@section('title', 'Presensi Staf (QR & GPS) — SopoData')
@section('header', 'Presensi Staf BAZNAS Kab. Sumbawa')

@section('content')
<div x-data="{ tab: 'rekap', manualOpen: false, photoUrl: '' }" @close-manual-presensi.window="manualOpen = false" @open-selfie-preview.window="photoUrl = $event.detail" class="space-y-6">
    <!-- KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500">Hadir ({{ $setting->jam_masuk_mulai }}–{{ $setting->jam_masuk }})</div>
            <div class="mt-1 text-xl font-bold text-[#005331]">{{ $hadirHariIni }} Staf</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500">Izin / Sakit / Dinas Luar</div>
            <div class="mt-1 text-xl font-bold text-sky-700">{{ $izinHariIni }} Staf</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500">Tidak Hadir Hari Ini</div>
            <div class="mt-1 text-xl font-bold text-rose-600">{{ $tidakHadirHariIni }} Staf</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500">Presensi Pulang ({{ $setting->jam_pulang }}–{{ $setting->jam_pulang_akhir }})</div>
            <div class="mt-1 text-xl font-bold text-slate-900">{{ $pulangHariIni }} Staf</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-500">Status Sesi Saat Ini</div>
            <div class="mt-1 text-sm font-bold {{ $activeWindow ? 'text-[#00812E]' : 'text-rose-600' }}">
                {{ $activeWindow === 'masuk' ? 'MASUK DIBUKA' : ($activeWindow === 'pulang' ? 'PULANG DIBUKA' : 'DITUTUP (NON-AKTIF)') }}
            </div>
        </div>
    </div>

    <!-- Tabs & Quick Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 text-xs font-semibold">
            <button type="button" @click="tab = 'rekap'" :class="tab === 'rekap' ? 'bg-[#00812E] text-white' : 'text-slate-600 hover:bg-slate-50'" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                <i data-lucide="clipboard-list" class="h-4 w-4"></i> Rekap &amp; Log Presensi
            </button>
            <button type="button" @click="tab = 'qr'" :class="tab === 'qr' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:bg-slate-50'" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                <i data-lucide="settings-2" class="h-4 w-4"></i> Metode, QR &amp; GPS
            </button>
            <button type="button" @click="tab = 'idcard'" :class="tab === 'idcard' ? 'bg-indigo-700 text-white' : 'text-slate-600 hover:bg-slate-50'" class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                <i data-lucide="id-card" class="h-4 w-4"></i> QR &amp; ID Card Staf ({{ $pegawais->count() }})
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="manualOpen = true" class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                <i data-lucide="user-check" class="h-4 w-4"></i> Catat Manual / Izin / DL
            </button>
            @if ($setting->allow_kiosk_mode)
                <a href="{{ $kioskUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                    <i data-lucide="monitor" class="h-4 w-4"></i> Mode Kiosk
                </a>
            @endif
            <a href="{{ $qrScanUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="smartphone" class="h-4 w-4"></i> Halaman Scan HP
            </a>
        </div>
    </div>

    <!-- TAB 1: REKAP PRESENSI -->
    <div x-show="tab === 'rekap'" class="space-y-4">
        @if ($pastJamMasuk && $tidakHadirList->isNotEmpty())
            <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 text-xs">
                <div class="font-bold text-rose-900">Daftar Staf Tidak Hadir Hari Ini (Tidak Absen s/d {{ $setting->jam_masuk }} WITA):</div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($tidakHadirList as $absenPeg)
                        <span class="rounded-full border border-rose-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-rose-800">{{ $absenPeg->nama }}</span>
                    @endforeach
                </div>
            </div>
        @endif
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-end justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700">Tanggal Awal</label>
                        <input type="date" id="filterAwal" value="{{ now('Asia/Makassar')->startOfMonth()->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Tanggal Akhir</label>
                        <input type="date" id="filterAkhir" value="{{ now('Asia/Makassar')->format('Y-m-d') }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Pegawai</label>
                        <select id="filterPegawai" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <option value="">Semua Pegawai</option>
                            @foreach ($pegawais as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Kategori Jabatan</label>
                        <select id="filterKategori" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <option value="">Semua Kategori</option>
                            <option value="pimpinan">Pimpinan BAZNAS</option>
                            <option value="sekjend">Sekjend / Kapel</option>
                            <option value="kabid">Kepala Bidang (Kabid)</option>
                            <option value="staf">Staf &amp; Pelaksana</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jenis</label>
                        <select id="filterJenis" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <option value="">Semua</option>
                            <option value="masuk">Masuk</option>
                            <option value="pulang">Pulang</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Metode</label>
                        <select id="filterMetode" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <option value="">Semua Metode</option>
                            <option value="qr_kantor_selfie">QR Kantor + Selfie</option>
                            <option value="gps_selfie">GPS + Selfie</option>
                            <option value="qr_idcard">QR ID Card</option>
                            <option value="qr_kantor">QR Kantor</option>
                            <option value="gps_langsung">GPS Langsung</option>
                            <option value="kiosk">Kiosk Meja Depan</option>
                            <option value="manual_admin">Input Admin</option>
                        </select>
                    </div>
                </div>
                <button type="button" onclick="window.openPresensiPdf()" class="inline-flex items-center gap-1.5 rounded-xl border border-[#00812E] bg-emerald-50 px-3.5 py-2 font-semibold text-[#005331] hover:bg-emerald-100">
                    <i data-lucide="printer" class="h-4 w-4"></i> Cetak PDF Rekap
                </button>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <table id="presensiTable" class="display responsive nowrap w-full text-left text-xs">
                <thead>
                    <tr>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Nama Pegawai</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Metode &amp; Jarak</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <!-- TAB 2: QR CODE KANTOR & PENGATURAN GPS -->
    <div x-show="tab === 'qr'" style="display:none;" class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900">QR Code Resmi Presensi Kantor</h3>
            <p class="text-xs text-slate-500">Cetak atau tampilkan QR Code ini di meja resepsionis / pintu masuk kantor BAZNAS Kabupaten Sumbawa.</p>

            <div class="flex justify-center rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <div id="officeQrContainer" class="rounded-xl bg-white p-3 shadow-sm"></div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs space-y-1.5">
                <div class="font-bold text-[#005331]">Link Sub-Menu SIM-BAZNAS (Portal baznassumbawa.id):</div>
                <div class="flex items-center gap-2">
                    <input type="text" readonly value="{{ $simBaznasUrl }}" class="flex-1 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 font-mono text-[11px] text-slate-700">
                    <button type="button" onclick="navigator.clipboard.writeText('{{ $simBaznasUrl }}'); window.dispatchEvent(new CustomEvent('sopo-toast', { detail: 'Link presensi disalin!' }))" class="rounded-lg bg-[#00812E] px-3 py-1.5 font-semibold text-white hover:bg-[#005331]">Salin</button>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('presensi.qr-poster') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                    <i data-lucide="printer" class="h-4 w-4"></i> Cetak Poster QR
                </a>
                <form method="POST" action="{{ route('presensi.regenerate-token') }}" onsubmit="return confirm('Perbarui token QR Code? QR lama tidak akan berlaku lagi.')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i> Ganti Token QR
                    </button>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">Pengaturan Lokasi GPS &amp; Jam Kerja</h3>
                <button type="button" onclick="window.detectOfficeGps()" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5"></i> Ambil Koordinat Saya
                </button>
            </div>
            <form method="POST" action="{{ route('presensi.settings.update') }}" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700">Nama Lokasi Kantor *</label>
                    <input type="text" name="nama_kantor" value="{{ $setting->nama_kantor }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-semibold text-slate-700">Latitude Kantor *</label>
                        <input type="text" id="officeLatInput" name="latitude" value="{{ $setting->latitude }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Longitude Kantor *</label>
                        <input type="text" id="officeLngInput" name="longitude" value="{{ $setting->longitude }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-semibold text-slate-700">Jam Masuk Mulai *</label>
                        <input type="time" name="jam_masuk_mulai" value="{{ $setting->jam_masuk_mulai ?: '07:30' }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jam Masuk Akhir (Tepat Waktu) *</label>
                        <input type="time" name="jam_masuk" value="{{ $setting->jam_masuk }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Batas Toleransi Terlambat (Opsional)</label>
                        <input type="time" name="jam_masuk_terlambat" value="{{ $setting->jam_masuk_terlambat }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-0.5 text-[10px] text-slate-400">Kosongkan jika ditutup tepat pada Jam Masuk Akhir.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Radius Maksimal Kantor (meter) *</label>
                        <input type="number" name="radius_meter" value="{{ $setting->radius_meter }}" min="15" max="5000" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jam Pulang Mulai *</label>
                        <input type="time" name="jam_pulang" value="{{ $setting->jam_pulang }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jam Pulang Akhir *</label>
                        <input type="time" name="jam_pulang_akhir" value="{{ $setting->jam_pulang_akhir ?: '18:00' }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 space-y-2">
                    <div class="font-bold text-slate-800">Keamanan &amp; Metode Presensi yang Diaktifkan:</div>
                    <label class="flex items-center gap-2 cursor-pointer text-[#005331]">
                        <input type="checkbox" name="require_auth" value="1" @checked($setting->require_auth ?? true) class="rounded border-slate-300 text-[#00812E]">
                        <span><strong>Wajib Login Akun Pribadi (Anti Titip Absen)</strong> — Nama otomatis terbaca saat scan QR Kantor, tanpa dropdown nama lain</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_qr_scan" value="1" @checked($setting->allow_qr_scan ?? true) class="rounded border-slate-300 text-[#00812E]">
                        <span><strong>Scan QR Code</strong> (QR Resmi Kantor + GPS)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_gps_self" value="1" @checked($setting->allow_gps_self ?? true) class="rounded border-slate-300 text-[#00812E]">
                        <span><strong>Absen GPS Langsung</strong> (Tanpa scan QR, verifikasi radius kantor)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="allow_kiosk_mode" value="1" @checked($setting->allow_kiosk_mode ?? true) class="rounded border-slate-300 text-[#00812E]">
                        <span><strong>Mode Kiosk Meja Depan</strong> (Scanner USB / Kamera Kiosk Kantor)</span>
                    </label>
                </div>
                <div class="pt-2">
                    <button type="submit" class="w-full rounded-xl bg-[#00812E] px-4 py-2.5 font-semibold text-white hover:bg-[#005331]">
                        Simpan Pengaturan Presensi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 3: QR CODE & ID CARD PER PEGAWAI -->
    <div x-show="tab === 'idcard'" style="display:none;" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-xs text-slate-600">
                Setiap pegawai memiliki <strong>QR Code unik pribadi</strong> untuk dicetak pada <strong>ID Card Staf BAZNAS</strong> dan dapat langsung di-scan saat presensi.
            </div>
            <a href="{{ route('presensi.id-card') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
                <i data-lucide="printer" class="h-4 w-4"></i> Cetak Semua ID Card
            </a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($pegawais as $peg)
                @php($pegUrl = route('presensi.scan', ['pegawai_token' => $peg->qr_token]))
                <div class="rounded-2xl border border-slate-200 bg-white p-4 flex items-center gap-4">
                    <div class="shrink-0 rounded-xl border border-emerald-200 bg-white p-2">
                        <div class="pegawai-qr-item" data-url="{{ $pegUrl }}"></div>
                    </div>
                    <div class="min-w-0 flex-1 text-xs space-y-1.5">
                        <div class="font-bold text-slate-900 truncate">{{ $peg->nama }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $peg->jabatan }}</div>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <a href="{{ route('presensi.id-card', $peg) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-[#00812E] px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-[#005331]">
                                <i data-lucide="id-card" class="h-3 w-3"></i> ID Card
                            </a>
                            <form method="POST" action="{{ route('presensi.pegawai.regenerate-token', $peg) }}" onsubmit="return confirm('Reset QR Code milik {{ $peg->nama }}?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                    <i data-lucide="refresh-cw" class="h-3 w-3"></i> Reset QR
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Modal Catat Presensi Manual / Izin / Sakit / Dinas Luar -->
    <template x-teleport="body">
        <div x-show="manualOpen" style="display:none;" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
        <div @click.away="manualOpen = false" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Catat Presensi Manual / Izin / Dinas Luar</h3>
                    <p class="text-[11px] text-slate-500">Untuk staf yang izin, sakit, dinas luar (SPPD), atau kendala perangkat.</p>
                </div>
                <button type="button" @click="manualOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form id="manualPresensiForm" class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700">Nama Pegawai *</label>
                    <select name="referensi_pegawai_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach ($pegawais as $peg)
                            <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 grid-cols-2">
                    <div>
                        <label class="block font-semibold text-slate-700">Tanggal *</label>
                        <input type="date" name="tanggal" value="{{ now('Asia/Makassar')->format('Y-m-d') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Jam (WITA) *</label>
                        <input type="time" name="waktu_jam" value="{{ now('Asia/Makassar')->format('H:i') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="grid gap-3 grid-cols-2">
                    <div>
                        <label class="block font-semibold text-slate-700">Jenis *</label>
                        <select name="jenis" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="masuk">Masuk</option>
                            <option value="pulang">Pulang</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Status Kehadiran *</label>
                        <select name="status_kehadiran" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="Tepat Waktu">Tepat Waktu</option>
                            <option value="Terlambat">Terlambat</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Dinas Luar">Dinas Luar (SPPD)</option>
                            <option value="Pulang">Pulang</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Catatan / Keterangan (Opsional)</label>
                    <input type="text" name="catatan" placeholder="Misal: SPPD Kec. Alas / Surat Izin..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div id="manualFormError" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-rose-700"></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="manualOpen = false" class="rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Presensi</button>
                </div>
            </form>
        </div>
        </div>
    </template>

    <!-- Modal Preview Foto Selfie Presensi -->
    <template x-teleport="body">
        <div x-show="photoUrl" style="display:none;" class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-900/75 backdrop-blur-[1px] p-4" @click.self="photoUrl = ''">
        <div class="w-full max-w-sm rounded-2xl bg-white p-4 shadow-2xl space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="text-xs font-bold text-slate-900">Foto Selfie Kehadiran</h3>
                <button type="button" @click="photoUrl = ''" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <div class="overflow-hidden rounded-xl bg-black">
                <img :src="photoUrl" alt="Foto Selfie Presensi" class="w-full h-auto object-contain max-h-[70vh]">
            </div>
        </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
$(function () {
    new QRCode(document.getElementById('officeQrContainer'), {
        text: @json($qrScanUrl),
        width: 210,
        height: 210,
        colorDark: '#005331',
        colorLight: '#ffffff'
    });

    document.querySelectorAll('.pegawai-qr-item').forEach((el) => {
        new QRCode(el, {
            text: el.dataset.url,
            width: 76,
            height: 76,
            colorDark: '#005331',
            colorLight: '#ffffff'
        });
    });

    const table = $('#presensiTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: @json(route('presensi.data')),
            data: function (d) {
                d.tanggal_awal = $('#filterAwal').val();
                d.tanggal_akhir = $('#filterAkhir').val();
                d.referensi_pegawai_id = $('#filterPegawai').val();
                d.kategori_jabatan = $('#filterKategori').val();
                d.jenis = $('#filterJenis').val();
                d.metode = $('#filterMetode').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            {
                data: 'waktu',
                render: (d, t, r) => `<div class="font-bold text-slate-900">${r.tanggal}</div><div class="text-[11px] text-slate-500">${r.waktu}</div>`
            },
            {
                data: 'nama_pegawai',
                render: (d, t, r) => {
                    const thumb = r.foto_url
                        ? `<button type="button" onclick="window.dispatchEvent(new CustomEvent('open-selfie-preview', { detail: '${r.foto_url}' }))" class="shrink-0 overflow-hidden rounded-lg border border-emerald-200 hover:ring-2 hover:ring-emerald-400" title="Lihat Foto Selfie"><img src="${r.foto_url}" alt="Selfie" class="h-9 w-9 object-cover"></button>`
                        : '';
                    return `<div class="flex items-center gap-2.5">${thumb}<div><div class="font-semibold text-slate-900">${r.nama_pegawai}</div><div class="text-[11px] text-slate-500">${r.jabatan}</div></div></div>`;
                }
            },
            {
                data: 'jenis',
                render: (d) => `<span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${d === 'MASUK' ? 'bg-emerald-100 text-[#005331]' : 'bg-slate-200 text-slate-800'}">${d}</span>`
            },
            {
                data: 'status',
                render: (d) => {
                    const cls = (d === 'Hadir' || d === 'Tepat Waktu') ? 'bg-emerald-100 text-[#005331]'
                        : (d === 'Terlambat' ? 'bg-amber-100 text-amber-800'
                        : (['Izin', 'Sakit', 'Dinas Luar'].includes(d) ? 'bg-sky-100 text-sky-800' : 'bg-blue-100 text-blue-800'));
                    return `<span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${cls}">${d}</span>`;
                }
            },
            {
                data: 'metode',
                render: (d, t, r) => `<div class="font-semibold text-slate-800">${r.metode}</div><div class="text-[10px] text-slate-500">Jarak ${r.jarak}${r.catatan ? ' • ' + r.catatan : ''}</div>`
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-right',
                render: (d, t, r) => `<button type="button" onclick="window.sopoDeleteAjax('${r.destroy_url}', 'Hapus data presensi ini?')" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>`
            }
        ]
    });

    window.sopoRegisterTable(table);
    $('#filterAwal, #filterAkhir, #filterPegawai, #filterKategori, #filterJenis, #filterMetode').on('change', () => table.ajax.reload());

    $('#manualPresensiForm').on('submit', async function (e) {
        e.preventDefault();
        const errBox = $('#manualFormError').addClass('hidden').text('');
        const formData = Object.fromEntries(new FormData(this).entries());
        try {
            const res = await fetch(@json(route('presensi.manual.store')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(formData)
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                errBox.text(json.message || 'Gagal menyimpan presensi manual.').removeClass('hidden');
                return;
            }
            this.reset();
            window.dispatchEvent(new CustomEvent('close-manual-presensi'));
            table.ajax.reload();
            window.dispatchEvent(new CustomEvent('sopo-toast', { detail: json.message }));
        } catch (err) {
            errBox.text('Terjadi kesalahan koneksi.').removeClass('hidden');
        }
    });

    window.openPresensiPdf = function () {
        const params = new URLSearchParams({
            tanggal_awal: $('#filterAwal').val(),
            tanggal_akhir: $('#filterAkhir').val(),
            referensi_pegawai_id: $('#filterPegawai').val(),
            kategori_jabatan: $('#filterKategori').val(),
            jenis: $('#filterJenis').val(),
            metode: $('#filterMetode').val()
        });
        const pegLabel = $('#filterPegawai option:selected').text();
        const katLabel = $('#filterKategori').val() ? ' • ' + $('#filterKategori option:selected').text() : '';
        window.sopoOpenDrawer({
            title: 'Rekapitulasi Presensi' + ($('#filterPegawai').val() ? ' — ' + pegLabel : ' BAZNAS Sumbawa'),
            subtitle: $('#filterAwal').val() + ' s/d ' + $('#filterAkhir').val() + katLabel,
            badge: 'PDF REKAP',
            width: 'max-w-4xl',
            tabs: [{ key: 'pdf', label: 'Preview PDF', url: @json(route('presensi.pdf')) + '?' + params.toString() }]
        });
    };

    window.detectOfficeGps = function () {
        if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                document.getElementById('officeLatInput').value = pos.coords.latitude.toFixed(7);
                document.getElementById('officeLngInput').value = pos.coords.longitude.toFixed(7);
                window.dispatchEvent(new CustomEvent('sopo-toast', { detail: 'Koordinat GPS kantor berhasil diambil! Klik Simpan Pengaturan.' }));
            },
            () => alert('Gagal mengambil lokasi GPS. Pastikan izin lokasi aktif.'),
            { enableHighAccuracy: true, timeout: 10000 }
        );
    };
});
</script>
@endpush
