<?php

namespace AdminFlow\CMS\Support;

use AdminFlow\CMS\Models\Post;

final class HugoPostFingerprint
{
    public static function hash(Post $post): string
    {
        $tagIds = $post
            ->tags()
            ->pluck('cms_terms.id')
            ->map(static fn(mixed $id): int => (int) $id)
            ->sort()
            ->values()
            ->all();

        $data = [
            'title' => $post->title,
            'slug' => $post->slug,
            'summary' => $post->summary,
            'body_markdown' => $post->body_markdown,
            'type' => $post->type->value,
            'status' => $post->status->value,
            'published_at' => $post->published_at?->utc()->format('Y-m-d H:i:s'),
            'category_id' => $post->category_id,
            'tag_ids' => $tagIds,
            'cover_image_url' => $post->cover_image_url,
            'cover_media_id' => $post->cover_media_id,
        ];

        return hash('sha256', (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
