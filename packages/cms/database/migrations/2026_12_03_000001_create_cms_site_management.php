<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_site_settings', static function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('site_name', 80)->default('AdminFlow');
            $table->string('site_description', 200)->nullable();
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 250)->nullable();
        });

        DB::table('cms_site_settings')->insert(['id' => 1]);

        Schema::create('cms_navigation_items', static function (Blueprint $table): void {
            $table->id();
            $table->string('label', 60);
            $table->foreignId('post_id')->nullable()->constrained('cms_posts')->nullOnDelete();
            $table->string('external_url', 500)->nullable();
            $table->unsignedInteger('position')->index();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_navigation_items');
        Schema::dropIfExists('cms_site_settings');
    }
};
