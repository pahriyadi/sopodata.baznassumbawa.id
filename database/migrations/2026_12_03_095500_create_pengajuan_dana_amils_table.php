<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_dana_amils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat', 80)->unique();
            $table->date('tanggal_surat')->index();
            $table->string('lampiran', 100)->nullable();
            $table->string('kepada_yth', 150)->default('Ketua BAZNAS Kab. Sumbawa');
            $table->string('perihal', 200);
            $table->text('paragraf_pembuka');
            $table->string('kalimat_rincian', 255)->default('Adapun rincian kebutuhan pengeluaran dana amil sebagai berikut :');
            $table->json('daftar_kebutuhan');
            $table->text('paragraf_penutup');
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->string('mengetahui_jabatan', 100)->default('Wakil Ketua IV');
            $table->string('mengetahui_nama', 150)->default('M. Lutfi Makki, S.Pd.,M. Si');
            $table->string('pengaju_jabatan', 100)->default('Kabid P2-ASMU');
            $table->string('pengaju_nama', 150)->default('Zulfa Azizah, A.Md');
            $table->enum('status_pengajuan', ['Diajukan', 'Disetujui', 'Ditolak', 'Dicairkan'])->default('Diajukan')->index();
            $table->text('catatan_ketua')->nullable();
            $table->date('tanggal_persetujuan')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_dana_amils');
    }
};
