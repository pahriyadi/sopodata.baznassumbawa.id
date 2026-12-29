@php
    $sysLogin = \App\Models\SystemSetting::first();
    $appName = $sysLogin?->app_name ?? 'SopoData';
    $appSubtitle = $sysLogin?->app_subtitle ?? 'BAZNAS Kabupaten Sumbawa';
    $appVersion = $sysLogin?->app_version ?? 'v2.4.0';
    $headerColor = $sysLogin?->header_color ?? '#005331';
    $seoDescription = $sysLogin?->seo_meta_description ?: 'Sistem Informasi Manajemen Satu Data dan Layanan Penyaluran ZIS BAZNAS Kabupaten Sumbawa.';
    $hideManualFormByDefault = ($isGoogleAuthActive ?? false)
        && ($googleLoginMode ?? 'both') === 'google_only'
        && ! $errors->has('login')
        && ! $errors->has('password');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ $appName }} {{ $appSubtitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    @if ($sysLogin?->site_favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$sysLogin->site_favicon_path) }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --baznas-dark: {{ $headerColor }};
            --baznas-green: #00812E;
            --baznas-canvas: #F0F2F1;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: var(--baznas-canvas);
            color: #18221D;
        }
        .sopo-login-wave {
            background:
                radial-gradient(circle at 88% 12%, rgba(34, 197, 94, 0.28) 0%, transparent 45%),
                radial-gradient(circle at 12% 88%, rgba(16, 106, 67, 0.6) 0%, transparent 55%),
                radial-gradient(circle at 60% 60%, rgba(234, 179, 8, 0.08) 0%, transparent 40%),
                linear-gradient(155deg, #052618 0%, #0A3F28 52%, #052115 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-3 sm:p-6 antialiased">
    <div class="w-full max-w-[1040px] overflow-hidden rounded-[28px] border border-[#E7EBE8] bg-white shadow-[0_24px_60px_-24px_rgba(0,83,49,0.18)] grid lg:grid-cols-12">

        <!-- Left Brand Panel (Donezo Dark Emerald Wave) -->
        <div class="sopo-login-wave relative hidden lg:flex lg:col-span-6 flex-col justify-between p-10 text-white overflow-hidden">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    @if ($sysLogin?->site_logo_path)
                        <img src="{{ asset('storage/'.$sysLogin->site_logo_path) }}" alt="{{ $appName }}" class="h-11 w-11 rounded-2xl bg-white object-contain p-1.5 shadow-sm">
                    @else
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 text-[#FDE047]">
                            <i data-lucide="database" class="h-5 w-5"></i>
                        </div>
                    @endif
                    <div>
                        <div class="text-base font-bold tracking-tight leading-tight">{{ $appName }}</div>
                        <div class="text-[11px] text-emerald-200/90">{{ $appSubtitle }}</div>
                    </div>
                </div>
                <span class="rounded-full bg-white/10 px-3 py-1 text-[10.5px] font-semibold text-emerald-100 ring-1 ring-white/15">
                    {{ $appVersion }}
                </span>
            </div>

            <div class="my-10 space-y-4">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-3 py-1 text-[11px] font-semibold text-emerald-200 ring-1 ring-emerald-300/25">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Sistem Informasi Manajemen Internal
                </div>
                <h1 class="text-[34px] font-extrabold leading-[1.15] tracking-tight text-white">
                    Satu Data,<br>Amanah &amp; Terukur.
                </h1>
                <p class="max-w-sm text-[13px] leading-relaxed text-emerald-100/80">
                    Kelola layanan mustahik, rapat pleno, penyaluran ZIS, dana amil, perjalanan dinas (SPPD), hingga presensi staf dalam satu ruang kerja terpadu.
                </p>

                <div class="grid grid-cols-1 gap-2.5 pt-3">
                    <div class="flex items-center gap-3 rounded-2xl bg-white/8 px-4 py-3 ring-1 ring-white/10">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-200">
                            <i data-lucide="shield-check" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Audit Log &amp; RBAC Terpadu</div>
                            <div class="text-[11px] text-emerald-200/75">Setiap aktivitas terekam otomatis &amp; terkendali</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 rounded-2xl bg-white/8 px-4 py-3 ring-1 ring-white/10">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-200">
                            <i data-lucide="qr-code" class="h-4 w-4"></i>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-white">Presensi QR Kantor &amp; Selfie</div>
                            <div class="text-[11px] text-emerald-200/75">Deteksi akun otomatis dengan verifikasi radius GPS</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-white/12 pt-5 text-[11px] text-emerald-200/80">
                <span>&copy; {{ date('Y') }} {{ $appSubtitle }}</span>
                <a href="{{ route('public.tracking') }}" class="inline-flex items-center gap-1 font-semibold text-white hover:text-emerald-200 transition">
                    Cek Progres Publik <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                </a>
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="lg:col-span-6 flex flex-col justify-between p-6 sm:p-10 lg:p-12" x-data="{ showPass: false }">
            <!-- Mobile Brand Header -->
            <div class="mb-7 flex items-center justify-between lg:hidden">
                <div class="flex items-center gap-2.5">
                    @if ($sysLogin?->site_logo_path)
                        <img src="{{ asset('storage/'.$sysLogin->site_logo_path) }}" alt="{{ $appName }}" class="h-10 w-10 rounded-2xl border border-[#E7EBE8] bg-white object-contain p-1">
                    @else
                        <div class="flex h-10 w-10 items-center justify-center rounded-2xl text-white" style="background: linear-gradient(145deg, var(--baznas-dark) 0%, #16804D 100%);">
                            <i data-lucide="database" class="h-5 w-5"></i>
                        </div>
                    @endif
                    <div>
                        <div class="text-sm font-bold text-[#111A15] leading-tight">{{ $appName }}</div>
                        <div class="text-[11px] text-[#6C7771]">{{ $appSubtitle }}</div>
                    </div>
                </div>
                <span class="rounded-full bg-[#EAF4EE] px-2.5 py-0.5 text-[10px] font-semibold text-[#005331]">{{ $appVersion }}</span>
            </div>

            <div class="my-auto w-full max-w-sm mx-auto">
                <div class="mb-7">
                    <h2 class="text-[26px] font-bold tracking-tight text-[#111A15]">Selamat Datang</h2>
                    <p class="mt-1.5 text-xs sm:text-[13px] text-[#6C7771]">Masuk menggunakan akun resmi Anda untuk mengakses dashboard {{ $appName }}.</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 flex items-center gap-2 rounded-2xl border border-emerald-200 bg-[#EAF4EE] px-3.5 py-2.5 text-xs font-medium text-[#005331]">
                        <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0 text-[#00812E]"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @error('google')
                    <div class="mb-4 flex items-center gap-2 rounded-2xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                        <i data-lucide="alert-circle" class="h-4 w-4 shrink-0 text-rose-600"></i>
                        <span>{{ $message }}</span>
                    </div>
                @enderror

                @if ($isGoogleAuthActive ?? false)
                    <div class="mb-4">
                        <form method="POST" action="{{ route('login.google') }}" id="googleLoginForm">
                            @csrf
                            <input type="hidden" name="google_credential" id="google_credential" value="">
                        </form>
                        <div class="rounded-2xl border border-[#E7EBE8] bg-[#F8FAF9] p-2.5">
                            <div id="googleButtonContainer" class="flex justify-center"></div>
                        </div>
                        @if (($googleLoginMode ?? 'both') === 'staff_google_only')
                            <p class="mt-2 text-center text-[11px] text-[#6C7771]">Staf wajib masuk menggunakan email Google resmi yang terdaftar.</p>
                        @endif
                    </div>

                    <div id="googleDivider" class="relative my-5 {{ $hideManualFormByDefault ? 'hidden' : '' }}">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-[#E7EBE8]"></div>
                        </div>
                        <div class="relative flex justify-center text-[10px] font-semibold uppercase tracking-wider">
                            <span class="bg-white px-3 text-[#8D9892]">Atau masuk dengan password</span>
                        </div>
                    </div>
                @endif

                <form id="manualLoginForm" method="POST" action="{{ route('login.attempt') }}" class="space-y-4 {{ $hideManualFormByDefault ? 'hidden' : '' }}">
                    @csrf
                    <div>
                        <label for="login" class="block text-xs font-semibold text-[#18221D] mb-1.5">Username atau Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#8D9892]">
                                <i data-lucide="user" class="h-4 w-4"></i>
                            </span>
                            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                                class="w-full rounded-2xl border border-[#DCE2DE] bg-[#F6F8F7] pl-10 pr-4 py-3 text-sm text-[#111A15] placeholder-[#929D97] focus:border-[#00812E] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#00812E]/10 transition"
                                placeholder="admin atau email@baznassumbawa.id">
                        </div>
                        @error('login')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#18221D] mb-1.5">Password</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#8D9892]">
                                <i data-lucide="lock" class="h-4 w-4"></i>
                            </span>
                            <input id="password" name="password" :type="showPass ? 'text' : 'password'" required
                                class="w-full rounded-2xl border border-[#DCE2DE] bg-[#F6F8F7] pl-10 pr-11 py-3 text-sm text-[#111A15] placeholder-[#929D97] focus:border-[#00812E] focus:bg-white focus:outline-none focus:ring-4 focus:ring-[#00812E]/10 transition"
                                placeholder="Masukkan password">
                            <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#8D9892] hover:text-[#005331]" aria-label="Tampilkan atau sembunyikan password">
                                <i x-show="!showPass" data-lucide="eye" class="h-4 w-4"></i>
                                <i x-show="showPass" style="display:none;" data-lucide="eye-off" class="h-4 w-4"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <label class="inline-flex items-center gap-2 text-[#4F5A54] cursor-pointer">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#CBD3CE] text-[#00812E] focus:ring-[#00812E]">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-full py-3 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 active:scale-[0.99]" style="background: linear-gradient(145deg, var(--baznas-dark) 0%, #167D4B 100%);">
                        <span>Masuk ke {{ $appName }}</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </form>

                @if ($hideManualFormByDefault)
                    <div class="mt-5 text-center">
                        <button type="button" onclick="toggleManualLogin()" class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE2DE] bg-white px-4 py-1.5 text-xs font-semibold text-[#4F5A54] hover:bg-[#F5F7F6] transition">
                            <i data-lucide="key-round" class="h-3.5 w-3.5"></i> Masuk sebagai Admin dengan Password
                        </button>
                    </div>
                @endif
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-2 border-t border-[#ECEFED] pt-4 text-[11px] text-[#6C7771]">
                <a href="{{ route('public.tracking') }}" class="inline-flex items-center gap-1 font-semibold text-[#005331] hover:underline">
                    <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Cek Progres Berkas Publik
                </a>
                <a href="{{ route('presensi.scan') }}" class="inline-flex items-center gap-1 font-semibold text-[#4F5A54] hover:text-[#005331] transition">
                    <i data-lucide="qr-code" class="h-3.5 w-3.5"></i> Presensi Staf
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>

    @if ($isGoogleAuthActive ?? false)
    <script src="https://accounts.google.com/gsi/client" async defer onload="initGoogleSignIn()"></script>
    <script>
    function handleGoogleCredentialResponse(response) {
        if (response && response.credential) {
            document.getElementById('google_credential').value = response.credential;
            document.getElementById('googleLoginForm').submit();
        }
    }

    function renderGoogleButton() {
        if (typeof google === 'undefined' || !google.accounts || !google.accounts.id) return;
        var container = document.getElementById('googleButtonContainer');
        if (!container) return;
        container.innerHTML = '';
        google.accounts.id.renderButton(container, {
            theme: 'outline',
            size: 'large',
            type: 'standard',
            shape: 'pill',
            text: 'signin_with',
            logo_alignment: 'left',
            width: Math.min(340, container.offsetWidth || 320)
        });
    }

    function initGoogleSignIn() {
        if (typeof google === 'undefined' || !google.accounts || !google.accounts.id) return;
        google.accounts.id.initialize({
            client_id: @json($googleClientId),
            callback: handleGoogleCredentialResponse,
            auto_select: false,
            cancel_on_tap_outside: true
        });
        renderGoogleButton();
    }

    function toggleManualLogin() {
        var form = document.getElementById('manualLoginForm');
        var divider = document.getElementById('googleDivider');
        if (form) form.classList.toggle('hidden');
        if (divider) divider.classList.toggle('hidden');
    }
    </script>
    @endif
</body>
</html>
