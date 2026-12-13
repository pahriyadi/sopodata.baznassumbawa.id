<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jabatans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_jabatan', 20)->unique();
            $table->string('nama_jabatan', 100);
            $table->integer('urutan_hierarki')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->foreignId('jabatan_id')->nullable()->after('password')->constrained('jabatans')->nullOnDelete();
            $table->string('no_hp', 20)->nullable()->after('jabatan_id');
            $table->boolean('is_active')->default(true)->after('no_hp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['jabatan_id']);
            $table->dropColumn(['username', 'jabatan_id', 'no_hp', 'is_active']);
        });
        Schema::dropIfExists('jabatans');
    }
};
