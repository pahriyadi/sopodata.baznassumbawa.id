<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daftar_penyaluran_kolektifs', function (Blueprint $table) {
            $table->unsignedInteger('tinggi_baris')->default(22)->after('label_total');
        });
    }

    public function down(): void
    {
        Schema::table('daftar_penyaluran_kolektifs', function (Blueprint $table) {
            $table->dropColumn('tinggi_baris');
        });
    }
};
