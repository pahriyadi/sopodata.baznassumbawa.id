<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kantor', 150)->default('Kantor BAZNAS Kabupaten Sumbawa');
            $table->decimal('latitude', 10, 7)->default(-8.4932000);
            $table->decimal('longitude', 10, 7)->default(117.4202000);
            $table->unsignedInteger('radius_meter')->default(100);
            $table->string('jam_masuk', 5)->default('08:00');
            $table->string('jam_pulang', 5)->default('16:00');
            $table->string('qr_secret_token', 64);
            $table->timestamps();
        });

        DB::table('presensi_settings')->insert([
            'nama_kantor' => 'Kantor BAZNAS Kabupaten Sumbawa',
            'latitude' => -8.4932000,
            'longitude' => 117.4202000,
            'radius_meter' => 100,
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'qr_secret_token' => Str::random(32),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('presensis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referensi_pegawai_id')->nullable()->constrained('referensi_pegawais')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pegawai', 150);
            $table->string('jabatan', 150)->nullable();
            $table->date('tanggal')->index();
            $table->string('jenis', 20); // masuk | pulang
            $table->timestamp('waktu_presensi');
            $table->string('status_kehadiran', 30); // Hadir | Terlambat | Pulang
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('jarak_meter');
            $table->unsignedInteger('akurasi_meter')->nullable();
            $table->string('qr_token_used', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['referensi_pegawai_id', 'tanggal', 'jenis']);
        });

        // Seed RBAC permission for 'presensi' menu
        if (Schema::hasTable('role_menu_permissions')) {
            $roles = Role::whereIn('name', ['Super Admin', 'Admin', 'Admin Layanan', 'Pimpinan', 'Bidang Administrasi'])->get();
            $now = now();
            $rows = [];
            foreach ($roles as $r) {
                $rows[] = [
                    'role_id' => $r->id,
                    'menu_key' => 'presensi',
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
            DB::table('role_menu_permissions')->where('menu_key', 'presensi')->delete();
        }
        Schema::dropIfExists('presensis');
        Schema::dropIfExists('presensi_settings');
    }
};
