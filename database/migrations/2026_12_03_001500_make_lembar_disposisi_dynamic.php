<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_permohonans', function (Blueprint $table) {
            $table->string('judul_disposisi', 150)->nullable()->after('nama_jenis');
        });

        Schema::table('lembar_disposisis', function (Blueprint $table) {
            $table->string('judul_disposisi', 150)->nullable()->after('permohonan_id');
        });

        Schema::table('pengaturan_dokumens', function (Blueprint $table) {
            $table->text('opsi_instruksi_disposisi')->nullable()->after('kota_surat');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_dokumens', function (Blueprint $table) {
            $table->dropColumn('opsi_instruksi_disposisi');
        });

        Schema::table('lembar_disposisis', function (Blueprint $table) {
            $table->dropColumn('judul_disposisi');
        });

        Schema::table('jenis_permohonans', function (Blueprint $table) {
            $table->dropColumn('judul_disposisi');
        });
    }
};
