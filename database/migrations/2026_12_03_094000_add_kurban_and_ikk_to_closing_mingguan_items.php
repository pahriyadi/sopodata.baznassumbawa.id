<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->string('sifat_penyaluran', 30)->default('pendistribusian')->after('is_dana_titipan');
            $table->string('program_prioritas_ikk', 50)->nullable()->after('sifat_penyaluran');
            $table->string('jenis_hewan_kurban', 30)->nullable()->after('program_prioritas_ikk');
            $table->unsignedInteger('jumlah_ekor_kurban')->default(0)->after('jenis_hewan_kurban');
        });
    }

    public function down(): void
    {
        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->dropColumn([
                'sifat_penyaluran',
                'program_prioritas_ikk',
                'jenis_hewan_kurban',
                'jumlah_ekor_kurban',
            ]);
        });
    }
};
