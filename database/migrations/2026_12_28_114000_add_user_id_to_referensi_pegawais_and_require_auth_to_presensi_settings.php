<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referensi_pegawais', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->boolean('require_auth')->default(true)->after('allow_kiosk_mode');
        });
    }

    public function down(): void
    {
        Schema::table('presensi_settings', function (Blueprint $table) {
            $table->dropColumn('require_auth');
        });

        Schema::table('referensi_pegawais', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
