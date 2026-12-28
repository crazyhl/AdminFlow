<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\HugoImportService;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class HugoImportMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_images_are_imported_and_replaced_while_remote_images_are_kept(): void
    {
        $root = storage_path('framework/testing/hugo-media-' . uniqid());
        File::ensureDirectoryExists($root . '/content/posts/images');
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);
        File::put($root . '/content/posts/images/pic.png', $png);
        File::put($root . '/content/posts/media.md', <<<'MD'
            ---
            title: 图片文章
            date: 2024-01-01T00:00:00+08:00
            slug: media-article
            ---
            ![本地](images/pic.png)

            ![远程](https://example.com/remote.png)

            ```html
            <img src="images/code-only.png">
            ```

            ```
            ![代码里的图片](images/pic.png)
            ```
            MD);
        Storage::fake('local');

        try {
            $author = User::query()->create([
                'name' => 'Importer',
                'email' => 'media-import@example.com',
                'password' => 'SecretPass2026',
                'role' => Role::SUPER_ADMIN,
                'is_admin' => true,
                'is_active' => true,
            ]);

            $dry = app(HugoImportService::class)->run($root, ImportBatch::MODE_DRY_RUN);
            $this->assertSame(1, $dry->stats['media']);
            $this->assertSame(0, MediaImage::query()->count());

            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);
            $post = Post::query()->where('source_id', 'posts/media.md')->sole();
            $media = MediaImage::query()->sole();

            $this->assertDatabaseHas('cms_post_media', ['post_id' => $post->id, 'media_id' => $media->id]);
            $this->assertSame(1, $batch->stats['media']);
            $this->assertSame(1, MediaImage::query()->count());
            $this->assertStringContainsString('/media/' . $media->id, $post->body_markdown);
            $this->assertStringContainsString('https://example.com/remote.png', $post->body_markdown);
            $this->assertStringContainsString('/media/' . $media->id, (string) $post->body_html);
        } finally {
            File::deleteDirectory($root);
        }
    }
}
