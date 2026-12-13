<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_permohonans', function (Blueprint $table) {
            $table->string('diagnosa_sakit', 150)->nullable()->after('isi_ringkas');
            $table->string('tindakan_perawatan', 150)->nullable()->after('diagnosa_sakit');
            $table->string('rumah_sakit', 150)->nullable()->after('tindakan_perawatan');
            $table->string('lokasi_usaha', 200)->nullable()->after('rumah_sakit');
        });
    }

    public function down(): void
    {
        Schema::table('surat_permohonans', function (Blueprint $table) {
            $table->dropColumn(['diagnosa_sakit', 'tindakan_perawatan', 'rumah_sakit', 'lokasi_usaha']);
        });
    }
};
