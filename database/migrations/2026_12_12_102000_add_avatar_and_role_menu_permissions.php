<?php

use App\Support\RoleAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path', 255)->nullable()->after('no_hp');
        });

        Schema::create('role_menu_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('menu_key', 80);
            $table->timestamps();
            $table->unique(['role_id', 'menu_key']);
        });

        // Pre-populate matrix from RoleAccess::MENU_ROLES
        $roles = Role::all()->keyBy('name');
        $now = now();
        $rows = [];

        foreach (RoleAccess::MENU_ROLES as $menuKey => $roleNames) {
            foreach ($roleNames as $roleName) {
                $role = $roles->get($roleName);
                if ($role) {
                    $rows[] = [
                        'role_id' => $role->id,
                        'menu_key' => $menuKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if (! empty($rows)) {
            DB::table('role_menu_permissions')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_menu_permissions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });
    }
};
