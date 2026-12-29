@php
    $sys = \App\Models\SystemSetting::first();
    $appName = $sys?->app_name ?? 'SopoData';
    $appSubtitle = $sys?->app_subtitle ?? 'BAZNAS Kab. Sumbawa';
    $appVersion = $sys?->app_version ?? 'v2.4.0';
    $headerColor = $sys?->header_color ?? '#005331';
    $footerText = $sys?->footer_text ?? 'SopoData — Sistem Operasional Data & Penyaluran BAZNAS Kabupaten Sumbawa';
    $plenoScheduleOpen = $sys ? $sys->isPlenoScheduleOpen() : (now('Asia/Makassar')->dayOfWeekIso === 3);
    $closingScheduleOpen = $sys ? $sys->isClosingScheduleOpen() : (now('Asia/Makassar')->dayOfWeekIso === 4 && now('Asia/Makassar')->format('H:i') >= '08:00');
    $plenoOpen = $sys ? $sys->isPlenoOpenFor(auth()->user()) : (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']) || $plenoScheduleOpen);
    $closingOpen = $sys ? $sys->isClosingOpenFor(auth()->user()) : (auth()->user()?->hasAnyRole(['Super Admin', 'Pimpinan']) || $closingScheduleOpen);
    $plenoHariLabel = \App\Models\SystemSetting::namaHari((int) ($sys?->pleno_hari ?: 3));
    $closingHariLabel = \App\Models\SystemSetting::namaHari((int) ($sys?->closing_hari ?: 4));
    $closingJamLabel = $sys?->closing_jam_mulai ?: '08:00';

    $activeGroup = match (true) {
        request()->routeIs('permohonan.*', 'mustahik.*') => 'layanan',
        request()->routeIs('pleno.*', 'closing.*', 'penyaluran.*', 'penyaluran-kolektif.*') => 'penyaluran',
        request()->routeIs('dana-amil.*', 'sppd.*') => 'amil_sppd',
        request()->routeIs('berita-acara-kegiatan.*', 'presensi.*') => 'dokumentasi',
        request()->routeIs('master.*', 'audit-log.*') => 'referensi',
        default => 'utama',
    };

    $shellConfig = [
        'openGroups' => [
            'layanan' => $activeGroup === 'layanan',
            'penyaluran' => $activeGroup === 'penyaluran',
            'amil_sppd' => $activeGroup === 'amil_sppd',
            'dokumentasi' => $activeGroup === 'dokumentasi',
            'referensi' => $activeGroup === 'referensi',
        ],
        'unreadUrl' => route('notifikasi.unread'),
        'markReadUrl' => route('notifikasi.mark-read'),
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — '.$appName.' '.$appSubtitle)</title>
    @if ($sys?->site_favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$sys->site_favicon_path) }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/3.0.3/css/responsive.dataTables.min.css">
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/3.0.3/js/dataTables.responsive.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --baznas-green: #00812E;
            --baznas-emerald: #106A43;
            --baznas-dark: {{ $headerColor }};
            --baznas-mint: #EAF4EE;
            --baznas-canvas: #F0F2F1;
            --baznas-surface: #FFFFFF;
            --baznas-sidebar: #F8F9F8;
            --baznas-border: #E7EBE8;
            --baznas-gold: #EAB308;
            --p14-pulse-dur: 1000ms;
            --p14-reveal-dur: 400ms;
            --p14-reveal-blur: 2px;
            --p14-reveal-ease: ease-in-out;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: var(--baznas-canvas) !important;
            color: #18221D;
        }
        /* Donezo × BAZNAS Sumbawa Flat-Crisp Card System */
        main .bg-white.rounded-2xl,
        main .bg-white.rounded-xl {
            border-color: var(--baznas-border) !important;
            box-shadow: 0 1px 2px rgba(16, 40, 28, 0.03);
            transition: border-color 180ms ease, box-shadow 180ms ease;
        }
        main .bg-white.rounded-2xl:hover {
            border-color: #D7E0DA !important;
            box-shadow: 0 6px 20px -8px rgba(0, 83, 49, 0.09);
        }
        /* Donezo active sidebar pill marker */
        .sopo-nav-link {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            border-radius: 0.75rem;
            padding: 0.56rem 0.8rem;
            font-size: 12.5px;
            font-weight: 500;
            color: #64706A;
            transition: background-color 150ms ease, color 150ms ease;
        }
        .sopo-nav-link:hover {
            background-color: #EDF1EE;
            color: #18221D;
        }
        .sopo-nav-link.is-active {
            color: #111A15;
            font-weight: 700;
            background-color: #EEF5F1;
        }
        .sopo-nav-link.is-active::before {
            content: '';
            position: absolute;
            left: -0.75rem;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 24px;
            border-radius: 0 9999px 9999px 0;
            background: var(--baznas-dark);
        }
        .sopo-nav-link.is-active svg {
            color: var(--baznas-green);
        }
        .sopo-dark-wave-card {
            background:
                radial-gradient(circle at 85% 15%, rgba(34, 197, 94, 0.22) 0%, transparent 45%),
                radial-gradient(circle at 10% 90%, rgba(16, 106, 67, 0.55) 0%, transparent 55%),
                linear-gradient(155deg, #06281A 0%, #0A3E28 55%, #062216 100%);
        }
        /* Soft Mint Scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Top Loading Progress Bar */
        #sopo-top-loader {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, var(--baznas-green), var(--baznas-gold));
            z-index: 9999;
            opacity: 0;
            transition: width 300ms ease, opacity 250ms ease;
        }
        #sopo-top-loader.is-loading {
            opacity: 1;
            width: 78%;
        }
        #sopo-top-loader.is-done {
            opacity: 0;
            width: 100%;
        }

        /* p14 Meaningful Subtle Reveal (Zero-DOM-Reparenting) */
        .p14-reveal-surface {
            opacity: 0;
            filter: blur(var(--p14-reveal-blur));
            transform: translateY(4px);
            transition: opacity var(--p14-reveal-dur) var(--p14-reveal-ease),
                        filter var(--p14-reveal-dur) var(--p14-reveal-ease),
                        transform var(--p14-reveal-dur) var(--p14-reveal-ease);
        }
        .p14-reveal-surface.is-revealed {
            opacity: 1;
            filter: blur(0);
            transform: translateY(0);
        }
        @media (prefers-reduced-motion: reduce) {
            .p14-reveal-surface {
                opacity: 1 !important;
                filter: none !important;
                transform: none !important;
                transition: none !important;
            }
        }

        /* Clean DataTables styling matching BAZNAS theme */
        .dt-container .dt-search input,
        .dt-container .dt-length select {
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.35rem 0.65rem;
            font-size: 0.75rem;
            background: #fff;
        }
        .dt-container .dt-info,
        .dt-container .dt-paging { font-size: 0.75rem; color: #475569; margin-top: 0.75rem; }
        .dt-container .dt-paging .dt-paging-button.current {
            background: #00812E !important;
            color: #fff !important;
            border-color: #00812E !important;
            border-radius: 0.375rem;
        }
        table.dataTable thead th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
            border-bottom: 1px solid #e2e8f0 !important;
        }
    </style>
    <script>
        window.sopoAppShell = function (cfg) {
            return {
                sidebarOpen: false,
                changelogOpen: false,
                notifOpen: false,
                openGroups: cfg.openGroups,
                unreadCount: 0,
                pendingSummary: {},
                notifItems: [],
                soundEnabled: localStorage.getItem('sopo_notif_sound') !== 'off',
                lastSeenNotifId: Number(localStorage.getItem('sopo_last_notif_id') || 0),
                audioCtx: null,
                initShell() {
                    const unlockAudio = () => {
                        if (!this.audioCtx) {
                            const Ctx = window.AudioContext || window.webkitAudioContext;
                            if (Ctx) this.audioCtx = new Ctx();
                        }
                        if (this.audioCtx && this.audioCtx.state === 'suspended') {
                            this.audioCtx.resume().catch(() => {});
                        }
                    };
                    window.addEventListener('click', unlockAudio, { once: true });
                    window.addEventListener('keydown', unlockAudio, { once: true });

                    this.fetchNotif(false);
                    setInterval(() => this.fetchNotif(true), 15000);
                },
                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    localStorage.setItem('sopo_notif_sound', this.soundEnabled ? 'on' : 'off');
                    if (this.soundEnabled) this.playNotifSound();
                },
                playNotifSound() {
                    if (!this.soundEnabled) return;
                    try {
                        const Ctx = window.AudioContext || window.webkitAudioContext;
                        if (!Ctx) return;
                        if (!this.audioCtx) this.audioCtx = new Ctx();
                        if (this.audioCtx.state === 'suspended') {
                            this.audioCtx.resume().catch(() => {});
                        }
                        const now = this.audioCtx.currentTime;
                        const playTone = (freq, start, dur) => {
                            const osc = this.audioCtx.createOscillator();
                            const gain = this.audioCtx.createGain();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(freq, start);
                            gain.gain.setValueAtTime(0.001, start);
                            gain.gain.exponentialRampToValueAtTime(0.18, start + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.001, start + dur);
                            osc.connect(gain);
                            gain.connect(this.audioCtx.destination);
                            osc.start(start);
                            osc.stop(start + dur);
                        };
                        playTone(880, now, 0.16);
                        playTone(1174.66, now + 0.14, 0.24);
                    } catch (e) {}
                },
                toggleGroup(name) {
                    this.openGroups[name] = !this.openGroups[name];
                },
                async fetchNotif(allowSound = false) {
                    try {
                        const res = await fetch(cfg.unreadUrl, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) {
                            const data = await res.json();
                            const newUnread = data.unread_count || 0;
                            const items = data.items || [];
                            const topId = items.length ? Number(items[0].id || 0) : 0;

                            if (topId > this.lastSeenNotifId && newUnread > 0 && (allowSound || this.lastSeenNotifId > 0)) {
                                this.playNotifSound();
                            }
                            if (topId > this.lastSeenNotifId) {
                                this.lastSeenNotifId = topId;
                                localStorage.setItem('sopo_last_notif_id', String(topId));
                            }

                            this.unreadCount = newUnread;
                            this.pendingSummary = data.pending_summary || {};
                            this.notifItems = items;
                        }
                    } catch (e) {}
                },
                async markAllRead() {
                    try {
                        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                        await fetch(cfg.markReadUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '',
                                'Accept': 'application/json'
                            }
                        });
                        this.unreadCount = 0;
                        this.notifItems = this.notifItems.map(i => ({ ...i, is_unread: false }));
                    } catch (e) {}
                }
            };
        };
    </script>
</head>
<body class="text-slate-800 antialiased" style="background-color: var(--baznas-canvas);" x-data="sopoAppShell({{ \Illuminate\Support\Js::from($shellConfig) }})" x-init="initShell()">

    <div id="sopo-top-loader" class="is-loading"></div>

    @php($isEmbed = request()->boolean('embed'))
    <div class="flex min-h-screen {{ $isEmbed ? '' : 'lg:h-screen lg:overflow-hidden lg:p-3 lg:gap-3' }}">
        @if (! $isEmbed)
        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/40 backdrop-blur-[1px] lg:hidden" style="display:none;"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-40 w-[248px] transform bg-[#F8F9F8] border-r border-[#E7EBE8] transition-transform duration-200 lg:sticky lg:top-0 lg:h-full lg:translate-x-0 lg:rounded-[22px] lg:border flex flex-col shrink-0 overflow-hidden shadow-[0_1px_3px_rgba(16,40,28,0.03)]">
            <!-- Brand Header (Clean Light Donezo Style) -->
            <div class="flex h-[72px] items-center justify-between px-5 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                    @if ($sys?->site_logo_path)
                        <img src="{{ asset('storage/'.$sys->site_logo_path) }}" alt="{{ $appName }}" class="h-10 w-10 shrink-0 rounded-2xl bg-white object-contain p-1 ring-1 ring-[#E2E8E4]">
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-white shadow-sm" style="background: linear-gradient(145deg, var(--baznas-dark) 0%, #16804D 100%);">
                            <i data-lucide="database" class="h-5 w-5"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="truncate text-[16px] font-bold tracking-tight text-[#111A15] leading-tight">{{ $appName }}</div>
                        <div class="truncate text-[10.5px] font-medium text-[#6C7771]">{{ $appSubtitle }}</div>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 lg:hidden">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-3 text-xs">
                @php($authUser = auth()->user())
                <div class="px-3 pb-1 pt-1 text-[10px] font-semibold uppercase tracking-wider text-[#929D97]">Menu</div>
                <a href="{{ route('dashboard') }}" class="sopo-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <i data-lucide="layout-grid" class="h-[17px] w-[17px] shrink-0"></i>
                    <span>Dashboard</span>
                </a>
                @if (\App\Support\RoleAccess::can($authUser, 'laporan.keseluruhan'))
                    <a href="{{ route('laporan.keseluruhan') }}" class="sopo-nav-link {{ request()->routeIs('laporan.keseluruhan*') ? 'is-active' : '' }}">
                        <i data-lucide="bar-chart-3" class="h-[17px] w-[17px] shrink-0"></i>
                        <span>Laporan Keseluruhan</span>
                    </a>
                @endif

                <!-- Group 1: Layanan Mustahik -->
                @if (\App\Support\RoleAccess::canAny($authUser, ['permohonan', 'mustahik']))
                    <div class="pt-2">
                        <button type="button" @click="openGroups.layanan = !openGroups.layanan" class="flex w-full items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#929D97] hover:text-[#4F5A54]">
                            <span>Layanan Mustahik</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="openGroups.layanan ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openGroups.layanan" class="mt-0.5 space-y-0.5">
                            @if (\App\Support\RoleAccess::can($authUser, 'permohonan'))
                                <a href="{{ route('permohonan.index') }}" class="sopo-nav-link {{ request()->routeIs('permohonan.*') ? 'is-active' : '' }}">
                                    <i data-lucide="folder-open" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Daftar Permohonan</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'mustahik'))
                                <a href="{{ route('mustahik.index') }}" class="sopo-nav-link {{ request()->routeIs('mustahik.*') ? 'is-active' : '' }}">
                                    <i data-lucide="users" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Data Mustahik</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 2: Pleno & Penyaluran -->
                @if (\App\Support\RoleAccess::canAny($authUser, ['pleno', 'closing', 'penyaluran', 'penyaluran-kolektif']))
                    <div class="pt-1.5">
                        <button type="button" @click="openGroups.penyaluran = !openGroups.penyaluran" class="flex w-full items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#929D97] hover:text-[#4F5A54]">
                            <span>Pleno &amp; Penyaluran</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="openGroups.penyaluran ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openGroups.penyaluran" class="mt-0.5 space-y-0.5">
                            @if (\App\Support\RoleAccess::can($authUser, 'pleno'))
                                @if ($plenoOpen)
                                    <a href="{{ route('pleno.index') }}" title="{{ $plenoScheduleOpen ? 'Rapat Pleno (Jadwal Buka)' : 'Terkunci untuk Staf (Dibuka khusus Admin/Pimpinan)' }}" class="sopo-nav-link justify-between {{ request()->routeIs('pleno.*') ? 'is-active' : '' }}">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <i data-lucide="gavel" class="h-[17px] w-[17px] shrink-0"></i>
                                            <span class="truncate">Rapat Pleno</span>
                                        </span>
                                        @if (! $plenoScheduleOpen)
                                            <i data-lucide="lock" class="h-3.5 w-3.5 shrink-0 text-amber-600" title="Terkunci untuk Staf (Buka {{ $plenoHariLabel }})"></i>
                                        @endif
                                    </a>
                                @else
                                    <div title="Rapat Pleno dibuka setiap hari {{ $plenoHariLabel }} (WITA)" class="flex cursor-not-allowed items-center justify-between gap-2 rounded-xl px-3 py-2 text-slate-400">
                                        <span class="flex items-center gap-2.5">
                                            <i data-lucide="lock" class="h-4 w-4"></i>
                                            <span>Rapat Pleno</span>
                                        </span>
                                        <span class="rounded-md bg-slate-200/80 px-1.5 py-0.5 text-[9px] font-semibold text-slate-500">{{ $plenoHariLabel }}</span>
                                    </div>
                                @endif
                            @endif

                            @if (\App\Support\RoleAccess::can($authUser, 'closing'))
                                <a href="{{ route('closing.index') }}" title="{{ $closingScheduleOpen ? 'Closing Transaksi (Mingguan & Harian)' : 'Closing Harian terbuka | Closing Mingguan terkunci utk Staf (Buka '.$closingHariLabel.' '.$closingJamLabel.' WITA)' }}" class="sopo-nav-link justify-between {{ request()->routeIs('closing.*') ? 'is-active' : '' }}">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <i data-lucide="calendar-check-2" class="h-[17px] w-[17px] shrink-0"></i>
                                        <span class="truncate">Closing Transaksi</span>
                                    </span>
                                    @if (! $closingScheduleOpen && \App\Support\RoleAccess::can($authUser, 'closing.mingguan'))
                                        <i data-lucide="lock" class="h-3.5 w-3.5 shrink-0 text-amber-600" title="Closing Mingguan terkunci utk Staf (Buka {{ $closingHariLabel }} {{ $closingJamLabel }} WITA)"></i>
                                    @endif
                                </a>
                            @endif

                            @if (\App\Support\RoleAccess::can($authUser, 'penyaluran'))
                                <a href="{{ route('penyaluran.index') }}" class="sopo-nav-link {{ request()->routeIs('penyaluran.*') ? 'is-active' : '' }}">
                                    <i data-lucide="hand-heart" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Penyaluran Bantuan</span>
                                </a>
                            @endif

                            @if (\App\Support\RoleAccess::can($authUser, 'penyaluran-kolektif'))
                                <a href="{{ route('penyaluran-kolektif.index') }}" class="sopo-nav-link {{ request()->routeIs('penyaluran-kolektif.*') ? 'is-active' : '' }}">
                                    <i data-lucide="table-2" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Penyaluran Kolektif</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 3: Keuangan Amil & SPPD -->
                @if (\App\Support\RoleAccess::canAny($authUser, ['dana-amil', 'sppd']))
                    <div class="pt-1.5">
                        <button type="button" @click="openGroups.amil_sppd = !openGroups.amil_sppd" class="flex w-full items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#929D97] hover:text-[#4F5A54]">
                            <span>Dana Amil &amp; SPPD</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="openGroups.amil_sppd ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openGroups.amil_sppd" class="mt-0.5 space-y-0.5">
                            @if (\App\Support\RoleAccess::can($authUser, 'dana-amil'))
                                <a href="{{ route('dana-amil.index') }}" class="sopo-nav-link {{ request()->routeIs('dana-amil.*') ? 'is-active' : '' }}">
                                    <i data-lucide="wallet" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Pengajuan Dana Amil</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'sppd'))
                                <a href="{{ route('sppd.index') }}" class="sopo-nav-link {{ request()->routeIs('sppd.*') ? 'is-active' : '' }}">
                                    <i data-lucide="briefcase" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">SPPD</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 4: Dokumentasi Kegiatan -->
                @if (\App\Support\RoleAccess::canAny($authUser, ['berita-acara-kegiatan', 'presensi']))
                    <div class="pt-1.5">
                        <button type="button" @click="openGroups.dokumentasi = !openGroups.dokumentasi" class="flex w-full items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#929D97] hover:text-[#4F5A54]">
                            <span>Dokumentasi</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="openGroups.dokumentasi ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openGroups.dokumentasi" class="mt-0.5 space-y-0.5">
                            @if (\App\Support\RoleAccess::can($authUser, 'berita-acara-kegiatan'))
                                <a href="{{ route('berita-acara-kegiatan.index') }}" class="sopo-nav-link {{ request()->routeIs('berita-acara-kegiatan.*') ? 'is-active' : '' }}">
                                    <i data-lucide="file-check-2" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Berita Acara Kegiatan</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'presensi'))
                                <a href="{{ route('presensi.index') }}" class="sopo-nav-link {{ request()->routeIs('presensi.*') ? 'is-active' : '' }}">
                                    <i data-lucide="qr-code" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Presensi Staf</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Group 5: Pengaturan & Referensi -->
                @if (\App\Support\RoleAccess::canAny($authUser, ['master.program', 'master.status', 'master.sppd', 'master.users', 'master.pengaturan-dokumen', 'master.sistem', 'audit-log']))
                    <div class="pt-1.5">
                        <button type="button" @click="openGroups.referensi = !openGroups.referensi" class="flex w-full items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-[#929D97] hover:text-[#4F5A54]">
                            <span>Umum &amp; Referensi</span>
                            <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="openGroups.referensi ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openGroups.referensi" class="mt-0.5 space-y-0.5">
                            @if (\App\Support\RoleAccess::can($authUser, 'master.program'))
                                <a href="{{ route('master.program.index') }}" class="sopo-nav-link {{ request()->routeIs('master.program.*') ? 'is-active' : '' }}">
                                    <i data-lucide="layers" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Program &amp; Syarat</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'master.status'))
                                <a href="{{ route('master.status.index') }}" class="sopo-nav-link {{ request()->routeIs('master.status.*') ? 'is-active' : '' }}">
                                    <i data-lucide="git-commit-horizontal" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Tahapan Status</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'master.sppd'))
                                <a href="{{ route('master.sppd.index') }}" class="sopo-nav-link {{ request()->routeIs('master.sppd.*') ? 'is-active' : '' }}">
                                    <i data-lucide="user-check" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Daftar Pegawai</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'master.users'))
                                <a href="{{ route('master.users.index') }}" class="sopo-nav-link {{ request()->routeIs('master.users.*') ? 'is-active' : '' }}">
                                    <i data-lucide="shield-check" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Pengguna &amp; Jabatan</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'master.pengaturan-dokumen'))
                                <a href="{{ route('master.pengaturan-dokumen.index') }}" class="sopo-nav-link {{ request()->routeIs('master.pengaturan-dokumen.*') ? 'is-active' : '' }}">
                                    <i data-lucide="file-cog" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Dokumen &amp; KOP</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'master.sistem'))
                                <a href="{{ route('master.sistem.index') }}" class="sopo-nav-link {{ request()->routeIs('master.sistem.*') ? 'is-active' : '' }}">
                                    <i data-lucide="sliders-horizontal" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Pengaturan Sistem</span>
                                </a>
                            @endif
                            @if (\App\Support\RoleAccess::can($authUser, 'audit-log'))
                                <a href="{{ route('audit-log.index') }}" class="sopo-nav-link {{ request()->routeIs('audit-log.*') ? 'is-active' : '' }}">
                                    <i data-lucide="history" class="h-[17px] w-[17px] shrink-0"></i>
                                    <span class="truncate">Log Aktivitas</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="pt-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sopo-nav-link w-full text-left hover:text-rose-700 hover:bg-rose-50/70">
                            <i data-lucide="log-out" class="h-[17px] w-[17px] shrink-0"></i>
                            <span>Keluar Sistem</span>
                        </button>
                    </form>
                </div>
            </nav>

            <!-- Donezo-style Bottom Feature Card (Dark Emerald Wave) -->
            <div class="p-3 pt-1 shrink-0">
                <div class="sopo-dark-wave-card rounded-[20px] p-4 text-white">
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-emerald-200 mb-2.5">
                        <i data-lucide="smartphone" class="h-4 w-4"></i>
                    </div>
                    <div class="text-[13px] font-bold leading-snug">Presensi &amp; Tracking</div>
                    <div class="mt-0.5 text-[10.5px] text-emerald-100/80">Akses cepat QR &amp; cek berkas</div>
                    <a href="{{ route('presensi.scan') }}" target="_blank" class="mt-3 flex w-full items-center justify-center rounded-full bg-[#136E43] hover:bg-[#198552] px-3 py-2 text-[11.5px] font-semibold text-white transition">
                        Buka Presensi
                    </a>
                </div>
            </div>
        </aside>
        @endif

        <div class="flex flex-1 flex-col min-w-0 {{ $isEmbed ? '' : 'lg:h-full lg:overflow-hidden lg:gap-3' }}">
            @if (! $isEmbed)
            <!-- Header Bar (Donezo Floating Rounded Topbar) -->
            <header class="shrink-0 z-20 flex h-[68px] items-center justify-between gap-3 bg-white border-b border-[#E7EBE8] px-4 sm:px-5 lg:rounded-[20px] lg:border shadow-[0_1px_2px_rgba(16,40,28,0.03)]">
                <div class="flex items-center gap-3 min-w-0 flex-1 max-w-md">
                    <button @click="sidebarOpen = true" class="rounded-full border border-[#E7EBE8] p-2 text-slate-600 hover:bg-slate-50 lg:hidden">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>
                    <form method="GET" action="{{ route('permohonan.index') }}" class="hidden sm:flex items-center gap-2.5 w-full rounded-full bg-[#F5F7F6] border border-[#E7EBE8] px-4 py-2 focus-within:border-[#106A43] focus-within:bg-white transition">
                        <i data-lucide="search" class="h-4 w-4 text-slate-400 shrink-0"></i>
                        <input type="text" name="search" placeholder="Cari permohonan atau mustahik..." class="w-full bg-transparent text-xs text-slate-800 placeholder-slate-400 focus:outline-none">
                        <span class="hidden md:inline-flex shrink-0 items-center rounded-md bg-white border border-[#E2E8E4] px-1.5 py-0.5 text-[10px] font-semibold text-slate-400">⌘ F</span>
                    </form>
                    <h1 class="truncate text-sm font-bold text-[#111A15] sm:hidden">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-2 sm:gap-2.5 text-xs shrink-0">
                    <!-- Cek Progres Publik Quick Circle -->
                    <a href="{{ route('public.tracking') }}" target="_blank" class="hidden sm:flex h-10 w-10 items-center justify-center rounded-full border border-[#E7EBE8] bg-white text-slate-600 hover:bg-[#F5F7F6] transition" title="Cek Progres Publik">
                        <i data-lucide="search-check" class="h-[17px] w-[17px]"></i>
                    </a>

                    <!-- Lonceng Notifikasi Administrasi -->
                    <div class="relative">
                        <button type="button" @click="notifOpen = !notifOpen; if (notifOpen) fetchNotif();" class="relative flex h-10 w-10 items-center justify-center rounded-full border border-[#E7EBE8] bg-white text-slate-600 hover:bg-[#F5F7F6] transition" title="Notifikasi Administrasi">
                            <i data-lucide="bell" class="h-[17px] w-[17px]"></i>
                            <span x-show="unreadCount > 0 || (pendingSummary.total_pending || 0) > 0" x-text="unreadCount > 0 ? unreadCount : pendingSummary.total_pending" class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white ring-2 ring-white" style="display:none;"></span>
                        </button>

                        <div x-show="notifOpen" @click.away="notifOpen = false" style="display:none;" class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-xl z-50 overflow-hidden">
                            <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-4 py-2.5">
                                <span class="text-xs font-bold text-slate-800">Notifikasi &amp; Antrean Administrasi</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="toggleSound()" :title="soundEnabled ? 'Suara notifikasi aktif (klik untuk mute)' : 'Suara notifikasi nonaktif (klik untuk aktifkan)'" class="inline-flex items-center rounded-md border border-slate-200 bg-white p-1 text-slate-600 hover:bg-slate-100">
                                        <i :data-lucide="soundEnabled ? 'volume-2' : 'volume-x'" class="h-3.5 w-3.5" :class="soundEnabled ? 'text-[#00812E]' : 'text-slate-400'"></i>
                                    </button>
                                    <button type="button" @click="markAllRead()" class="text-[11px] font-semibold text-[#00812E] hover:underline">Tandai dibaca</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5 border-b border-slate-100 bg-emerald-50/50 p-3 text-[11px]">
                                <a href="{{ route('pleno.index') }}" class="rounded-lg bg-white px-2.5 py-1.5 border border-slate-200 hover:border-emerald-300">
                                    Antrean Pleno: <strong class="text-[#005331]" x-text="pendingSummary.antrean_pleno ?? 0"></strong>
                                </a>
                                <a href="{{ route('closing.index') }}" class="rounded-lg bg-white px-2.5 py-1.5 border border-slate-200 hover:border-emerald-300">
                                    Siap Closing: <strong class="text-[#005331]" x-text="pendingSummary.siap_closing ?? 0"></strong>
                                </a>
                                <a href="{{ route('penyaluran.index') }}" class="rounded-lg bg-white px-2.5 py-1.5 border border-slate-200 hover:border-emerald-300">
                                    Siap Salur: <strong class="text-[#005331]" x-text="pendingSummary.siap_penyaluran ?? 0"></strong>
                                </a>
                                <a href="{{ route('dana-amil.index') }}" class="rounded-lg bg-white px-2.5 py-1.5 border border-slate-200 hover:border-emerald-300">
                                    Dana Amil: <strong class="text-amber-700" x-text="pendingSummary.dana_amil_diajukan ?? 0"></strong>
                                </a>
                            </div>
                            <div class="max-h-64 divide-y divide-slate-100 overflow-y-auto">
                                <template x-for="item in notifItems" :key="item.id">
                                    <a :href="item.url || '#'" class="block px-4 py-2.5 hover:bg-slate-50 transition" :class="item.is_unread ? 'bg-emerald-50/40' : ''">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold text-slate-900" x-text="item.title"></span>
                                            <span class="text-[10px] text-slate-400 shrink-0" x-text="item.time_ago"></span>
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-slate-600 line-clamp-2" x-text="item.message"></div>
                                    </a>
                                </template>
                                <div x-show="notifItems.length === 0" class="px-4 py-6 text-center text-xs text-slate-400">
                                    Belum ada riwayat notifikasi.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile in Header (Donezo Top-Right Style) -->
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-full py-1 pl-1 pr-2 sm:pr-3 hover:bg-[#F5F7F6] transition" title="Buka Profil Saya">
                        <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full ring-2 ring-[#EAF4EE] bg-[#EAF4EE] flex items-center justify-center text-xs font-bold text-[#005331]">
                            @if (auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover">
                            @else
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            @endif
                        </div>
                        <div class="hidden md:block text-left leading-tight max-w-[150px]">
                            <div class="truncate text-[12.5px] font-bold text-[#111A15]">{{ auth()->user()->name }}</div>
                            <div class="truncate text-[10.5px] text-[#6C7771]">{{ auth()->user()->email }}</div>
                        </div>
                    </a>
                </div>
            </header>
            @endif

            <main class="flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5 lg:rounded-[22px] lg:bg-[#F8F9F8] lg:border lg:border-[#E7EBE8] p14-reveal-surface" id="sopo-main-surface">
                @if (session('success'))
                    <div class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-[#005331]">
                        <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0 text-[#00812E]"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    @if ($isEmbed)
                        <script>
                            if (window.parent && window.parent !== window) {
                                window.parent.postMessage({ type: 'sopo-table-refresh' }, '*');
                            }
                        </script>
                    @endif
                @endif
                @if (session('error'))
                    <div class="mb-4 flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                        <i data-lucide="alert-circle" class="h-4 w-4 shrink-0 text-rose-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
                        <div class="font-semibold mb-1">Mohon periksa kembali isian berikut:</div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            @if (! $isEmbed)
            <footer class="shrink-0 bg-white border-t border-[#E7EBE8] px-5 py-2.5 text-[11px] text-[#6C7771] lg:rounded-[16px] lg:border shadow-[0_1px_2px_rgba(16,40,28,0.02)]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>&copy; {{ date('Y') }} {{ $footerText }}</div>
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-[#EAF4EE] px-2.5 py-0.5 font-semibold text-[#005331]">{{ $appVersion }}</span>
                        <button type="button" @click="changelogOpen = true" class="font-semibold text-[#00812E] hover:underline">Apa yang Baru?</button>
                    </div>
                </div>
            </footer>
            @endif
        </div>
    </div>

    <!-- Modal Apa yang Baru / Changelog -->
    <div x-show="changelogOpen" style="display:none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="changelogOpen = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <div class="text-xs font-bold uppercase text-[#00812E]">Pembaruan Sistem</div>
                    <h3 class="text-base font-bold text-slate-900">Apa yang Baru di {{ $appName }} {{ $appVersion }}</h3>
                </div>
                <button type="button" @click="changelogOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
            </div>
            <div class="mt-4 max-h-80 space-y-3 overflow-y-auto text-xs text-slate-700">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
                    <div class="font-bold text-[#005331]">{{ $appVersion }} — Tata Letak, API Notifikasi &amp; Pengaturan Sistem</div>
                    <ul class="mt-1 list-disc pl-4 space-y-1">
                        <li>Pengelompokan menu sidebar yang rapi dan dapat dilipat per bidang kegiatan.</li>
                        <li>Sistem API Notifikasi Administrasi (<code class="font-mono">/api/v1/notifikasi</code>), lonceng notifikasi real-time, serta dukungan Webhook &amp; WhatsApp Gateway.</li>
                        <li>Pengaturan Dasar Sistem (nama aplikasi, warna header, versi, teks footer) &amp; animasi loading halaman (<code class="font-mono">p14</code>).</li>
                    </ul>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div class="font-bold text-slate-900">v2.3.0 — Berita Acara Kegiatan, SPPD &amp; Daftar Kolektif</div>
                    <ul class="mt-1 list-disc pl-4 space-y-1">
                        <li>Daftar Penyaluran Kolektif fleksibel (GTT, Siswa/Siswi, 100 Mustahik, &amp; Mode Absensi) dengan tanda tangan zig-zag.</li>
                        <li>Berita Acara Kegiatan Umum lengkap dengan lampiran dokumentasi foto.</li>
                        <li>SPPD &amp; Surat Tugas (Dana AMIL &amp; Dana APBD multi-nama), Pengajuan Dana Amil, Rekomendasi Provinsi &amp; Rumah Singgah.</li>
                    </ul>
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <button type="button" @click="changelogOpen = false" class="rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">Tutup</button>
            </div>
        </div>
    </div>

    @if (! $isEmbed)
        <!-- Global Unified Workspace Right Drawer -->
        <div x-data="{
                open: false,
                title: '',
                subtitle: '',
                badge: '',
                width: 'max-w-5xl',
                tabs: [],
                activeTab: '',
                loading: false,
                toast: null,
                showToast(msg) {
                    this.toast = msg;
                    setTimeout(() => { this.toast = null; }, 3500);
                },
                openWith(cfg) {
                    this.title = cfg.title || 'Detail';
                    this.subtitle = cfg.subtitle || '';
                    this.badge = cfg.badge || '';
                    this.width = cfg.width || 'max-w-5xl';
                    this.tabs = cfg.tabs || [];
                    this.activeTab = cfg.activeTab || (this.tabs[0]?.key || '');
                    this.loading = true;
                    this.open = true;
                },
                switchTab(key) {
                    if (this.activeTab === key) return;
                    this.activeTab = key;
                    this.loading = true;
                },
                close() {
                    this.open = false;
                    if (window.sopoActiveTable) {
                        window.sopoActiveTable.ajax.reload(null, false);
                    }
                },
                get currentTab() {
                    return this.tabs.find(t => t.key === this.activeTab) || this.tabs[0] || null;
                },
                get currentSrc() {
                    if (!this.open || !this.currentTab) return 'about:blank';
                    return this.currentTab.url || 'about:blank';
                },
                get currentExternalUrl() {
                    if (!this.currentTab || !this.currentTab.url) return '#';
                    return this.currentTab.url.replace(/([?&])embed=1(&|$)/, '$1').replace(/[?&]$/, '');
                }
            }"
            @open-workspace-drawer.window="openWith($event.detail)"
            @sopo-close-drawer.window="if (open) close()"
            @sopo-toast.window="showToast($event.detail)"
            @keydown.escape.window="if (open) close()">

            <!-- Floating Toast -->
            <div x-show="toast" x-transition x-cloak style="display:none;" class="fixed bottom-5 right-5 z-[1050] flex items-center gap-2 rounded-xl border border-emerald-200 bg-[#005331] px-4 py-3 text-xs font-semibold text-white shadow-lg">
                <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-300"></i>
                <span x-text="toast"></span>
            </div>

            <div x-show="open" x-cloak class="fixed inset-0 z-[999] overflow-hidden" style="display:none;">
                <div x-show="open"
                    x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                    @click="close()"
                    class="fixed inset-0 bg-slate-900/55 backdrop-blur-[1px]"></div>

                <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
                    <div x-show="open"
                        x-transition:enter="transform transition ease-out duration-250" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                        x-transition:leave="transform transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                        :class="width"
                        class="w-screen flex flex-col bg-white shadow-2xl border-l border-slate-200">
                        <div class="shrink-0 border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span x-show="badge" class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-[#005331]" x-text="badge"></span>
                                        <span class="font-bold text-slate-900 truncate" x-text="title"></span>
                                    </div>
                                    <div x-show="subtitle" class="mt-0.5 text-[11px] text-slate-500 truncate" x-text="subtitle"></div>
                                </div>
                                <button type="button" @click="close()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700" title="Tutup">
                                    <i data-lucide="x" class="h-4 w-4"></i>
                                </button>
                            </div>
                            <div x-show="tabs.length > 0" class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 text-[11px] font-semibold">
                                    <template x-for="t in tabs" :key="t.key">
                                        <button type="button" @click="switchTab(t.key)"
                                            :class="activeTab === t.key ? 'bg-[#00812E] text-white' : 'text-slate-600 hover:bg-slate-50'"
                                            class="rounded-md px-3 py-1.5 transition" x-text="t.label"></button>
                                    </template>
                                </div>
                                <a :href="currentExternalUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#005331] hover:underline">
                                    Tab Baru &nearr;
                                </a>
                            </div>
                        </div>
                        <div class="relative flex-1 bg-[#F4F7F5]">
                            <div x-show="loading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/85 text-xs font-semibold text-[#005331]">
                                Memuat halaman...
                            </div>
                            <iframe :src="currentSrc" @load="loading = false" class="h-full w-full border-0"></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        window.sopoActiveTable = null;
        window.sopoRegisterTable = function (dt) {
            window.sopoActiveTable = dt;
        };
        window.sopoOpenDrawer = function (cfg) {
            window.dispatchEvent(new CustomEvent('open-workspace-drawer', { detail: cfg }));
        };
        window.sopoDeleteAjax = async function (url, confirmText = 'Hapus data ini?') {
            if (!confirm(confirmText)) return;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && (data.ok !== false)) {
                    if (window.sopoActiveTable) {
                        window.sopoActiveTable.ajax.reload(null, false);
                    } else {
                        window.location.reload();
                    }
                    window.dispatchEvent(new CustomEvent('sopo-toast', { detail: data.message || 'Data berhasil dihapus.' }));
                } else {
                    alert(data.message || 'Gagal menghapus data.');
                }
            } catch (e) {
                alert('Terjadi kesalahan jaringan.');
            }
        };

        window.addEventListener('message', function (event) {
            if (!event.data) return;
            if (event.data.type === 'sopo-table-refresh' && window.sopoActiveTable) {
                window.sopoActiveTable.ajax.reload(null, false);
            }
            if (event.data.type === 'sopo-close-drawer') {
                window.dispatchEvent(new CustomEvent('sopo-close-drawer'));
            }
        });

        @if ($isEmbed)
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (form && form.tagName === 'FORM' && !form.querySelector('input[name="_embed"]')) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = '_embed';
                    inp.value = '1';
                    form.appendChild(inp);
                }
            }, true);

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('a[href]').forEach((a) => {
                    const txt = (a.textContent || '').trim().toLowerCase().replace(/\s+/g, ' ');
                    if (txt === 'batal' || txt === 'kembali' || txt === '← kembali' || txt === '← batal' || a.hasAttribute('data-drawer-close')) {
                        a.addEventListener('click', function (e) {
                            if (window.parent && window.parent !== window) {
                                e.preventDefault();
                                window.parent.postMessage({ type: 'sopo-close-drawer' }, '*');
                            }
                        });
                    }
                });
            });
        @endif

        document.addEventListener('DOMContentLoaded', () => {
            const renderLucide = () => {
                if (window.lucide) lucide.createIcons();
            };
            renderLucide();
            if (window.jQuery) {
                jQuery(document).on('draw.dt responsive-display.dt responsive-resize.dt init.dt', () => {
                    requestAnimationFrame(renderLucide);
                });
            }
            const mainSurface = document.getElementById('sopo-main-surface');
            if (mainSurface && window.MutationObserver) {
                let rafId = null;
                new MutationObserver(() => {
                    if (mainSurface.querySelector('i[data-lucide]')) {
                        if (rafId) cancelAnimationFrame(rafId);
                        rafId = requestAnimationFrame(renderLucide);
                    }
                }).observe(mainSurface, { childList: true, subtree: true });
            }

            const loader = document.getElementById('sopo-top-loader');
            const surface = document.getElementById('sopo-main-surface');
            requestAnimationFrame(() => {
                if (surface) surface.classList.add('is-revealed');
                if (loader) {
                    loader.classList.remove('is-loading');
                    loader.classList.add('is-done');
                }
            });

            document.querySelectorAll('a[href]').forEach((link) => {
                const href = link.getAttribute('href');
                if (!href || href.startsWith('#') || link.target === '_blank' || href.startsWith('javascript:')) return;
                link.addEventListener('click', () => {
                    if (loader) {
                        loader.classList.remove('is-done');
                        loader.classList.add('is-loading');
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
