<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\Post;

final class MediaReferences
{
    /**
     * 查询当前列表页图片在正文和封面中的引用。以文章为单位计数，兼容绝对链接与相对链接。
     *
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

        $ids = array_keys($counts);
        $posts = Post::query()
            ->select(['id', 'body_html', 'cover_image_url', 'cover_media_id'])
            ->where(static function ($query) use ($ids): void {
                foreach ($ids as $id) {
                    $query->orWhere('body_html', 'like', "%{$id}%")->orWhere('cover_image_url', 'like', "%{$id}%");
                }
                $query->orWhereIn('cover_media_id', $ids);
            })
            ->lazyById();

        foreach ($posts as $post) {
            preg_match_all('/<(?:img\b[^>]*?\ssrc|a\b[^>]*?\shref)="([^"]+)"/i', $post->body_html ?? '', $matches);
            $seen = [];
            $coverMediaId = $post->cover_media_id;
            if (is_string($coverMediaId) && isset($counts[$coverMediaId])) {
                ++$counts[$coverMediaId];
                $seen[$coverMediaId] = true;
            }
            foreach ([$post->cover_image_url, ...$matches[1]] as $url) {
                $path = parse_url(html_entity_decode($url ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'), PHP_URL_PATH);
                if (!is_string($path) || !preg_match('~/media/([a-f0-9-]{36})(?:/thumbnail)?$~iD', $path, $parts)) {
                    continue;
                }

                $id = $parts[1];
                if (isset($counts[$id]) && !isset($seen[$id])) {
                    ++$counts[$id];
                    $seen[$id] = true;
                }
            }
        }

        return $counts;
    }
}
