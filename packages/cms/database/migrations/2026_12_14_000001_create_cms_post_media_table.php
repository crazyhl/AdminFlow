<?php

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\MediaReferences;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_post_media', static function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignUuid('media_id')->constrained('cms_media')->cascadeOnDelete();
            $table->primary(['post_id', 'media_id']);
            $table->index('media_id');
        });

        $this->backfill();
    }

    public function backfill(): void
    {
        $references = new MediaReferences();
        Post::query()
            ->select('id')
            ->chunkById(100, static function ($posts) use ($references): void {
                DB::transaction(static function () use ($posts, $references): void {
                    $batch = Post::query()
                        ->whereKey($posts->modelKeys())
                        ->lockForUpdate()
                        ->get(['id', 'body_html', 'cover_image_url', 'cover_media_id']);
                    foreach ($batch as $post) {
                        $references->index($post);
                    }
                });
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_post_media');
    }
};
