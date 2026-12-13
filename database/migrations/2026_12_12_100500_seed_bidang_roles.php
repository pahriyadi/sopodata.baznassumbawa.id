<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'Super Admin',
            'Admin',
            'Pimpinan',
            'Bidang Administrasi',
            'Bidang Penyaluran',
            'Bendahara Dana Amil',
            'Bendahara Dana APBD dan Bantuan',
        ];

        foreach ($roles as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }

    public function down(): void
    {
        // Keep roles intact on rollback to avoid breaking assigned users
    }
};
