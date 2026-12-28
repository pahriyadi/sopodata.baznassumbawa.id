<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode Kiosk Presensi — SopoData BAZNAS Sumbawa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-950 text-white antialiased"
    x-data="kioskPresensi({
        kioskToken: @js($tokenParam),
        activeWindow: @js($activeWindow),
        storeUrl: @js(route('presensi.kiosk.store')),
        csrf: @js(csrf_token()),
        initialRecords: @js($todayRecords->map(fn ($r) => [
            'nama' => $r->nama_pegawai,
            'jabatan' => $r->jabatan ?: '-',
            'jenis' => strtoupper($r->jenis),
            'status' => $r->status_kehadiran,
            'waktu' => $r->waktu_presensi->timezone('Asia/Makassar')->format('H:i:s').' WITA',
        ]))
    })">

    <div class="mx-auto flex min-h-screen max-w-6xl flex-col px-4 py-5 sm:px-6">
        <!-- Top Bar -->
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-4">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#00812E] text-[#FDE047] shadow-lg">
                    <i data-lucide="scan-line" class="h-6 w-6"></i>
                </div>
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Mode Kiosk Meja Depan</div>
                    <h1 class="text-lg font-bold">{{ $setting->nama_kantor }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right">
                    <div class="text-[11px] text-slate-400">{{ $nowWita->translatedFormat('l, d F Y') }}</div>
                    <div class="font-mono text-2xl font-extrabold text-emerald-300" x-text="clockText + ' WITA'"></div>
                </div>
                @if ($activeWindow === 'masuk')
                    <span class="rounded-full bg-emerald-500/20 px-3.5 py-1.5 text-xs font-bold text-emerald-300 ring-1 ring-emerald-400/40">MASUK DIBUKA</span>
                @elseif ($activeWindow === 'pulang')
                    <span class="rounded-full bg-sky-500/20 px-3.5 py-1.5 text-xs font-bold text-sky-300 ring-1 ring-sky-400/40">PULANG DIBUKA</span>
                @else
                    <span class="rounded-full bg-rose-500/20 px-3.5 py-1.5 text-xs font-bold text-rose-300 ring-1 ring-rose-400/40">SESI DITUTUP</span>
                @endif
            </div>
        </header>

        <!-- Main Split Layout -->
        <div class="mt-6 grid flex-1 gap-6 lg:grid-cols-12">
            <!-- Kiri: Area Scan Fokus -->
            <div class="lg:col-span-7 flex flex-col justify-center rounded-3xl border border-white/10 bg-slate-900/90 p-6 sm:p-8 shadow-2xl">
                @if ($activeWindow === null)
                    <div class="text-center space-y-3 py-10">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-rose-500/20 text-rose-400">
                            <i data-lucide="clock" class="h-8 w-8"></i>
                        </div>
                        <h2 class="text-xl font-bold">Presensi Sedang Non-Aktif</h2>
                        <p class="text-sm text-slate-400">
                            Masuk: {{ $setting->jam_masuk_mulai }} – {{ $setting->jam_masuk_terlambat ?: $setting->jam_masuk }} WITA &bull;
                            Pulang: {{ $setting->jam_pulang }} – {{ $setting->jam_pulang_akhir }} WITA
                        </p>
                    </div>
                @else
                    <!-- Overlay / Kartu Konfirmasi Instan -->
                    <template x-if="feedback">
                        <div class="mb-5 rounded-2xl border p-5 text-center transition"
                            :class="feedback.ok ? 'border-emerald-400/50 bg-emerald-500/15' : 'border-rose-400/50 bg-rose-500/15'">
                            <template x-if="feedback.ok">
                                <div class="space-y-1">
                                    <div class="text-xs font-bold uppercase tracking-wider text-emerald-300">Presensi Berhasil</div>
                                    <div class="text-2xl font-extrabold text-white" x-text="feedback.data?.nama"></div>
                                    <div class="text-sm text-emerald-200">
                                        <span x-text="feedback.data?.jenis"></span> &bull;
                                        <span x-text="feedback.data?.status"></span> &bull;
                                        <span class="font-mono" x-text="feedback.data?.waktu"></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!feedback.ok">
                                <div class="text-sm font-semibold text-rose-200" x-text="feedback.message"></div>
                            </template>
                        </div>
                    </template>

                    <div class="text-center space-y-2 mb-5">
                        <h2 class="text-xl font-bold">Tempelkan QR ID Card Staf Anda</h2>
                        <p class="text-xs text-slate-400">Gunakan scanner QR USB atau aktifkan kamera perangkat untuk memindai QR pada ID Card.</p>
                    </div>

                    <!-- Input Scanner USB (Auto Focus) -->
                    <form @submit.prevent="submitCode(scannerInput)" class="mb-4">
                        <div class="flex gap-2">
                            <input type="text" x-ref="usbInput" x-model="scannerInput" autofocus
                                placeholder="Siap menerima input Scanner QR USB (atau tempel token)..."
                                class="flex-1 rounded-2xl border border-white/15 bg-slate-950 px-4 py-3 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                            <button type="submit" :disabled="submitting || !scannerInput.trim()"
                                class="rounded-2xl bg-[#00812E] px-5 py-3 text-xs font-bold text-white hover:bg-emerald-600 disabled:opacity-40">
                                Proses
                            </button>
                        </div>
                    </form>

                    <!-- Kamera Webcam Toggle -->
                    <div class="space-y-3">
                        <div class="flex justify-center">
                            <button type="button" @click="toggleCamera()"
                                class="inline-flex items-center gap-2 rounded-2xl border border-white/15 bg-white/5 px-5 py-2.5 text-xs font-semibold hover:bg-white/10 transition">
                                <i data-lucide="camera" class="h-4 w-4 text-emerald-400"></i>
                                <span x-text="cameraOpen ? 'Matikan Kamera Kiosk' : 'Aktifkan Kamera Kiosk'"></span>
                            </button>
                        </div>
                        <div x-show="cameraOpen" style="display:none;" class="mx-auto max-w-sm overflow-hidden rounded-2xl border border-emerald-500/40 bg-black">
                            <div id="kiosk-qr-reader" class="w-full"></div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Kanan: Live Feed Hari Ini -->
            <div class="lg:col-span-5 flex flex-col rounded-3xl border border-white/10 bg-slate-900/70 p-6">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <h3 class="text-sm font-bold text-white">Presensi Tercatat Hari Ini</h3>
                    <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-xs font-bold text-emerald-300" x-text="records.length + ' log'"></span>
                </div>
                <div class="mt-4 flex-1 space-y-2.5 overflow-y-auto max-h-[460px] pr-1">
                    <template x-for="(rec, idx) in records" :key="idx">
                        <div class="flex items-center justify-between rounded-2xl border border-white/5 bg-slate-950/60 px-4 py-3">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-bold text-white" x-text="rec.nama"></div>
                                <div class="truncate text-[11px] text-slate-400" x-text="rec.jabatan"></div>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                    :class="rec.jenis === 'MASUK' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300'"
                                    x-text="rec.jenis + ' • ' + rec.status"></span>
                                <div class="mt-1 font-mono text-[11px] text-slate-400" x-text="rec.waktu"></div>
                            </div>
                        </div>
                    </template>
                    <div x-show="records.length === 0" class="py-12 text-center text-xs text-slate-500">
                        Belum ada presensi yang tercatat hari ini.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });

    function kioskPresensi(cfg) {
        return {
            scannerInput: '',
            cameraOpen: false,
            html5Qr: null,
            submitting: false,
            feedback: null,
            records: cfg.initialRecords || [],
            clockText: '',
            cooldown: false,

            init() {
                this.updateClock();
                setInterval(() => this.updateClock(), 1000);
            },
            updateClock() {
                this.clockText = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Makassar', hour12: false });
            },
            async toggleCamera() {
                if (this.cameraOpen) {
                    if (this.html5Qr) await this.html5Qr.stop().catch(() => {});
                    this.cameraOpen = false;
                    return;
                }
                this.cameraOpen = true;
                this.$nextTick(() => {
                    this.html5Qr = new Html5Qrcode('kiosk-qr-reader');
                    this.html5Qr.start(
                        { facingMode: 'user' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        (decodedText) => {
                            if (this.cooldown || this.submitting) return;
                            this.cooldown = true;
                            this.submitCode(decodedText);
                            setTimeout(() => { this.cooldown = false; }, 2500);
                        },
                        () => {}
                    ).catch(() => {
                        this.cameraOpen = false;
                    });
                });
            },
            async submitCode(rawCode) {
                const code = String(rawCode || '').trim();
                if (!code || this.submitting) return;
                this.submitting = true;
                this.scannerInput = '';
                try {
                    const res = await fetch(cfg.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': cfg.csrf
                        },
                        body: JSON.stringify({
                            qr_code: code,
                            kiosk_token: cfg.kioskToken
                        })
                    });
                    const json = await res.json();
                    this.feedback = json;
                    if (json.ok && json.data) {
                        this.records.unshift(json.data);
                    }
                    setTimeout(() => {
                        this.feedback = null;
                        if (this.$refs.usbInput) this.$refs.usbInput.focus();
                    }, 3500);
                } catch (e) {
                    this.feedback = { ok: false, message: 'Koneksi ke server terputus.' };
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
    </script>
</body>
</html>
