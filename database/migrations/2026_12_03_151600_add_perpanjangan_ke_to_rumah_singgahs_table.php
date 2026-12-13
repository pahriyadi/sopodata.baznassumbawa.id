<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rumah_singgahs', function (Blueprint $table) {
            $table->unsignedInteger('perpanjangan_ke')->nullable()->after('alasan_perpanjangan');
        });
    }

    public function down(): void
    {
        Schema::table('rumah_singgahs', function (Blueprint $table) {
            $table->dropColumn('perpanjangan_ke');
        });
    }
};
