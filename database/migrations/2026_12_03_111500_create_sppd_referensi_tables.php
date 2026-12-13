<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referensi_pegawais', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jabatan', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referensi_tujuan_sppds', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['tempat_tujuan', 'maksud_tujuan'])->index();
            $table->text('uraian');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('referensi_pegawais')->insert([
            ['nama' => 'Syukri Rahmat, S.Ag., M.M.Inov', 'jabatan' => 'Ketua BAZNAS Kab. Sumbawa', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'M. Lutfi Makki, S.Pd.,M. Si', 'jabatan' => 'Wakil Ketua IV', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Indah Setia Ningsih, A.Ma.PDSD', 'jabatan' => 'Wakil Ketua III', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Zulfa Azizah, A.Md', 'jabatan' => 'Kabid P2-ASMU', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'Riky Anggara, S.Kom', 'jabatan' => 'Bid. Adm, Sdm dan Umum', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('referensi_tujuan_sppds')->insert([
            ['jenis' => 'tempat_tujuan', 'uraian' => 'Kec. Alas', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'tempat_tujuan', 'uraian' => 'Kec. Sumbawa', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'tempat_tujuan', 'uraian' => 'Kec. Unter Iwes', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'tempat_tujuan', 'uraian' => 'Mataram (BAZNAS Prov. NTB)', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'maksud_tujuan', 'uraian' => 'Dalam rangka mengantar surat laporan pengumpulan dan penyaluran ZIS untuk dibacakan oleh ketua pengurus DKM Kecamatan/Kelurahan/Desa se Kab. Sumbawa', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['jenis' => 'maksud_tujuan', 'uraian' => 'Melaksanakan survey dan verifikasi lapangan calon mustahik BAZNAS Kabupaten Sumbawa', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_tujuan_sppds');
        Schema::dropIfExists('referensi_pegawais');
    }
};
