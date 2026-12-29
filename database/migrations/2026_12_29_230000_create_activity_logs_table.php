<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 150)->nullable();
            $table->string('user_role', 120)->nullable();
            $table->string('event', 40)->index(); // LOGIN, LOGIN_GOOGLE, LOGOUT, CREATE, UPDATE, DELETE, SETTINGS
            $table->string('module', 80)->index();
            $table->string('description', 500);
            $table->string('http_method', 10)->nullable();
            $table->string('url', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        if (Schema::hasTable('role_menu_permissions')) {
            $roles = Role::whereIn('name', ['Super Admin', 'Admin', 'Pimpinan'])->get();
            $now = now();
            $rows = [];
            foreach ($roles as $r) {
                $rows[] = [
                    'role_id' => $r->id,
                    'menu_key' => 'audit-log',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (! empty($rows)) {
                DB::table('role_menu_permissions')->insertOrIgnore($rows);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('role_menu_permissions')) {
            DB::table('role_menu_permissions')->where('menu_key', 'audit-log')->delete();
        }
        Schema::dropIfExists('activity_logs');
    }
};
