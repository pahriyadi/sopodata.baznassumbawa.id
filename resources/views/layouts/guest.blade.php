@php
    $sys = \App\Models\SystemSetting::first();
    $appName = $sys?->app_name ?? 'SopoData';
    $appSubtitle = $sys?->app_subtitle ?? 'Kabupaten Sumbawa';
    $headerColor = $sys?->header_color ?? '#005331';
    $footerText = $sys?->footer_text ?? 'BAZNAS Kabupaten Sumbawa — Sistem Informasi Manajemen Satu Data (SopoData).';
    $seoTitle = $sys?->seo_meta_title ?: ($appName.' — '.$appSubtitle);
    $seoDescription = $sys?->seo_meta_description ?: 'Sistem Informasi Manajemen Satu Data dan Layanan Penyaluran Zakat, Infak, dan Sedekah BAZNAS Kabupaten Sumbawa.';
    $seoKeywords = $sys?->seo_meta_keywords ?: 'BAZNAS Sumbawa, SopoData, Zakat, Infak, Sedekah, Mustahik';
    $seoRobots = ($sys?->seo_robots_index ?? true) ? 'index, follow' : 'noindex, nofollow';
    $ogImage = $sys?->seo_og_image_path
        ? asset('storage/'.$sys->seo_og_image_path)
        : ($sys?->site_logo_path ? asset('storage/'.$sys->site_logo_path) : null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', $seoTitle)</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="robots" content="{{ $seoRobots }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', $seoTitle)">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    @if ($sys?->site_favicon_path)
        <link rel="icon" href="{{ asset('storage/'.$sys->site_favicon_path) }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b-2 border-[#EAB308] text-white" style="background-color: {{ $headerColor }};">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
            <a href="{{ route('public.tracking') }}" class="flex items-center gap-3">
                @if ($sys?->site_logo_path)
                    <img src="{{ asset('storage/'.$sys->site_logo_path) }}" alt="{{ $appName }}" class="h-10 w-10 rounded-xl bg-white object-contain p-1 shadow-sm">
                @else
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EAB308] text-[#005331] font-bold shadow-sm">
                        <i data-lucide="database" class="h-5 w-5"></i>
                    </div>
                @endif
                <div>
                    <div class="text-sm font-bold tracking-tight">{{ $appName }}</div>
                    <div class="text-xs text-emerald-100">{{ $appSubtitle }}</div>
                </div>
            </a>
            <div class="flex items-center gap-3">
                <a href="{{ route('public.tracking') }}" class="text-xs sm:text-sm font-medium text-emerald-100 hover:text-white">Cek Progres Berkas</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#EAB308] px-4 py-2 text-xs sm:text-sm font-bold text-[#005331] hover:bg-amber-400 transition">
                        <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#EAB308] px-4 py-2 text-xs sm:text-sm font-bold text-[#005331] hover:bg-amber-400 transition">
                        <i data-lucide="log-in" class="h-4 w-4"></i>
                        Login Petugas
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ $footerText }}
    </footer>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>
