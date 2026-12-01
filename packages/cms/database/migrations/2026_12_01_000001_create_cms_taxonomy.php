<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_terms', static function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 16);
            $table->string('name', 60);
            $table->string('slug', 72);
            $table->timestamps();
            $table->unique(['kind', 'slug']);
        });

        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->constrained('cms_terms')->nullOnDelete();
        });

        Schema::create('cms_post_tags', static function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('term_id')->constrained('cms_terms')->cascadeOnDelete();
            $table->primary(['post_id', 'term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_post_tags');
        Schema::table('cms_posts', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
        Schema::dropIfExists('cms_terms');
    }
};
