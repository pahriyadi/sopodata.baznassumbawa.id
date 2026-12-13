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
        Schema::table('referensi_pegawais', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->unique()->after('jabatan');
        });

        DB::table('referensi_pegawais')
            ->whereNull('qr_token')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('referensi_pegawais')
                        ->where('id', $row->id)
                        ->update(['qr_token' => Str::random(32)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('referensi_pegawais', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
