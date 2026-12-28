@extends('layouts.guest')

@section('title', 'Presensi Staf — SopoData BAZNAS Kabupaten Sumbawa')

@section('content')
@php
    $batasMasukLabel = $setting->jam_masuk_terlambat ?: ($setting->jam_masuk ?: '08:00');
    $defaultMethod = $setting->allow_qr_scan ? 'qr' : ($setting->allow_gps_self ? 'gps_langsung' : 'qr');
    $bothMethodsEnabled = $setting->allow_qr_scan && $setting->allow_gps_self;
@endphp
<div class="mx-auto max-w-md px-4 py-6 sm:py-8"
    x-data="presensiMobile({
        officeLat: {{ (float) $setting->latitude }},
        officeLng: {{ (float) $setting->longitude }},
        maxRadius: {{ (int) $setting->radius_meter }},
        officeName: @js($setting->nama_kantor),
        activeWindow: @js($activeWindow),
        allowQr: {{ $setting->allow_qr_scan ? 'true' : 'false' }},
        allowGps: {{ $setting->allow_gps_self ? 'true' : 'false' }},
        requireAuth: {{ $requireAuth ? 'true' : 'false' }},
        method: @js($defaultMethod),
        initialToken: @js($tokenValid ? $tokenParam : ''),
        initialPegawaiToken: @js($matchedPegawai && !$requireAuth ? $pegawaiToken : ''),
        matchedPegawaiId: @js($matchedPegawai ? (string) $matchedPegawai->id : ''),
        pegawaiMap: @js($pegawais->mapWithKeys(fn ($p) => [$p->qr_token => ['id' => (string) $p->id, 'nama' => $p->nama, 'jabatan' => $p->jabatan]])),
        pegawaiIdMap: @js($pegawais->mapWithKeys(fn ($p) => [(string) $p->id => ['nama' => $p->nama, 'jabatan' => $p->jabatan]])),
        storeUrl: @js(route('presensi.scan.store')),
        csrf: @js(csrf_token())
    })">

    <!-- Kartu Fokus Utama -->
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <!-- Header Status & Jam -->
        <div class="px-5 py-5 text-white {{ $activeWindow === 'masuk' ? 'bg-gradient-to-br from-[#005331] to-[#00812E]' : ($activeWindow === 'pulang' ? 'bg-gradient-to-br from-blue-900 to-blue-700' : 'bg-gradient-to-br from-slate-800 to-slate-700') }}">
            <div class="flex items-center justify-between text-[11px] font-semibold text-white/80">
                <span>{{ $setting->nama_kantor }}</span>
                <span>{{ $nowWita->translatedFormat('d M Y') }}</span>
            </div>
            <div class="mt-2 flex items-end justify-between">
                <div>
                    <div class="text-xs font-medium text-white/80">Waktu Server</div>
                    <div class="font-mono text-2xl font-bold tracking-tight" x-text="clockText + ' WITA'"></div>
                </div>
                <div class="text-right">
                    @if ($activeWindow === 'masuk')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1 text-xs font-bold text-emerald-100 ring-1 ring-emerald-300/40">
                            <span class="h-2 w-2 rounded-full bg-emerald-300 animate-pulse"></span>
                            SESI MASUK DIBUKA
                        </span>
                    @elseif ($activeWindow === 'pulang')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-400/20 px-3 py-1 text-xs font-bold text-sky-100 ring-1 ring-sky-300/40">
                            <span class="h-2 w-2 rounded-full bg-sky-300 animate-pulse"></span>
                            SESI PULANG DIBUKA
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-500/25 px-3 py-1 text-xs font-bold text-rose-100 ring-1 ring-rose-300/40">
                            SESI DITUTUP
                        </span>
                    @endif
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 border-t border-white/15 pt-2.5 text-[11px] text-white/85">
                <span>Masuk: <strong>{{ $setting->jam_masuk_mulai }}–{{ $batasMasukLabel }}</strong></span>
                <span>Pulang: <strong>{{ $setting->jam_pulang }}–{{ $setting->jam_pulang_akhir }}</strong></span>
                <span>Radius: <strong>{{ $setting->radius_meter }} m</strong></span>
            </div>
        </div>

        <div class="p-5 space-y-4">
            <!-- Status GPS Lokasi -->
            <div class="flex items-center justify-between gap-3 rounded-2xl border p-3.5 text-xs transition"
                :class="gpsError ? 'border-rose-200 bg-rose-50 text-rose-800' : (inRadius ? 'border-emerald-200 bg-emerald-50 text-[#005331]' : 'border-amber-200 bg-amber-50 text-amber-900')">
                <div class="min-w-0">
                    <div class="font-bold flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0"></i>
                        <span x-text="gpsStatusText"></span>
                    </div>
                    <div class="mt-0.5 text-[11px]" x-show="distance !== null">
                        Jarak: <strong x-text="distance + ' m'"></strong> / {{ $setting->radius_meter }} m
                        <span x-show="accuracy !== null" x-text="'(±' + accuracy + ' m)'"></span>
                    </div>
                    <div class="mt-0.5 text-[11px]" x-show="gpsError" x-text="gpsError"></div>
                </div>
                <button type="button" @click="refreshGps()" class="shrink-0 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 shadow-xs hover:bg-slate-50">
                    Refresh GPS
                </button>
            </div>

            @if ($needsLogin)
                <!-- Wajib Login Akun Staf (Anti Titip Absen) -->
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 text-center space-y-3">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#00812E] text-white shadow-sm">
                        <i data-lucide="shield-check" class="h-6 w-6"></i>
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-sm font-bold text-slate-900">Verifikasi Identitas Staf</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Masuk <strong>sekali saja</strong> menggunakan Akun Google / SopoData Anda agar saat scan QR Kantor, nama Anda langsung terbaca otomatis dan aman dari titip absen.
                        </p>
                    </div>
                    @if ($tokenValid)
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-[#005331] border border-emerald-200">
                            <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i> QR Kantor Terdeteksi — Lanjutkan Login
                        </div>
                    @endif
                    <a href="{{ route('login') }}" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#00812E] px-4 py-3 text-xs font-bold text-white shadow-sm hover:bg-[#005331] transition">
                        <i data-lucide="log-in" class="h-4 w-4"></i> Masuk dengan Akun SopoData / Google
                    </a>
                </div>
            @elseif ($activeWindow === null)
                <!-- Pesan Sesi Tutup -->
                <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 text-center text-xs text-rose-900 space-y-1">
                    <div class="font-bold text-sm">Presensi Sedang Non-Aktif</div>
                    <p class="text-[11px] text-rose-800">
                        Presensi hanya dibuka pada jam kerja yang ditentukan. Staf yang tidak absen masuk hingga pukul {{ $batasMasukLabel }} WITA tercatat Tidak Hadir.
                    </p>
                </div>
            @elseif (!$setting->allow_qr_scan && !$setting->allow_gps_self)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-center text-xs text-amber-900">
                    Semua metode presensi mandiri sedang dinonaktifkan oleh Administrator.
                </div>
            @else
                <!-- Kartu Sukses Besar -->
                <template x-if="feedback && feedback.ok">
                    <div class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 text-center space-y-2">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#00812E] text-white">
                            <i data-lucide="check" class="h-6 w-6"></i>
                        </div>
                        <div class="text-sm font-bold text-[#005331]">Presensi Berhasil Tercatat</div>
                        <div class="text-base font-bold text-slate-900" x-text="feedback.data?.nama"></div>
                        <div class="text-xs text-slate-600">
                            <span class="font-semibold" x-text="feedback.data?.jenis"></span> &bull;
                            <span class="font-semibold" x-text="feedback.data?.status"></span> &bull;
                            <span class="font-mono" x-text="feedback.data?.waktu"></span>
                        </div>
                        <div class="text-[11px] text-emerald-700" x-text="'Metode: ' + (feedback.data?.metode || '-') + ' • Jarak ' + (feedback.data?.jarak_meter ?? 0) + ' m'"></div>
                        @if (!$requireAuth)
                            <button type="button" @click="resetAfterSuccess()" class="mt-2 inline-flex items-center gap-1 rounded-xl border border-emerald-300 bg-white px-4 py-2 text-xs font-semibold text-[#005331] hover:bg-emerald-100">
                                Presensi Staf Lain
                            </button>
                        @endif
                    </div>
                </template>

                <!-- Kartu Identitas Otomatis (Jika Wajib Login Aktif) -->
                @if ($requireAuth && $matchedPegawai)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5">
                        <div class="flex items-center gap-3 min-w-0">
                            @if (auth()->user()->avatar_path)
                                <img src="{{ asset('storage/'.auth()->user()->avatar_path) }}" alt="{{ $matchedPegawai->nama }}" class="h-11 w-11 shrink-0 rounded-full border border-emerald-200 object-cover bg-white">
                            @else
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#00812E] text-sm font-bold text-white">
                                    {{ strtoupper(substr($matchedPegawai->nama, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Identitas Terverifikasi</div>
                                <div class="truncate text-sm font-bold text-slate-900">{{ $matchedPegawai->nama }}</div>
                                <div class="truncate text-[11px] text-slate-600">{{ $matchedPegawai->jabatan }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-600 hover:bg-slate-50">
                                Ganti Akun
                            </button>
                        </form>
                    </div>
                @endif

                <!-- Form Presensi Aktif -->
                <div x-show="!feedback || !feedback.ok" class="space-y-4">
                    @if ($bothMethodsEnabled)
                        <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-slate-100 p-1 text-xs font-semibold">
                            <button type="button" @click="switchMethod('qr')"
                                :class="method === 'qr' ? 'bg-white text-[#005331] shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="flex items-center justify-center gap-1.5 rounded-xl py-2.5 transition">
                                <i data-lucide="qr-code" class="h-4 w-4"></i> Scan QR
                            </button>
                            <button type="button" @click="switchMethod('gps_langsung')"
                                :class="method === 'gps_langsung' ? 'bg-white text-[#005331] shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                                class="flex items-center justify-center gap-1.5 rounded-xl py-2.5 transition">
                                <i data-lucide="navigation" class="h-4 w-4"></i> Absen GPS
                            </button>
                        </div>
                    @endif

                    <!-- METODE 1: SCAN QR -->
                    <div x-show="method === 'qr'" class="space-y-3">
                        <div class="rounded-2xl border p-3.5 text-xs"
                            :class="(qrToken || pegawaiQrToken) ? 'border-emerald-200 bg-emerald-50 text-[#005331]' : 'border-slate-200 bg-slate-50 text-slate-700'">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold" x-text="pegawaiQrToken ? '✓ QR ID Card Terbaca' : (qrToken ? '✓ QR Kantor Terverifikasi' : 'Arahkan Kamera ke QR')"></div>
                                    <div class="mt-0.5 text-[11px]" x-text="pegawaiQrToken ? 'Identitas otomatis terdeteksi.' : (qrToken ? 'Pilih nama Anda di bawah.' : 'Scan QR ID Card Staf atau QR Kantor.')"></div>
                                </div>
                                <button type="button" @click="toggleScanner()" class="shrink-0 rounded-xl px-3.5 py-2 text-xs font-semibold text-white transition"
                                    :class="scannerOpen ? 'bg-rose-600 hover:bg-rose-700' : 'bg-[#00812E] hover:bg-[#005331]'">
                                    <span x-text="scannerOpen ? 'Tutup Kamera' : ((qrToken || pegawaiQrToken) ? 'Scan Ulang' : 'Buka Kamera')"></span>
                                </button>
                            </div>
                            <div x-show="scannerOpen" class="mt-3 overflow-hidden rounded-xl border border-slate-300 bg-black">
                                <div id="qr-reader" class="w-full"></div>
                            </div>
                        </div>

                        <template x-if="pegawaiQrToken && selectedPegawaiInfo">
                            <div class="rounded-2xl border border-emerald-300 bg-emerald-50/80 p-3.5 text-center">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Pegawai Terdeteksi</div>
                                <div class="mt-0.5 text-base font-bold text-slate-900" x-text="selectedPegawaiInfo.nama"></div>
                                <div class="text-xs font-medium text-[#005331]" x-text="selectedPegawaiInfo.jabatan"></div>
                            </div>
                        </template>

                        @if (!$requireAuth)
                            <div x-show="!pegawaiQrToken" class="text-xs">
                                <label class="block font-semibold text-slate-700">Nama Staf / Pegawai *</label>
                                <select x-model="pegawaiId" @change="savePegawai()" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#00812E] focus:outline-none">
                                    <option value="">-- Pilih Nama Anda --</option>
                                    @foreach ($pegawais as $peg)
                                        <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <!-- METODE 2: ABSEN GPS LANGSUNG -->
                    <div x-show="method === 'gps_langsung'" style="display:none;" class="space-y-3 text-xs">
                        <div class="rounded-2xl border border-sky-200 bg-sky-50/70 p-3 text-[11px] text-sky-900">
                            <strong>Absen GPS Langsung:</strong> Gunakan metode ini jika kamera bermasalah. Sistem memvalidasi posisi GPS Anda harus berada di dalam radius {{ $setting->radius_meter }} m dari kantor.
                        </div>
                        @if (!$requireAuth)
                            <div>
                                <label class="block font-semibold text-slate-700">Nama Staf / Pegawai *</label>
                                <select x-model="pegawaiId" @change="savePegawai()" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#00812E] focus:outline-none">
                                    <option value="">-- Pilih Nama Anda --</option>
                                    @foreach ($pegawais as $peg)
                                        <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <!-- Error Feedback -->
                    <template x-if="feedback && !feedback.ok">
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-semibold text-rose-800" x-text="feedback.message"></div>
                    </template>

                    <!-- Tombol Kirim Utama -->
                    <button type="button" @click="submitPresensi('{{ $activeWindow }}')"
                        :disabled="!canSubmit || submitting"
                        class="w-full flex flex-col items-center justify-center rounded-2xl px-4 py-3.5 text-white font-bold text-sm shadow-sm transition disabled:opacity-45 disabled:cursor-not-allowed {{ $activeWindow === 'masuk' ? 'bg-[#00812E] hover:bg-[#005331]' : 'bg-blue-700 hover:bg-blue-800' }}">
                        <span x-text="submitting ? 'MEMPROSES PRESENSI...' : 'KIRIM PRESENSI {{ strtoupper($activeWindow) }}'"></span>
                        <span class="mt-0.5 text-[10px] font-normal opacity-90" x-text="method === 'gps_langsung' ? 'Via Verifikasi GPS Kantor' : 'Via QR Code & GPS Kantor'"></span>
                    </button>
                </div>
            @endif

            <!-- Riwayat Hari Ini (Compact) -->
            <div class="border-t border-slate-100 pt-3" x-data="{ showLog: false }">
                <button type="button" @click="showLog = !showLog" class="flex w-full items-center justify-between text-xs font-bold text-slate-700 hover:text-slate-900">
                    <span>Riwayat Presensi Hari Ini ({{ $todayRecords->count() }})</span>
                    <span class="text-[11px] font-semibold text-[#00812E]" x-text="showLog ? 'Sembunyikan' : 'Lihat'"></span>
                </button>
                <div x-show="showLog" style="display:none;" class="mt-2.5 space-y-1.5 max-h-52 overflow-y-auto text-[11px]">
                    @forelse ($todayRecords as $rec)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 border border-slate-100">
                            <div class="min-w-0">
                                <span class="font-bold text-slate-900">{{ $rec->nama_pegawai }}</span>
                                <span class="ml-1 rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $rec->jenis === 'masuk' ? 'bg-emerald-100 text-[#005331]' : 'bg-blue-100 text-blue-800' }}">{{ strtoupper($rec->jenis) }}</span>
                            </div>
                            <div class="shrink-0 text-right text-slate-600">
                                <span class="font-semibold">{{ $rec->waktu_presensi->timezone('Asia/Makassar')->format('H:i') }}</span>
                                <span class="text-slate-400">({{ $rec->jarak_meter }}m)</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-slate-400 py-3">Belum ada presensi hari ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function presensiMobile(cfg) {
    return {
        method: cfg.method,
        pegawaiId: cfg.requireAuth ? cfg.matchedPegawaiId : (cfg.matchedPegawaiId || localStorage.getItem('sopo_presensi_pegawai_id') || ''),
        qrToken: cfg.initialToken || '',
        pegawaiQrToken: cfg.initialPegawaiToken || '',
        pendingAutoSubmit: Boolean(cfg.initialPegawaiToken && cfg.matchedPegawaiId && cfg.activeWindow),
        scannerOpen: false,
        html5Qr: null,
        lat: null,
        lng: null,
        accuracy: null,
        distance: null,
        gpsError: '',
        gpsStatusText: 'Mendeteksi lokasi GPS HP...',
        submitting: false,
        feedback: null,
        clockText: '',

        init() {
            this.updateClock();
            setInterval(() => this.updateClock(), 1000);
            this.refreshGps();
        },
        updateClock() {
            const now = new Date();
            this.clockText = now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Makassar', hour12: false });
        },
        async switchMethod(nextMethod) {
            this.method = nextMethod;
            this.feedback = null;
            if (nextMethod !== 'qr' && this.scannerOpen && this.html5Qr) {
                await this.html5Qr.stop().catch(() => {});
                this.scannerOpen = false;
            }
        },
        get selectedPegawaiInfo() {
            return cfg.pegawaiIdMap[String(this.pegawaiId)] || null;
        },
        get inRadius() {
            return this.distance !== null && this.distance <= cfg.maxRadius;
        },
        get canSubmit() {
            const hasLocation = this.lat !== null && this.lng !== null && this.inRadius;
            if (!cfg.activeWindow || !this.pegawaiId || !hasLocation) return false;
            if (this.method === 'gps_langsung') return cfg.allowGps;
            return cfg.allowQr && Boolean(this.qrToken || this.pegawaiQrToken);
        },
        savePegawai() {
            localStorage.setItem('sopo_presensi_pegawai_id', this.pegawaiId);
        },
        haversine(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const toRad = d => d * Math.PI / 180;
            const dLat = toRad(lat2 - lat1);
            const dLon = toRad(lon2 - lon1);
            const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2)**2;
            return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
        },
        tryAutoSubmit() {
            if (this.pendingAutoSubmit && this.canSubmit && !this.submitting) {
                this.pendingAutoSubmit = false;
                this.submitPresensi(cfg.activeWindow);
            }
        },
        refreshGps() {
            this.gpsError = '';
            this.gpsStatusText = 'Mengambil titik koordinat GPS...';
            if (!navigator.geolocation) {
                this.gpsError = 'Browser HP Anda tidak mendukung GPS / Geolocation.';
                this.gpsStatusText = 'GPS Tidak Didukung';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lat = pos.coords.latitude;
                    this.lng = pos.coords.longitude;
                    this.accuracy = Math.round(pos.coords.accuracy || 0);
                    this.distance = this.haversine(cfg.officeLat, cfg.officeLng, this.lat, this.lng);
                    this.gpsStatusText = this.inRadius
                        ? 'Lokasi di dalam lingkungan kantor'
                        : 'Lokasi di luar radius kantor';
                    this.tryAutoSubmit();
                },
                (err) => {
                    this.gpsStatusText = 'Gagal Mengakses Lokasi GPS';
                    this.gpsError = err.code === 1
                        ? 'Izin lokasi ditolak. Aktifkan izin Lokasi/GPS untuk browser di HP Anda lalu klik Refresh GPS.'
                        : 'Sinyal GPS lemah. Pastikan GPS HP aktif lalu coba lagi.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        },
        async toggleScanner() {
            if (this.scannerOpen) {
                if (this.html5Qr) { await this.html5Qr.stop().catch(() => {}); }
                this.scannerOpen = false;
                return;
            }
            this.scannerOpen = true;
            this.$nextTick(() => {
                this.html5Qr = new Html5Qrcode('qr-reader');
                this.html5Qr.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        let matchedPersonal = false;
                        try {
                            const url = new URL(decodedText);
                            const tok = url.searchParams.get('token');
                            const pegTok = url.searchParams.get('pegawai_token');
                            if (pegTok && cfg.pegawaiMap[pegTok]) {
                                this.pegawaiQrToken = pegTok;
                                this.pegawaiId = cfg.pegawaiMap[pegTok].id;
                                this.savePegawai();
                                matchedPersonal = true;
                            } else if (tok) {
                                this.qrToken = tok;
                            }
                        } catch (_) {
                            const raw = decodedText.trim();
                            if (cfg.pegawaiMap[raw]) {
                                this.pegawaiQrToken = raw;
                                this.pegawaiId = cfg.pegawaiMap[raw].id;
                                this.savePegawai();
                                matchedPersonal = true;
                            } else {
                                this.qrToken = raw;
                            }
                        }
                        this.html5Qr.stop().catch(() => {});
                        this.scannerOpen = false;
                        if (matchedPersonal && this.canSubmit && !this.submitting) {
                            this.submitPresensi(cfg.activeWindow);
                        }
                    },
                    () => {}
                ).catch((e) => {
                    this.scannerOpen = false;
                    this.feedback = { ok: false, message: 'Kamera gagal dibuka: ' + e };
                });
            });
        },
        async submitPresensi(jenis) {
            if (!this.canSubmit || this.submitting) return;
            this.submitting = true;
            this.feedback = null;
            try {
                const res = await fetch(cfg.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrf
                    },
                    body: JSON.stringify({
                        referensi_pegawai_id: this.pegawaiId,
                        jenis: jenis,
                        metode: this.method,
                        latitude: this.lat,
                        longitude: this.lng,
                        akurasi_meter: this.accuracy,
                        qr_token: this.qrToken,
                        pegawai_qr_token: this.pegawaiQrToken
                    })
                });
                const json = await res.json();
                this.feedback = json;
                this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
            } catch (e) {
                this.feedback = { ok: false, message: 'Gagal terhubung ke server. Periksa koneksi internet Anda.' };
            } finally {
                this.submitting = false;
            }
        },
        resetAfterSuccess() {
            this.feedback = null;
            this.pegawaiQrToken = '';
            this.pegawaiId = '';
        }
    };
}
</script>
@endsection
