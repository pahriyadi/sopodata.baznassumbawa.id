<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_dokumens', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lembaga', 150)->default('BADAN AMIL ZAKAT NASIONAL (BAZNAS)');
            $table->string('nama_daerah', 150)->default('KABUPATEN SUMBAWA');
            $table->string('alamat_kop', 255)->nullable();
            $table->string('kontak_kop', 255)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('nama_ketua', 150)->default('Ketua BAZNAS Kab. Sumbawa');
            $table->string('jabatan_penandatangan', 150)->default('Ketua BAZNAS Kabupaten Sumbawa');
            $table->string('kota_surat', 100)->default('Sumbawa Besar');
            $table->timestamps();
        });

        Schema::table('rumah_singgahs', function (Blueprint $table) {
            $table->enum('status_penghuni', ['Pasien', 'Pendamping'])->default('Pendamping')->after('no_hp_penghuni');
            $table->string('nomor_kamar', 30)->nullable()->after('rumah_sakit_rujukan');
        });

        Schema::table('lembar_disposisis', function (Blueprint $table) {
            $table->string('instruksi_harap', 150)->nullable()->after('sifat_disposisi');
            $table->text('catatan_ketua')->nullable()->after('isi_disposisi');
            $table->text('catatan_waka')->nullable()->after('catatan_ketua');
            $table->string('lama_menempati', 100)->nullable()->after('catatan_waka');
        });
    }

    public function down(): void
    {
        Schema::table('lembar_disposisis', function (Blueprint $table) {
            $table->dropColumn(['instruksi_harap', 'catatan_ketua', 'catatan_waka', 'lama_menempati']);
        });

        Schema::table('rumah_singgahs', function (Blueprint $table) {
            $table->dropColumn(['status_penghuni', 'nomor_kamar']);
        });

        Schema::dropIfExists('pengaturan_dokumens');
    }
};
