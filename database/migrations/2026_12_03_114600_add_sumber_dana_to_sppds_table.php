<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppds', function (Blueprint $table) {
            $table->enum('sumber_dana', ['AMIL', 'APBD'])->default('AMIL')->after('nomor_sppd')->index();
        });
    }

    public function down(): void
    {
        Schema::table('sppds', function (Blueprint $table) {
            $table->dropColumn('sumber_dana');
        });
    }
};
