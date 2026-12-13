<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->string('site_logo_path', 255)->nullable()->after('footer_text');
            $table->string('site_favicon_path', 255)->nullable()->after('site_logo_path');
            $table->string('seo_meta_title', 150)->nullable()->after('google_client_id');
            $table->text('seo_meta_description')->nullable()->after('seo_meta_title');
            $table->string('seo_meta_keywords', 255)->nullable()->after('seo_meta_description');
            $table->string('seo_og_image_path', 255)->nullable()->after('seo_meta_keywords');
            $table->boolean('seo_robots_index')->default(true)->after('seo_og_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn([
                'site_logo_path',
                'site_favicon_path',
                'seo_meta_title',
                'seo_meta_description',
                'seo_meta_keywords',
                'seo_og_image_path',
                'seo_robots_index',
            ]);
        });
    }
};
