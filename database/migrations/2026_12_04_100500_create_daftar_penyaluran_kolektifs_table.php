<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_penyaluran_kolektifs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_daftar', 60)->unique();
            $table->string('judul_utama', 255);
            $table->string('sub_judul', 255)->nullable();
            $table->string('keterangan_tempat_tanggal', 150);
            $table->string('label_total', 100)->default('TOTAL KESELURUHAN');
            $table->json('kolom_headers');
            $table->json('data_baris');
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->unsignedInteger('jumlah_penerima')->default(0);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_penyaluran_kolektifs');
    }
};
