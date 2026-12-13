@extends('layouts.guest')

@section('title', 'Login Petugas — SopoData BAZNAS Sumbawa')

@section('content')
@php
    $hideManualFormByDefault = ($isGoogleAuthActive ?? false)
        && ($googleLoginMode ?? 'both') === 'google_only'
        && ! $errors->has('login')
        && ! $errors->has('password');
@endphp
<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-14">
    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
        <div class="mb-6 text-center">
            @php($sysLogin = \App\Models\SystemSetting::first())
            @if ($sysLogin?->site_logo_path)
                <img src="{{ asset('storage/'.$sysLogin->site_logo_path) }}" alt="{{ $sysLogin->app_name ?? 'SopoData' }}" class="mx-auto mb-3 h-14 w-14 rounded-xl border border-slate-200 bg-white object-contain p-1.5 shadow-sm">
            @else
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-700 text-lg font-bold text-white">
                    SD
                </div>
            @endif
            <h1 class="text-xl font-bold text-slate-900">Masuk ke {{ $sysLogin?->app_name ?? 'SopoData' }}</h1>
            <p class="mt-1 text-xs text-slate-500">{{ $sysLogin?->app_subtitle ?? 'Sistem Informasi Manajemen BAZNAS Kabupaten Sumbawa' }}</p>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @error('google')
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                {{ $message }}
            </div>
        @enderror

        @if ($isGoogleAuthActive ?? false)
            <div class="mb-4">
                <form method="POST" action="{{ route('login.google') }}" id="googleLoginForm">
                    @csrf
                    <input type="hidden" name="google_credential" id="google_credential" value="">
                </form>
                <div id="googleButtonContainer" class="flex justify-center"></div>
                @if (($googleLoginMode ?? 'both') === 'staff_google_only')
                    <p class="mt-2 text-center text-[11px] text-slate-500">Staf wajib masuk menggunakan email Google resmi yang terdaftar.</p>
                @endif
            </div>

            <div id="googleDivider" class="relative my-5 {{ $hideManualFormByDefault ? 'hidden' : '' }}">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-slate-200"></div>
                </div>
                <div class="relative flex justify-center text-[10px] font-semibold uppercase tracking-wider">
                    <span class="bg-white px-2 text-slate-400">Atau masuk dengan password</span>
                </div>
            </div>
        @endif

        <form id="manualLoginForm" method="POST" action="{{ route('login.attempt') }}" class="space-y-4 {{ $hideManualFormByDefault ? 'hidden' : '' }}">
            @csrf
            <div>
                <label for="login" class="block text-xs font-semibold text-slate-700">Username atau Email</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    placeholder="contoh: admin atau admin@baznassumbawa.id">
                @error('login')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                <input id="password" name="password" type="password" required
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20"
                    placeholder="••••••••">
                @error('password')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-xs">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    Ingat saya
                </label>
            </div>

            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition">
                Masuk
            </button>
        </form>

        @if ($hideManualFormByDefault)
            <div class="mt-4 text-center">
                <button type="button" onclick="toggleManualLogin()" class="text-xs font-medium text-slate-500 hover:text-emerald-700 underline">
                    Masuk sebagai Admin dengan Password
                </button>
            </div>
        @endif
    </div>
</div>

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
        shape: 'rectangular',
        text: 'signin_with',
        logo_alignment: 'left',
        width: Math.min(360, container.offsetWidth || 340)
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
@endsection
