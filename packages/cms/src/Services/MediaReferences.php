<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\Post;
use Illuminate\Support\Facades\DB;

final class MediaReferences
{
    /**
     * 同一篇文章的封面、原图、缩略图仅计一次。
     * @param iterable<MediaImage> $images
     * @return array<string, int>
     */
    public function referenceCounts(iterable $images): array
    {
        $counts = [];
        foreach ($images as $image) {
            $counts[$image->id] = 0;
        }
        if ($counts === []) {
            return [];
        }

        $rows = DB::table('cms_post_media')
            ->whereIn('media_id', array_keys($counts))
            ->selectRaw('media_id, COUNT(*) AS total')
            ->groupBy('media_id')
            ->get();
        foreach ($rows as $row) {
            $counts[$row->media_id] = (int) $row->total;
        }

        return $counts;
    }

    /** 调用方在文章写入事务中同步，迁移时对存量文章复用同一解析规则。 */
    public function sync(Post $post): void
    {
        DB::table('cms_post_media')->where('post_id', $post->id)->delete();
        $this->index($post);
    }

    /** 仅用于新文章及首次回填。 */
    public function index(Post $post): void
    {
        $ids = [];
        if ($post->cover_media_id !== null) {
            $ids[$post->cover_media_id] = true;
        }

        preg_match_all('/<(?:img\b[^>]*?\ssrc|a\b[^>]*?\shref)="([^"]+)"/i', $post->body_html ?? '', $matches);
        foreach ([$post->cover_image_url, ...$matches[1]] as $url) {
            $path = parse_url(html_entity_decode($url ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'), PHP_URL_PATH);
            if (
                is_string($path)
                && preg_match(
                    '~/media/([a-f0-9-]{36})(?:\.(?:jpe?g|png|webp)|/thumbnail(?:\.webp)?)?$~iD',
                    $path,
                    $parts,
                )
            ) {
                $ids[strtolower($parts[1])] = true;
            }
        }

        if ($ids === []) {
            return;
        }
        $media = MediaImage::query()->whereKey(array_keys($ids))->sharedLock()->pluck('id');
        DB::table('cms_post_media')->insert(
            $media->map(static fn(string $id): array => [
                'post_id' => $post->id,
                'media_id' => $id,
            ])->all(),
        );
    }
}
