<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mustahiks', function (Blueprint $table) {
            $table->string('tipe_mustahik', 20)->default('perorangan')->after('kode_mustahik')->index();
            $table->string('kategori_lembaga', 60)->nullable()->after('tipe_mustahik');
        });

        DB::statement('ALTER TABLE mustahiks MODIFY nik CHAR(16) NULL');
        DB::statement('ALTER TABLE mustahiks MODIFY jenis_kelamin VARCHAR(1) NULL');
    }

    public function down(): void
    {
        DB::statement("UPDATE mustahiks SET nik = CONCAT('TEMP', LPAD(id, 12, '0')) WHERE nik IS NULL");
        DB::statement("UPDATE mustahiks SET jenis_kelamin = 'L' WHERE jenis_kelamin IS NULL");
        DB::statement('ALTER TABLE mustahiks MODIFY nik CHAR(16) NOT NULL');
        DB::statement("ALTER TABLE mustahiks MODIFY jenis_kelamin ENUM('L','P') NOT NULL");

        Schema::table('mustahiks', function (Blueprint $table) {
            $table->dropIndex(['tipe_mustahik']);
            $table->dropColumn(['tipe_mustahik', 'kategori_lembaga']);
        });
    }
};
