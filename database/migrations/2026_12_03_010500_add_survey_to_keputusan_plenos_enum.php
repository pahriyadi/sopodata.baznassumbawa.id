<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE keputusan_plenos MODIFY COLUMN keputusan ENUM('Disetujui', 'Pending', 'Ditolak', 'Survey') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE keputusan_plenos MODIFY COLUMN keputusan ENUM('Disetujui', 'Pending', 'Ditolak') NOT NULL");
    }
};
