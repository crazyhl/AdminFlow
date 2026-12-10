<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_site_settings', static function (Blueprint $table): void {
            $table->string('frontend_theme', 20)->default('profile')->after('seo_description');
        });

        DB::table('cms_site_settings')->update(['frontend_theme' => 'profile']);
    }

    public function down(): void
    {
        Schema::table('cms_site_settings', static function (Blueprint $table): void {
            $table->dropColumn('frontend_theme');
        });
    }
};
