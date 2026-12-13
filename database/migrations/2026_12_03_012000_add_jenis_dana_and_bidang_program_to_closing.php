<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->string('jenis_dana', 50)->default('zakat_maal')->after('nominal_cair');
            $table->boolean('is_dana_titipan')->default(false)->after('jenis_dana');
        });

        Schema::table('program_bantuans', function (Blueprint $table) {
            $table->string('bidang_program', 100)->nullable()->after('nama_program');
        });

        $mapping = [
            'PD' => 'Bidang Kemanusiaan',
            'SH' => 'Bidang Kesehatan',
            'CR' => 'Bidang Pendidikan',
            'MK' => 'Bidang Ekonomi',
            'TQ' => 'Bidang Dakwah-Advokasi',
        ];

        foreach ($mapping as $kode => $bidang) {
            DB::table('program_bantuans')
                ->where('kode_program', $kode)
                ->update(['bidang_program' => $bidang]);
        }
    }

    public function down(): void
    {
        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->dropColumn(['jenis_dana', 'is_dana_titipan']);
        });

        Schema::table('program_bantuans', function (Blueprint $table) {
            $table->dropColumn('bidang_program');
        });
    }
};
