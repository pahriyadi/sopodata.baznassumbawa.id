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
        Schema::table('berita_acara_kegiatans', function (Blueprint $table) {
            $table->string('route_token', 64)->nullable()->unique()->after('id');
        });

        DB::table('berita_acara_kegiatans')
            ->whereNull('route_token')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('berita_acara_kegiatans')
                        ->where('id', $row->id)
                        ->update(['route_token' => Str::random(40)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('berita_acara_kegiatans', function (Blueprint $table) {
            $table->dropUnique(['route_token']);
            $table->dropColumn('route_token');
        });
    }
};
