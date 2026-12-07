<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_media', static function (Blueprint $table): void {
            $table->string('storage_disk')->default('local');
        });
    }

    public function down(): void
    {
        Schema::table('cms_media', static function (Blueprint $table): void {
            $table->dropColumn('storage_disk');
        });
    }
};
