<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kecamatans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kecamatan', 20)->unique();
            $table->string('nama_kecamatan', 100);
            $table->timestamps();
        });

        Schema::create('desas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kecamatan_id')->constrained('kecamatans')->cascadeOnDelete();
            $table->string('kode_desa', 20)->nullable();
            $table->string('nama_desa', 100);
            $table->timestamps();

            $table->index(['kecamatan_id', 'nama_desa']);
        });

        Schema::create('asnafs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_asnaf', 20)->unique();
            $table->string('nama_asnaf', 50);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('program_bantuans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_program', 20)->unique();
            $table->string('nama_program', 100);
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referensi_dokumens', function (Blueprint $table) {
            $table->id();
            $table->string('kode_dokumen', 30)->unique();
            $table->string('nama_dokumen', 150);
            $table->string('keterangan', 255)->nullable();
            $table->boolean('is_wajib_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_permohonans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_bantuan_id')->constrained('program_bantuans')->restrictOnDelete();
            $table->string('kode_jenis', 30)->unique();
            $table->string('nama_jenis', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jenis_permohonan_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_permohonan_id')->constrained('jenis_permohonans')->cascadeOnDelete();
            $table->foreignId('referensi_dokumen_id')->constrained('referensi_dokumens')->cascadeOnDelete();
            $table->boolean('is_wajib')->default(true);
            $table->timestamps();

            $table->unique(['jenis_permohonan_id', 'referensi_dokumen_id'], 'jp_dokumen_unique');
        });

        Schema::create('status_berkas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_status', 30)->unique();
            $table->string('nama_status', 100);
            $table->integer('urutan')->default(1);
            $table->string('warna_badge', 30)->default('slate');
            $table->string('keterangan_publik', 255);
            $table->boolean('is_final')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_berkas');
        Schema::dropIfExists('jenis_permohonan_dokumen');
        Schema::dropIfExists('jenis_permohonans');
        Schema::dropIfExists('referensi_dokumens');
        Schema::dropIfExists('program_bantuans');
        Schema::dropIfExists('asnafs');
        Schema::dropIfExists('desas');
        Schema::dropIfExists('kecamatans');
    }
};
