<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_permohonans', function (Blueprint $table) {
            $table->boolean('butuh_rekomendasi_eksternal')->default(false)->after('nama_jenis');
            $table->boolean('butuh_rumah_singgah')->default(false)->after('butuh_rekomendasi_eksternal');
        });

        Schema::table('surat_rekomendasis', function (Blueprint $table) {
            $table->string('jenis_rekomendasi', 60)->default('Internal Penyaluran')->after('tanggal_rekomendasi');
            $table->string('tujuan_instansi', 150)->nullable()->after('jenis_rekomendasi');
        });

        Schema::create('rumah_singgahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->unique()->constrained('permohonans')->cascadeOnDelete();
            $table->string('nomor_formulir', 100)->unique();
            $table->string('nama_penghuni', 150);
            $table->char('nik_penghuni', 16)->nullable();
            $table->string('no_hp_penghuni', 20)->nullable();
            $table->string('hubungan_dengan_pasien', 100)->default('Pendamping Pasien');
            $table->string('rumah_sakit_rujukan', 150)->nullable();
            $table->date('tanggal_masuk');
            $table->date('tanggal_keluar_rencana');
            $table->date('tanggal_perpanjangan_sd')->nullable();
            $table->text('alasan_perpanjangan')->nullable();
            $table->enum('status_hunian', ['Aktif', 'Diperpanjang', 'Selesai'])->default('Aktif');
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rumah_singgahs');

        Schema::table('surat_rekomendasis', function (Blueprint $table) {
            $table->dropColumn(['jenis_rekomendasi', 'tujuan_instansi']);
        });

        Schema::table('jenis_permohonans', function (Blueprint $table) {
            $table->dropColumn(['butuh_rekomendasi_eksternal', 'butuh_rumah_singgah']);
        });
    }
};
