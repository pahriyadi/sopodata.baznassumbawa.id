<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daftar_penyaluran_kolektifs', function (Blueprint $table) {
            $table->boolean('tampilkan_nominal')->default(true)->after('tinggi_baris');
        });
    }

    public function down(): void
    {
        Schema::table('daftar_penyaluran_kolektifs', function (Blueprint $table) {
            $table->dropColumn('tampilkan_nominal');
        });
    }
};
