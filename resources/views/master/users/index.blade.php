@extends('layouts.app')

@section('title', 'Pengguna & Hak Akses — SopoData')
@section('header', 'Manajemen Pengguna & Hak Akses (RBAC)')

@section('content')
<div x-data="{ tab: 'users', createDrawer: false, editUser: null }" class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <!-- Tab Switcher -->
        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 text-xs font-semibold">
            <button type="button" @click="tab = 'users'"
                :class="tab === 'users' ? 'bg-[#00812E] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                <i data-lucide="users" class="h-4 w-4"></i>
                <span>Data Pengguna (CRUD)</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="tab === 'users' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $users->count() }}</span>
            </button>
            <button type="button" @click="tab = 'rbac'"
                :class="tab === 'rbac' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'"
                class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 transition">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                <span>Matriks Hak Akses (RBAC)</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="tab === 'rbac' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">{{ $roles->count() }} Role</span>
            </button>
        </div>

        <button type="button" x-show="tab === 'users'" @click="createDrawer = true" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-4 py-2 text-xs font-semibold text-white hover:bg-[#005331]">
            <i data-lucide="user-plus" class="h-4 w-4"></i>
            Tambah Pengguna Baru
        </button>
    </div>

    <!-- TAB 1: CRUD PENGGUNA (Full Width Table + Right Drawer Forms) -->
    <div x-show="tab === 'users'" class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-bold text-slate-900">Daftar Pengguna Sistem</h2>
        <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-slate-500">
                        <tr>
                            <th class="py-2 pr-3">Nama &amp; Username</th>
                            <th class="py-2 pr-3">Jabatan</th>
                            <th class="py-2 pr-3">Role</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($users as $u)
                            @php
                                $userPayload = [
                                    'id' => $u->id,
                                    'update_url' => route('master.users.update', $u),
                                    'name' => $u->name,
                                    'username' => $u->username,
                                    'email' => $u->email,
                                    'no_hp' => $u->no_hp ?? '',
                                    'jabatan_id' => $u->jabatan_id ?? '',
                                    'role' => $u->roles->first()?->name ?? '',
                                ];
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-8 w-8 shrink-0 overflow-hidden rounded-full bg-emerald-100 flex items-center justify-center text-xs font-bold text-[#005331]">
                                            @if ($u->avatar_url)
                                                <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="h-full w-full object-cover">
                                            @else
                                                {{ strtoupper(substr($u->name, 0, 1)) }}
                                            @endif
                                        </div>
                                        <div>
                                            <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $u->username }} &bull; {{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-2.5 pr-3">{{ $u->jabatan->nama_jabatan ?? '-' }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-emerald-700">{{ $u->roles->pluck('name')->implode(', ') }}</td>
                                <td class="py-2.5 pr-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" @click="editUser = @js($userPayload)" title="Edit Pengguna" class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-1.5 text-slate-700 hover:bg-slate-100">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </button>
                                        <form method="POST" action="{{ route('master.users.toggle', $u) }}" class="inline" onsubmit="return confirm('Yakin ingin mengubah status aktif pengguna ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white p-1.5 text-slate-700 hover:bg-slate-100">
                                                <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                            </button>
                                        </form>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('master.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna {{ $u->name }} secara permanen?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Pengguna" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-700 hover:bg-rose-100">
                                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
        </div>
    </div>

    <!-- Right Drawer: Tambah Pengguna Baru -->
    <x-right-drawer show="createDrawer" title="Tambah Pengguna Baru" subtitle="Buat akun petugas / staf dan tentukan role aksesnya" max-width="max-w-md">
        <form method="POST" action="{{ route('master.users.store') }}" onsubmit="return confirm('Yakin ingin menambahkan pengguna baru ini?')" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700">Nama Lengkap *</label>
                <input type="text" name="name" placeholder="Nama Lengkap" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Username *</label>
                <input type="text" name="username" placeholder="Username (tanpa spasi)" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Email *</label>
                <input type="email" name="email" placeholder="Email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Password *</label>
                <input type="password" name="password" placeholder="Min. 6 karakter" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">No. HP (Opsional)</label>
                <input type="text" name="no_hp" placeholder="08..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Jabatan</label>
                <select name="jabatan_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <option value="">-- Pilih Jabatan --</option>
                    @foreach ($jabatans as $j)
                        <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700">Role Hak Akses *</label>
                <select name="role" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                    @foreach ($roles as $r)
                        <option value="{{ $r->name }}">{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                <button type="button" @click="createDrawer = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Pengguna</button>
            </div>
        </form>
    </x-right-drawer>

    <!-- TAB 2: MATRIKS HAK AKSES (RBAC) -->
    <div x-show="tab === 'rbac'" style="display:none;" class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Kelola Role &amp; Matriks Hak Akses (RBAC)</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Centang menu yang boleh diakses oleh setiap Role. Perubahan langsung berlaku di sidebar dan proteksi URL.</p>
                </div>
                <form method="POST" action="{{ route('master.users.roles.store') }}" class="flex items-center gap-2 text-xs">
                    @csrf
                    <input type="text" name="name" placeholder="Nama Role baru..." required class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah Role
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('master.users.permissions.update') }}" class="mt-4">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-slate-700">
                                <th class="sticky left-0 z-10 bg-slate-50 px-3 py-2.5 min-w-[230px] border-r border-slate-200">Menu / Modul</th>
                                @foreach ($roles as $r)
                                    <th class="px-3 py-2.5 text-center min-w-[120px] border-r border-slate-100">
                                        <div class="font-bold text-slate-900">{{ $r->name }}</div>
                                        @if ($r->name === 'Super Admin')
                                            <span class="text-[10px] font-normal text-emerald-700">(Akses Penuh)</span>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($menuGroups as $groupName => $items)
                                <tr class="bg-slate-100/70">
                                    <td colspan="{{ 1 + $roles->count() }}" class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                        {{ $groupName }}
                                    </td>
                                </tr>
                                @foreach ($items as $menuKey => $menuLabel)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="sticky left-0 z-10 bg-white px-3 py-2 font-medium text-slate-800 border-r border-slate-200">
                                            {{ $menuLabel }}
                                        </td>
                                        @foreach ($roles as $r)
                                            <td class="px-3 py-2 text-center border-r border-slate-100">
                                                @if ($r->name === 'Super Admin')
                                                    <input type="checkbox" checked disabled class="h-4 w-4 rounded border-slate-300 text-[#00812E] opacity-70 cursor-not-allowed">
                                                @else
                                                    <input type="checkbox"
                                                        name="permissions[{{ $r->id }}][{{ $menuKey }}]"
                                                        value="1"
                                                        @checked(! empty($matrix[$r->id][$menuKey]))
                                                        class="h-4 w-4 rounded border-slate-300 text-[#00812E] focus:ring-[#00812E] cursor-pointer">
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                        <span>Hapus role kustom:</span>
                        @foreach ($roles as $r)
                            @if (! in_array($r->name, ['Super Admin', 'Admin'], true))
                                <button type="button"
                                    onclick="if(confirm('Hapus role {{ $r->name }}?')) document.getElementById('del-role-{{ $r->id }}').submit()"
                                    class="inline-flex items-center gap-1 rounded border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700 hover:bg-rose-100">
                                    {{ $r->name }} &times;
                                </button>
                            @endif
                        @endforeach
                    </div>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#00812E] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#005331]">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Matriks Hak Akses (RBAC)
                    </button>
                </div>
            </form>

            @foreach ($roles as $r)
                @if (! in_array($r->name, ['Super Admin', 'Admin'], true))
                    <form id="del-role-{{ $r->id }}" method="POST" action="{{ route('master.users.roles.destroy', $r) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach
        </div>
    </div>

    <!-- Right Drawer: Edit Pengguna -->
    <x-right-drawer show="editUser" title="Edit Data Pengguna" max-width="max-w-md">
        <x-slot:headerExtra>
            <p class="mt-0.5 text-[11px] text-slate-500" x-text="editUser ? (editUser.name + ' (' + editUser.username + ')') : ''"></p>
        </x-slot:headerExtra>
        <form method="POST" :action="editUser?.update_url" class="space-y-4 text-xs" x-show="editUser">
            @csrf
            @method('PUT')
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Nama Lengkap *</label>
                    <input type="text" name="name" x-model="editUser.name" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Username *</label>
                    <input type="text" name="username" x-model="editUser.username" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">No. HP</label>
                    <input type="text" name="no_hp" x-model="editUser.no_hp" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Email *</label>
                    <input type="email" name="email" x-model="editUser.email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Jabatan</label>
                    <select name="jabatan_id" x-model="editUser.jabatan_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jabatans as $j)
                            <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700">Role Hak Akses *</label>
                    <select name="role" x-model="editUser.role" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        @foreach ($roles as $r)
                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700">Password Baru (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                <button type="button" @click="editUser = null" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-[#00812E] px-4 py-2 font-semibold text-white hover:bg-[#005331]">Simpan Perubahan</button>
            </div>
        </form>
    </x-right-drawer>
</div>
@endsection
