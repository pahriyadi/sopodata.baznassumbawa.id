<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            $table->timestamp('delete_unlocked_at')->nullable()->after('edit_unlock_reason');
            $table->foreignId('delete_unlocked_by')->nullable()->after('delete_unlocked_at')->constrained('users')->nullOnDelete();
            $table->string('delete_unlock_reason', 255)->nullable()->after('delete_unlocked_by');
        });
    }

    public function down(): void
    {
        Schema::table('permohonans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delete_unlocked_by');
            $table->dropColumn(['delete_unlocked_at', 'delete_unlock_reason']);
        });
    }
};
