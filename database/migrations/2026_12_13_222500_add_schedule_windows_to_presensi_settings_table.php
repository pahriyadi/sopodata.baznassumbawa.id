<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->string('jam_masuk_mulai', 5)->default('07:30')->after('radius_meter');
            $table->string('jam_pulang_akhir', 5)->default('18:00')->after('jam_pulang');
        });

        DB::table('presensi_settings')->update([
            'jam_masuk_mulai' => '07:30',
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'jam_pulang_akhir' => '18:00',
        ]);
    }

    public function down(): void
    {
        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->dropColumn(['jam_masuk_mulai', 'jam_pulang_akhir']);
        });
    }
};
