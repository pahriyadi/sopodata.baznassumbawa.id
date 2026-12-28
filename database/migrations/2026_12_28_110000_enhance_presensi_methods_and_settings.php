<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->string('jam_masuk_terlambat', 5)->nullable()->after('jam_masuk');
            $table->boolean('allow_qr_scan')->default(true)->after('qr_secret_token');
            $table->boolean('allow_gps_self')->default(true)->after('allow_qr_scan');
            $table->boolean('allow_kiosk_mode')->default(true)->after('allow_gps_self');
        });

        Schema::table('presensis', function (Blueprint $table) {
            $table->string('metode', 30)->default('qr_idcard')->after('status_kehadiran');
        });
    }

    public function down(): void
    {
        Schema::table('presensis', function (Blueprint $table) {
            $table->dropColumn('metode');
        });

        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->dropColumn([
                'jam_masuk_terlambat',
                'allow_qr_scan',
                'allow_gps_self',
                'allow_kiosk_mode',
            ]);
        });
    }
};
