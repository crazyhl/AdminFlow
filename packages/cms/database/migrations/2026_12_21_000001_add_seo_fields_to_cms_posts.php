<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->string('seo_title', 120)->nullable()->after('summary');
            $table->string('seo_description', 250)->nullable()->after('seo_title');
        });
    }

    public function down(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->dropColumn(['seo_title', 'seo_description']);
        });
    }
};
