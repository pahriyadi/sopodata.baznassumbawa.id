@extends('layouts.app')

@section('title', 'Profil Saya — SopoData')
@section('header', 'Profil Pengguna')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <!-- Kartu Identitas & Foto Profil -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center">
        <div class="mx-auto relative h-28 w-28 overflow-hidden rounded-full border-4 border-emerald-100 bg-emerald-50 flex items-center justify-center shadow-sm">
            @if ($user->avatar_url)
                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-full w-full object-cover">
            @else
                <span class="text-3xl font-bold text-[#005331]">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
            @endif
        </div>

        <h2 class="mt-4 text-base font-bold text-slate-900">{{ $user->name }}</h2>
        <div class="text-xs text-slate-500">{{ '@' . $user->username }}</div>

        <div class="mt-3 flex flex-wrap justify-center gap-1.5">
            @foreach ($user->roles as $role)
                <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-[11px] font-semibold text-[#005331]">{{ $role->name }}</span>
            @endforeach
        </div>

        <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-left text-xs">
            <div class="flex justify-between">
                <span class="text-slate-500">Jabatan</span>
                <span class="font-semibold text-slate-800">{{ $user->jabatan?->nama_jabatan ?? '-' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Email</span>
                <span class="font-semibold text-slate-800">{{ $user->email }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">No. HP / WA</span>
                <span class="font-semibold text-slate-800">{{ $user->no_hp ?: '-' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Status Akun</span>
                <span class="font-semibold text-[#00812E]">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        </div>

        @if ($user->avatar_path)
            <form method="POST" action="{{ route('profile.avatar.remove') }}" class="mt-4" onsubmit="return confirm('Hapus foto profil saat ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                    Hapus Foto Profil
                </button>
            </form>
        @endif
    </div>

    <!-- Form Update Profil & Ganti Foto / Password -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2">
        <h3 class="mb-4 text-sm font-bold text-slate-900">Perbarui Data &amp; Foto Profil</h3>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-semibold text-slate-700">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Username</label>
                    <input type="text" value="{{ $user->username }}" readonly class="mt-1 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Email *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="08..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700">Ganti Foto Profil (JPG/PNG/WEBP, maks. 2 MB)</label>
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs file:mr-3 file:rounded-md file:border-0 file:bg-[#00812E] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-[#005331]">
            </div>

            <div class="border-t border-slate-200 pt-4">
                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Ubah Password (Opsional)</h4>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block font-semibold text-slate-700">Password Saat Ini</label>
                        <input type="password" name="current_password" placeholder="Kosongkan jika tidak ubah" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Password Baru</label>
                        <input type="password" name="new_password" placeholder="Min. 6 karakter" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirmation" placeholder="Ulangi password baru" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
