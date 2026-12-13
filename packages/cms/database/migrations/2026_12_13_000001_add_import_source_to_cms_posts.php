<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->string('source_id', 191)->nullable()->after('lock_version')->unique();
            $table->char('source_hash', 64)->nullable()->after('source_id');
            $table->char('imported_hash', 64)->nullable()->after('source_hash');
            $table->timestamp('source_modified_at')->nullable()->after('imported_hash');
        });
    }

    public function down(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->dropUnique(['source_id']);
            $table->dropColumn(['source_id', 'source_hash', 'imported_hash', 'source_modified_at']);
        });
    }
};
