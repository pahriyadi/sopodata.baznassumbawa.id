<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mustahiks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_mustahik', 30)->unique();
            $table->char('nik', 16)->unique();
            $table->char('no_kk', 16)->nullable()->index();
            $table->string('nama_lengkap', 150)->index();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat');
            $table->foreignId('desa_id')->constrained('desas')->restrictOnDelete();
            $table->foreignId('asnaf_id')->nullable()->constrained('asnafs')->nullOnDelete();
            $table->string('pekerjaan', 100)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pemohons', function (Blueprint $table) {
            $table->id();
            $table->char('nik', 16)->nullable()->index();
            $table->string('nama_lengkap', 150)->index();
            $table->string('no_hp', 20);
            $table->text('alamat')->nullable();
            $table->foreignId('desa_id')->nullable()->constrained('desas')->nullOnDelete();
            $table->string('hubungan_mustahik', 50)->default('Diri Sendiri');
            $table->string('nama_lembaga', 150)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('permohonans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_registrasi', 50)->unique();
            $table->string('kode_tracking', 20)->unique();
            $table->date('tanggal_pengajuan')->index();
            $table->foreignId('pemohon_id')->constrained('pemohons')->restrictOnDelete();
            $table->foreignId('mustahik_id')->constrained('mustahiks')->restrictOnDelete();
            $table->foreignId('jenis_permohonan_id')->constrained('jenis_permohonans')->restrictOnDelete();
            $table->foreignId('program_bantuan_id')->constrained('program_bantuans')->restrictOnDelete();
            $table->string('perihal', 255);
            $table->foreignId('status_berkas_id')->constrained('status_berkas')->restrictOnDelete();
            $table->foreignId('admin_registrasi_id')->constrained('users')->restrictOnDelete();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status_berkas_id', 'tanggal_pengajuan']);
        });

        Schema::create('lampiran_permohonans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonans')->cascadeOnDelete();
            $table->foreignId('referensi_dokumen_id')->nullable()->constrained('referensi_dokumens')->nullOnDelete();
            $table->string('nama_dokumen', 150);
            $table->string('file_path', 255)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tracking_berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonans')->cascadeOnDelete();
            $table->foreignId('status_berkas_id')->constrained('status_berkas')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('keterangan')->nullable();
            $table->boolean('tampil_ke_publik')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['permohonan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracking_berkas');
        Schema::dropIfExists('lampiran_permohonans');
        Schema::dropIfExists('permohonans');
        Schema::dropIfExists('pemohons');
        Schema::dropIfExists('mustahiks');
    }
};
