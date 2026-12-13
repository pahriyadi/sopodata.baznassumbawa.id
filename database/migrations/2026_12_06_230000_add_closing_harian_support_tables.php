<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('closing_mingguans', function (Blueprint $table) {
            $table->string('jenis_closing', 20)->default('mingguan')->after('kode_closing')->index();
        });

        DB::statement('ALTER TABLE closing_mingguan_items MODIFY permohonan_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE closing_mingguan_items MODIFY keputusan_pleno_id BIGINT UNSIGNED NULL');

        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->foreignId('pengajuan_dana_amil_id')->nullable()->after('keputusan_pleno_id')->constrained('pengajuan_dana_amils')->nullOnDelete();
            $table->string('keterangan_item', 255)->nullable()->after('nominal_cair');
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->boolean('is_jalur_harian')->default(false)->after('delete_unlock_reason')->index();
            $table->decimal('jalur_harian_nominal', 15, 2)->nullable()->after('is_jalur_harian');
            $table->string('jalur_harian_alasan', 255)->nullable()->after('jalur_harian_nominal');
            $table->foreignId('jalur_harian_by')->nullable()->after('jalur_harian_alasan')->constrained('users')->nullOnDelete();
            $table->timestamp('jalur_harian_at')->nullable()->after('jalur_harian_by');
        });
    }

    public function down(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jalur_harian_by');
            $table->dropIndex(['is_jalur_harian']);
            $table->dropColumn([
                'is_jalur_harian',
                'jalur_harian_nominal',
                'jalur_harian_alasan',
                'jalur_harian_at',
            ]);
        });

        Schema::table('closing_mingguan_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pengajuan_dana_amil_id');
            $table->dropColumn('keterangan_item');
        });

        Schema::table('closing_mingguans', function (Blueprint $table) {
            $table->dropIndex(['jenis_closing']);
            $table->dropColumn('jenis_closing');
        });
    }
};
