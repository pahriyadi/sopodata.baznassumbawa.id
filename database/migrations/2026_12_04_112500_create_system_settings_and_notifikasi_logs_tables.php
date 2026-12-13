<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name', 100)->default('SopoData');
            $table->string('app_subtitle', 150)->default('BAZNAS Kab. Sumbawa');
            $table->string('app_version', 30)->default('v2.4.0');
            $table->string('header_color', 20)->default('#005331');
            $table->string('footer_text', 255)->default('SopoData — Sistem Operasional Data & Penyaluran BAZNAS Kabupaten Sumbawa');
            $table->boolean('notifikasi_aktif')->default(true);
            $table->string('webhook_url', 255)->nullable();
            $table->string('whatsapp_gateway_url', 255)->nullable();
            $table->string('whatsapp_api_token', 255)->nullable();
            $table->string('api_secret_key', 100)->nullable();
            $table->boolean('notif_registrasi')->default(true);
            $table->boolean('notif_pleno')->default(true);
            $table->boolean('notif_closing')->default(true);
            $table->boolean('notif_dana_amil')->default(true);
            $table->boolean('notif_sppd')->default(true);
            $table->timestamps();
        });

        Schema::create('notifikasi_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60)->index();
            $table->string('title', 180);
            $table->text('message');
            $table->string('channel', 40)->default('in_app');
            $table->string('recipient', 100)->nullable();
            $table->string('url', 255)->nullable();
            $table->enum('status', ['queued', 'sent', 'failed'])->default('sent')->index();
            $table->text('response_body')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();
        });

        DB::table('system_settings')->insert([
            'app_name' => 'SopoData',
            'app_subtitle' => 'BAZNAS Kab. Sumbawa',
            'app_version' => 'v2.4.0',
            'header_color' => '#005331',
            'footer_text' => 'SopoData — Sistem Operasional Data & Penyaluran BAZNAS Kabupaten Sumbawa',
            'notifikasi_aktif' => true,
            'api_secret_key' => 'SOPO-'.strtoupper(Str::random(24)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_logs');
        Schema::dropIfExists('system_settings');
    }
};
