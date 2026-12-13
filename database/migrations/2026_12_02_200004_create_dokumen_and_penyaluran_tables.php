<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_permohonans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->unique()->constrained('permohonans')->cascadeOnDelete();
            $table->string('nomor_surat', 100)->nullable();
            $table->date('tanggal_surat');
            $table->string('asal_surat', 150)->nullable();
            $table->string('perihal', 255);
            $table->text('isi_ringkas')->nullable();
            $table->string('file_scan_path', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('lembar_disposisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonans')->cascadeOnDelete();
            $table->string('nomor_agenda', 100)->nullable();
            $table->date('tanggal_disposisi');
            $table->foreignId('dari_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kepada_jabatan_id')->nullable()->constrained('jabatans')->nullOnDelete();
            $table->foreignId('kepada_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('sifat_disposisi', ['Biasa', 'Segera', 'Sangat Segera', 'Rahasia'])->default('Biasa');
            $table->text('isi_disposisi');
            $table->text('catatan_tindak_lanjut')->nullable();
            $table->string('status_disposisi', 50)->default('Menunggu');
            $table->timestamps();
        });

        Schema::create('surat_rekomendasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->unique()->constrained('permohonans')->cascadeOnDelete();
            $table->string('nomor_rekomendasi', 100)->unique();
            $table->date('tanggal_rekomendasi');
            $table->decimal('nominal_disetujui', 15, 2)->nullable();
            $table->string('bentuk_bantuan', 100)->default('Uang Tunai');
            $table->text('isi_rekomendasi');
            $table->foreignId('penandatangan_id')->constrained('users')->restrictOnDelete();
            $table->enum('status_persetujuan', ['Draft', 'Disetujui', 'Ditolak'])->default('Draft');
            $table->timestamps();
        });

        Schema::create('penyalurans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_penyaluran', 50)->unique();
            $table->foreignId('permohonan_id')->unique()->constrained('permohonans')->restrictOnDelete();
            $table->foreignId('surat_rekomendasi_id')->nullable()->constrained('surat_rekomendasis')->nullOnDelete();
            $table->foreignId('mustahik_id')->constrained('mustahiks')->restrictOnDelete();
            $table->foreignId('program_bantuan_id')->constrained('program_bantuans')->restrictOnDelete();
            $table->foreignId('asnaf_id')->constrained('asnafs')->restrictOnDelete();
            $table->date('tanggal_penyaluran')->index();
            $table->decimal('nominal_disalurkan', 15, 2)->default(0);
            $table->enum('metode_penyaluran', ['Tunai', 'Transfer', 'Barang'])->default('Tunai');
            $table->string('nama_penerima_aktual', 150);
            $table->foreignId('petugas_penyalur_id')->constrained('users')->restrictOnDelete();
            $table->string('nomor_berita_acara', 100)->nullable();
            $table->string('bukti_foto_path', 255)->nullable();
            $table->enum('status_penyaluran', ['Terjadwal', 'Disalurkan', 'Selesai'])->default('Terjadwal');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penyalurans');
        Schema::dropIfExists('surat_rekomendasis');
        Schema::dropIfExists('lembar_disposisis');
        Schema::dropIfExists('surat_permohonans');
    }
};
