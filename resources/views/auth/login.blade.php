@extends('layouts.guest')

@section('title', 'Login Petugas — SopoData BAZNAS Sumbawa')

@section('content')
<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-14">
    <div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-700 text-lg font-bold text-white">
                SD
            </div>
            <h1 class="text-xl font-bold text-slate-900">Masuk ke SopoData</h1>
            <p class="mt-1 text-xs text-slate-500">Sistem Informasi Manajemen BAZNAS Kabupaten Sumbawa</p>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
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

        <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
            <div class="font-semibold text-slate-800 mb-1">Akun Awal (Seeder):</div>
            <div>Username: <code class="font-mono text-emerald-800">admin</code> / <code class="font-mono text-emerald-800">layanan</code> / <code class="font-mono text-emerald-800">pimpinan</code> / <code class="font-mono text-emerald-800">penyaluran</code></div>
            <div>Password: <code class="font-mono text-emerald-800">password</code></div>
        </div>
    </div>
</div>
@endsection
