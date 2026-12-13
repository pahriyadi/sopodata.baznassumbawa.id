<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->string('kode_calon', 30)->nullable()->unique()->after('kode_mustahik');
            $table->enum('status_kepesertaan', ['calon', 'resmi'])->default('calon')->after('asnaf_id')->index();
            $table->date('tanggal_resmi')->nullable()->after('status_kepesertaan');
            $table->string('kode_mustahik', 30)->nullable()->change();
        });

        Schema::create('rapat_plenos', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pleno', 50)->unique();
            $table->date('tanggal_pleno')->index();
            $table->string('judul_rapat', 150);
            $table->foreignId('pimpinan_rapat_id')->constrained('users')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->enum('status_rapat', ['Draft', 'Selesai'])->default('Draft');
            $table->timestamps();
        });

        Schema::create('keputusan_plenos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapat_pleno_id')->constrained('rapat_plenos')->cascadeOnDelete();
            $table->foreignId('permohonan_id')->constrained('permohonans')->cascadeOnDelete();
            $table->enum('keputusan', ['Disetujui', 'Pending', 'Ditolak']);
            $table->decimal('nominal_disetujui', 15, 2)->default(0);
            $table->string('bentuk_bantuan', 100)->default('Uang Tunai');
            $table->text('catatan_pleno')->nullable();
            $table->foreignId('diputuskan_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['permohonan_id', 'keputusan']);
        });

        Schema::create('closing_mingguans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_closing', 50)->unique();
            $table->date('tanggal_closing')->index();
            $table->date('periode_awal');
            $table->date('periode_akhir');
            $table->foreignId('bendahara_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->integer('jumlah_berkas')->default(0);
            $table->enum('status_closing', ['Draft', 'Dicairkan'])->default('Draft');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('closing_mingguan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('closing_mingguan_id')->constrained('closing_mingguans')->cascadeOnDelete();
            $table->foreignId('permohonan_id')->unique()->constrained('permohonans')->restrictOnDelete();
            $table->foreignId('keputusan_pleno_id')->constrained('keputusan_plenos')->restrictOnDelete();
            $table->decimal('nominal_cair', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closing_mingguan_items');
        Schema::dropIfExists('closing_mingguans');
        Schema::dropIfExists('keputusan_plenos');
        Schema::dropIfExists('rapat_plenos');

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropColumn(['kode_calon', 'status_kepesertaan', 'tanggal_resmi']);
        });
    }
};
