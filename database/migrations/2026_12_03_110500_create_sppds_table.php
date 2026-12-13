<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sppds', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat_tugas', 80)->unique();
            $table->string('nomor_sppd', 80)->unique();
            $table->date('tanggal_dikeluarkan')->index();
            $table->string('tempat_dikeluarkan', 100)->default('Sumbawa Besar');
            $table->string('pejabat_nama', 150)->default('Syukri Rahmat, S.Ag., M.M.Inov');
            $table->string('pejabat_jabatan', 150)->default('Ketua BAZNAS Kab. Sumbawa');
            $table->string('pegawai_nama', 150);
            $table->string('pegawai_jabatan', 150);
            $table->text('maksud_perjalanan');
            $table->string('alat_angkut', 100)->default('Darat');
            $table->string('tempat_berangkat', 150)->default('Sumbawa Besar');
            $table->string('tempat_tujuan', 150);
            $table->date('tanggal_berangkat');
            $table->date('tanggal_kembali');
            $table->unsignedInteger('lama_hari')->default(1);
            $table->json('pengikut')->nullable();
            $table->string('pembebanan_anggaran', 150);
            $table->decimal('biaya_perjalanan', 15, 2)->default(0);
            $table->text('keterangan_lain')->nullable();
            $table->enum('status_sppd', ['Draft', 'Disetujui', 'Selesai'])->default('Draft')->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sppds');
    }
};
