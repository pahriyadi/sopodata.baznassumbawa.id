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
        Schema::table('sppds', function (Blueprint $table) {
            $table->string('route_token', 64)->nullable()->unique()->after('id');
            $table->decimal('nominal_pegawai', 15, 2)->default(0)->after('pegawai_jabatan');
        });

        // Backfill route_token for existing SPPD records
        DB::table('sppds')
            ->whereNull('route_token')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('sppds')
                        ->where('id', $row->id)
                        ->update(['route_token' => Str::random(40)]);
                }
            });

        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->foreignId('sppd_id')
                ->nullable()
                ->after('pengajuan_dana_amil_id')
                ->constrained('sppds')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sppd_id');
        });

        Schema::table('sppds', function (Blueprint $table) {
            $table->dropUnique(['route_token']);
            $table->dropColumn(['route_token', 'nominal_pegawai']);
        });
    }
};
