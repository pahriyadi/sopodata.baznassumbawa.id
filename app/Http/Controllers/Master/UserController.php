<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\User;
use App\Support\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with(['jabatan', 'roles'])->orderBy('name')->get();
        $jabatans = Jabatan::orderBy('urutan_hierarki')->get();
        $roles = Role::orderByRaw("CASE WHEN name = 'Super Admin' THEN 0 ELSE 1 END")->orderBy('name')->get();
        $menuGroups = RoleAccess::MENU_GROUPS;
        $matrix = RoleAccess::getMatrix();

        return view('master.users.index', compact('users', 'jabatans', 'roles', 'menuGroups', 'matrix'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'jabatan_id' => ['nullable', 'exists:jabatans,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'jabatan_id' => $validated['jabatan_id'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
            'is_active' => true,
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'jabatan_id' => ['nullable', 'exists:jabatans,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'exists:roles,name'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'jabatan_id' => $validated['jabatan_id'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->syncRoles([$validated['role']]);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun yang sedang login.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status aktif pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang login.');
        }
        if ($user->permohonans()->exists()) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat transaksi. Silakan nonaktifkan akun saja.');
        }
        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:roles,name'],
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::create(['name' => trim($validated['name']), 'guard_name' => 'web']);

        return back()->with('success', "Role \"{$validated['name']}\" berhasil ditambahkan. Silakan centang hak aksesnya di matriks RBAC.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['Super Admin', 'Admin'], true)) {
            return back()->with('error', 'Role sistem utama tidak boleh dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role tidak dapat dihapus karena masih digunakan oleh pengguna.');
        }

        $role->delete();
        RoleAccess::flushCache();

        return back()->with('success', "Role \"{$role->name}\" berhasil dihapus.");
    }

    public function updatePermissions(Request $request): RedirectResponse
    {
        $permissions = $request->input('permissions', []);
        $validMenuKeys = RoleAccess::allMenuKeys();
        $roles = Role::all();
        $now = now();

        DB::transaction(function () use ($roles, $permissions, $validMenuKeys, $now) {
            foreach ($roles as $role) {
                if ($role->name === 'Super Admin') {
                    continue;
                }

                DB::table('role_menu_permissions')->where('role_id', $role->id)->delete();

                $checkedKeys = array_keys((array) ($permissions[$role->id] ?? []));
                $rows = [];
                foreach ($checkedKeys as $menuKey) {
                    if (in_array($menuKey, $validMenuKeys, true)) {
                        $rows[] = [
                            'role_id' => $role->id,
                            'menu_key' => $menuKey,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (! empty($rows)) {
                    DB::table('role_menu_permissions')->insert($rows);
                }
            }
        });

        RoleAccess::flushCache();

        return back()->with('success', 'Matriks hak akses (RBAC) berhasil disimpan dan langsung berlaku.');
    }
}
