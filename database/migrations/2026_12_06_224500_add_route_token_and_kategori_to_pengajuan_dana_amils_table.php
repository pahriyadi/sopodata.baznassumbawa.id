<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_dana_amils', function (Blueprint $table) {
            $table->string('route_token', 64)->nullable()->unique()->after('id');
            $table->string('kategori_pengeluaran', 120)->nullable()->after('perihal');
        });

        DB::table('pengajuan_dana_amils')->whereNull('route_token')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                DB::table('pengajuan_dana_amils')
                    ->where('id', $row->id)
                    ->update(['route_token' => Str::random(40)]);
            }
        });

        Schema::create('kategori_pengeluaran_amils', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            'Operasional Kendaraan Dinas Roda Empat (R4)',
            'Operasional Kendaraan Dinas Roda Dua (R2)',
            'Pengadaan Alat Tulis Kantor (ATK) & Kertas',
            'Pemeliharaan Perangkat IT & Peralatan Kantor',
            'Konsumsi Rapat & Jamuan Tamu Kedinasan',
            'Beban Listrik, Air, Telepon & Internet Kantor',
            'Belanja Cetak, Penggandaan & Dokumentasi',
            'Perjalanan Dinas & Transportasi Tugas',
            'Kebersihan, Rumah Tangga & Perlengkapan Kantor',
            'Belanja Operasional Amil Lainnya',
        ];

        foreach ($defaults as $nama) {
            DB::table('kategori_pengeluaran_amils')->insert([
                'nama_kategori' => $nama,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_pengeluaran_amils');

        Schema::table('pengajuan_dana_amils', function (Blueprint $table) {
            $table->dropUnique(['route_token']);
            $table->dropColumn(['route_token', 'kategori_pengeluaran']);
        });
    }
};
