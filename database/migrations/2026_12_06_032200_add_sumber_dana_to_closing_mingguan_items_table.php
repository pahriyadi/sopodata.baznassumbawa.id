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
            $table->string('sumber_dana', 30)->default('zakat')->after('nominal_cair');
        });

        DB::statement('ALTER TABLE closing_mingguan_items MODIFY jenis_dana VARCHAR(50) NULL');

        DB::table('closing_mingguan_items')
            ->whereNotIn('jenis_dana', ['zakat_maal', 'zakat_fitrah'])
            ->whereNotNull('jenis_dana')
            ->update(['sumber_dana' => 'infak_sedekah']);
    }

    public function down(): void
    {
        DB::statement("UPDATE closing_mingguan_items SET jenis_dana = 'zakat_maal' WHERE jenis_dana IS NULL");
        DB::statement("ALTER TABLE closing_mingguan_items MODIFY jenis_dana VARCHAR(50) NOT NULL DEFAULT 'zakat_maal'");

        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->dropColumn('sumber_dana');
        });
    }
};
