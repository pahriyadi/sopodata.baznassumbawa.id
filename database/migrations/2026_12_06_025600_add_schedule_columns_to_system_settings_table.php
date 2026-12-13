<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('pleno_hari')->default(3)->after('notif_sppd');
            $table->boolean('pleno_buka_darurat')->default(false)->after('pleno_hari');
            $table->unsignedTinyInteger('closing_hari')->default(4)->after('pleno_buka_darurat');
            $table->string('closing_jam_mulai', 5)->default('08:00')->after('closing_hari');
            $table->boolean('closing_buka_darurat')->default(false)->after('closing_jam_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn([
                'pleno_hari',
                'pleno_buka_darurat',
                'closing_hari',
                'closing_jam_mulai',
                'closing_buka_darurat',
            ]);
        });
    }
};
