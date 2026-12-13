@extends('layouts.guest')

@section('title', 'Presensi Staf QR & GPS — BAZNAS Kabupaten Sumbawa')

@section('content')
<div class="mx-auto max-w-lg px-4 py-6 sm:py-10"
    x-data="presensiMobile({
        officeLat: {{ (float) $setting->latitude }},
        officeLng: {{ (float) $setting->longitude }},
        maxRadius: {{ (int) $setting->radius_meter }},
        officeName: @js($setting->nama_kantor),
        activeWindow: @js($activeWindow),
        jamMasukMulai: @js($setting->jam_masuk_mulai ?: '07:30'),
        jamMasukAkhir: @js($setting->jam_masuk ?: '08:00'),
        jamPulangMulai: @js($setting->jam_pulang ?: '16:00'),
        jamPulangAkhir: @js($setting->jam_pulang_akhir ?: '18:00'),
        initialToken: @js($tokenValid ? $tokenParam : ''),
        initialPegawaiToken: @js($matchedPegawai ? $pegawaiToken : ''),
        matchedPegawaiId: @js($matchedPegawai ? (string) $matchedPegawai->id : ''),
        pegawaiMap: @js($pegawais->mapWithKeys(fn ($p) => [$p->qr_token => ['id' => (string) $p->id, 'nama' => $p->nama, 'jabatan' => $p->jabatan]])),
        pegawaiIdMap: @js($pegawais->mapWithKeys(fn ($p) => [(string) $p->id => ['nama' => $p->nama, 'jabatan' => $p->jabatan]])),
        storeUrl: @js(route('presensi.scan.store')),
        csrf: @js(csrf_token())
    })">

    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm space-y-4">
        <div class="text-center border-b border-slate-100 pb-4">
            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-[#005331] border border-emerald-200">
                SIM-BAZNAS &bull; SopoData Presensi
            </span>
            <h1 class="mt-2 text-xl font-bold text-slate-900">Presensi Staf BAZNAS Sumbawa</h1>
            <div class="mt-1.5 text-xs font-semibold text-slate-600">
                Waktu Sekarang: <span class="font-mono text-[#005331]" x-text="clockText"></span> WITA
            </div>
        </div>

        <!-- Status Jendela Waktu Presensi -->
        @if ($activeWindow === 'masuk')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-center text-xs text-[#005331]">
                <div class="font-bold">PRESENSI MASUK DIBUKA ({{ $setting->jam_masuk_mulai }} – {{ $setting->jam_masuk }} WITA)</div>
                <div class="mt-0.5 text-[11px]">Tempelkan/scan QR ID Card Anda untuk presensi Tepat Waktu.</div>
            </div>
        @elseif ($activeWindow === 'pulang')
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-3.5 text-center text-xs text-blue-900">
                <div class="font-bold">PRESENSI PULANG DIBUKA ({{ $setting->jam_pulang }} – {{ $setting->jam_pulang_akhir }} WITA)</div>
                <div class="mt-0.5 text-[11px]">Tempelkan/scan QR ID Card Anda untuk presensi Pulang.</div>
            </div>
        @else
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-center text-xs text-rose-900 space-y-1">
                <div class="text-sm font-bold">PRESENSI NON-AKTIF / DITUTUP</div>
                <p class="text-[11px]">
                    Presensi hanya dibuka pada jam:<br>
                    <strong>Masuk:</strong> {{ $setting->jam_masuk_mulai }} – {{ $setting->jam_masuk }} WITA &bull;
                    <strong>Pulang:</strong> {{ $setting->jam_pulang }} – {{ $setting->jam_pulang_akhir }} WITA
                </p>
                <p class="text-[11px] text-rose-700 font-semibold pt-1">
                    Staf yang tidak absen masuk pada jam {{ $setting->jam_masuk_mulai }}–{{ $setting->jam_masuk }} WITA otomatis tercatat Tidak Hadir.
                </p>
            </div>
        @endif

        <!-- 1. Status GPS Lokasi HP -->
        <div class="rounded-xl border p-3.5 text-xs"
            :class="gpsError ? 'border-rose-200 bg-rose-50 text-rose-800' : (inRadius ? 'border-emerald-200 bg-emerald-50 text-[#005331]' : 'border-amber-200 bg-amber-50 text-amber-900')">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="font-bold" x-text="gpsStatusText"></div>
                    <div class="mt-0.5 text-[11px]" x-show="distance !== null">
                        Jarak ke kantor: <strong x-text="distance + ' meter'"></strong> (maks. {{ $setting->radius_meter }} m)
                        <span x-show="accuracy !== null" x-text="' • Akurasi ±' + accuracy + ' m'"></span>
                    </div>
                    <div class="mt-0.5 text-[11px]" x-show="gpsError" x-text="gpsError"></div>
                </div>
                <button type="button" @click="refreshGps()" class="shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                    Refresh GPS
                </button>
            </div>
        </div>

        <!-- 2. Scan QR Code (Auto-Detect Nama & Auto-Submit) -->
        @if ($activeWindow !== null)
            <div class="rounded-xl border p-3.5 text-xs"
                :class="(qrToken || pegawaiQrToken) ? 'border-emerald-200 bg-emerald-50 text-[#005331]' : 'border-amber-200 bg-amber-50 text-amber-900'">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <div class="font-bold" x-text="pegawaiQrToken ? '✓ QR ID Card Terbaca Otomatis' : (qrToken ? '✓ QR Code Kantor Terverifikasi' : 'Tempelkan / Scan QR Code')"></div>
                        <div class="mt-0.5 text-[11px]" x-text="pegawaiQrToken ? 'Identitas staf otomatis terbaca dari QR ID Card.' : (qrToken ? 'Silakan pilih nama Anda di bawah.' : 'Klik tombol Scan QR lalu arahkan ke QR ID Card atau QR Kantor.')"></div>
                    </div>
                    <button type="button" @click="toggleScanner()" class="shrink-0 rounded-lg px-3 py-1.5 font-semibold text-white transition"
                        :class="scannerOpen ? 'bg-rose-600 hover:bg-rose-700' : 'bg-[#00812E] hover:bg-[#005331]'">
                        <span x-text="scannerOpen ? 'Tutup Kamera' : ((qrToken || pegawaiQrToken) ? 'Scan Ulang' : 'Scan QR')"></span>
                    </button>
                </div>
                <div x-show="scannerOpen" class="mt-3 overflow-hidden rounded-xl border border-slate-300 bg-black">
                    <div id="qr-reader" class="w-full"></div>
                </div>
            </div>

            <!-- Identitas Pegawai (Otomatis terbaca saat QR ID Card ditempelkan) -->
            <template x-if="pegawaiQrToken && selectedPegawaiInfo">
                <div class="rounded-xl border border-emerald-300 bg-emerald-50/80 p-4 text-center">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Pegawai Terdeteksi Otomatis</div>
                    <div class="mt-1 text-base font-bold text-slate-900" x-text="selectedPegawaiInfo.nama"></div>
                    <div class="text-xs font-medium text-[#005331]" x-text="selectedPegawaiInfo.jabatan"></div>
                </div>
            </template>

            <div class="space-y-3 text-xs" x-show="!pegawaiQrToken">
                <div>
                    <label class="block font-semibold text-slate-700">Nama Staf / Pegawai *</label>
                    <select x-model="pegawaiId" @change="savePegawai()" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#00812E] focus:outline-none">
                        <option value="">-- Pilih Nama Anda --</option>
                        @foreach ($pegawais as $peg)
                            <option value="{{ $peg->id }}">{{ $peg->nama }} ({{ $peg->jabatan }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <button type="button" @click="submitPresensi('{{ $activeWindow }}')"
                :disabled="!canSubmit || submitting"
                class="w-full flex flex-col items-center justify-center rounded-xl px-4 py-3.5 text-white font-bold text-sm transition disabled:opacity-45 disabled:cursor-not-allowed {{ $activeWindow === 'masuk' ? 'bg-[#00812E] hover:bg-[#005331]' : 'bg-blue-700 hover:bg-blue-800' }}">
                <span x-text="submitting ? 'MEMPROSES PRESENSI...' : 'KIRIM PRESENSI {{ strtoupper($activeWindow) }}'"></span>
                <span class="mt-0.5 text-[10px] font-normal opacity-90">
                    {{ $activeWindow === 'masuk' ? "Tepat Waktu ({$setting->jam_masuk_mulai} - {$setting->jam_masuk} WITA)" : "Jam Pulang ({$setting->jam_pulang} - {$setting->jam_pulang_akhir} WITA)" }}
                </span>
            </button>
        @endif

        <!-- Hasil Submit -->
        <template x-if="feedback">
            <div class="rounded-xl border p-3.5 text-xs font-semibold"
                :class="feedback.ok ? 'border-emerald-200 bg-emerald-50 text-[#005331]' : 'border-rose-200 bg-rose-50 text-rose-800'"
                x-text="feedback.message"></div>
        </template>

        <!-- Log Presensi Hari Ini -->
        <div class="border-t border-slate-200 pt-4">
            <h3 class="text-xs font-bold text-slate-700 mb-2">Presensi Tercatat Hari Ini ({{ $nowWita->format('d/m/Y') }})</h3>
            <div class="space-y-1.5 max-h-52 overflow-y-auto text-[11px]">
                @forelse ($todayRecords as $rec)
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 border border-slate-100">
                        <div>
                            <span class="font-bold text-slate-900">{{ $rec->nama_pegawai }}</span>
                            <span class="ml-1 rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $rec->jenis === 'masuk' ? 'bg-emerald-100 text-[#005331]' : 'bg-blue-100 text-blue-800' }}">{{ strtoupper($rec->jenis) }}</span>
                        </div>
                        <div class="text-right text-slate-600">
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

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
function presensiMobile(cfg) {
    return {
        pegawaiId: cfg.matchedPegawaiId || localStorage.getItem('sopo_presensi_pegawai_id') || '',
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
        get selectedPegawaiInfo() {
            return cfg.pegawaiIdMap[String(this.pegawaiId)] || null;
        },
        get inRadius() {
            return this.distance !== null && this.distance <= cfg.maxRadius;
        },
        get canSubmit() {
            return Boolean(cfg.activeWindow && this.pegawaiId && (this.qrToken || this.pegawaiQrToken) && this.lat !== null && this.lng !== null && this.inRadius);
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
                        ? '✓ Lokasi di dalam lingkungan kantor'
                        : '✕ Lokasi di luar radius kantor';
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
                    { fps: 10, qrbox: { width: 230, height: 230 } },
                    (decodedText) => {
                        let matchedPersonal = false;
                        try {
                            const url = new URL(decodedText);
                            const tok = url.searchParams.get('token');
                            const pegTok = url.searchParams.get('pegawai_token');
                            if (pegTok) {
                                this.pegawaiQrToken = pegTok;
                                if (cfg.pegawaiMap && cfg.pegawaiMap[pegTok]) {
                                    this.pegawaiId = cfg.pegawaiMap[pegTok].id;
                                    this.savePegawai();
                                    matchedPersonal = true;
                                }
                            } else if (tok) {
                                this.qrToken = tok;
                            }
                        } catch (_) {
                            const raw = decodedText.trim();
                            if (cfg.pegawaiMap && cfg.pegawaiMap[raw]) {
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
                        if (matchedPersonal) {
                            this.pendingAutoSubmit = true;
                            this.tryAutoSubmit();
                        }
                    },
                    () => {}
                ).catch(() => {
                    this.gpsError = 'Tidak dapat membuka kamera HP. Pastikan izin kamera aktif.';
                    this.scannerOpen = false;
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
                        latitude: this.lat,
                        longitude: this.lng,
                        akurasi_meter: this.accuracy,
                        qr_token: this.qrToken,
                        pegawai_qr_token: this.pegawaiQrToken
                    })
                });
                const json = await res.json();
                this.feedback = { ok: res.ok && json.ok, message: json.message || 'Gagal mencatat presensi.' };
                if (res.ok && json.ok) {
                    setTimeout(() => window.location.reload(), 1400);
                }
            } catch (e) {
                this.feedback = { ok: false, message: 'Terjadi kesalahan jaringan saat mengirim presensi.' };
            } finally {
                this.submitting = false;
            }
        }
    };
}
</script>
@endsection
