<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_site_settings', static function (Blueprint $table): void {
            $table->string('icp_number', 64)->nullable()->after('seo_description');
        });
    }

    public function down(): void
    {
        Schema::table('cms_site_settings', static function (Blueprint $table): void {
            $table->dropColumn('icp_number');
        });
    }
};
