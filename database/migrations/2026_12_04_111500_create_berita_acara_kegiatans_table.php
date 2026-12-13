<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita_acara_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_berita_acara', 80)->unique();
            $table->string('jenis_kegiatan', 100)->default('Rapat');
            $table->string('nama_kegiatan', 255);
            $table->date('tanggal_kegiatan')->index();
            $table->string('waktu_kegiatan', 80)->nullable();
            $table->string('tempat_kegiatan', 200);
            $table->string('peserta_kegiatan', 255)->nullable();
            $table->text('uraian_kegiatan');
            $table->string('penandatangan_1_jabatan', 120)->default('Pelaksana / Notulen');
            $table->string('penandatangan_1_nama', 150);
            $table->string('penandatangan_2_jabatan', 120)->default('Ketua BAZNAS Kab. Sumbawa');
            $table->string('penandatangan_2_nama', 150);
            $table->json('lampiran_fotos')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_acara_kegiatans');
    }
};
