<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_media', static function (Blueprint $table): void {
            $table->char('sha256', 64)->nullable()->unique();
            $table->char('legacy_sha256', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('cms_media', static function (Blueprint $table): void {
            $table->dropUnique(['sha256']);
            $table->dropIndex(['legacy_sha256']);
            $table->dropColumn(['sha256', 'legacy_sha256']);
        });
    }
};
