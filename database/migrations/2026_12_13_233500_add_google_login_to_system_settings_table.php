<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->boolean('google_login_enabled')->default(false)->after('closing_buka_darurat');
            $table->string('google_login_mode', 30)->default('both')->after('google_login_enabled');
            $table->string('google_client_id', 255)->nullable()->after('google_login_mode');
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn(['google_login_enabled', 'google_login_mode', 'google_client_id']);
        });
    }
};
