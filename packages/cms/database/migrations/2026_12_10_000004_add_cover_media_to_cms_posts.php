<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table
                ->foreignUuid('cover_media_id')
                ->nullable()
                ->after('cover_image_url')
                ->constrained('cms_media')
                ->nullOnDelete();
            $table->unsignedTinyInteger('cover_focus_x')->default(50)->after('cover_media_id');
            $table->unsignedTinyInteger('cover_focus_y')->default(50)->after('cover_focus_x');
            $table->string('cover_alt', 255)->nullable()->after('cover_focus_y');
        });
    }

    public function down(): void
    {
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cover_media_id');
            $table->dropColumn(['cover_focus_x', 'cover_focus_y', 'cover_alt']);
        });
    }
};
