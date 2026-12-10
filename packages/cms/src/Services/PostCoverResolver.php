<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\Post;

final class PostCoverResolver
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function createAttributes(array $data): array
    {
        $mediaId = self::nullable($data['cover_media_id'] ?? null);

        return [
            'cover_image_url' => $mediaId === null ? self::nullable($data['cover_image_url'] ?? null) : null,
            'cover_media_id' => $mediaId,
            'cover_focus_x' => self::focus($data['cover_focus_x'] ?? null),
            'cover_focus_y' => self::focus($data['cover_focus_y'] ?? null),
            'cover_alt' => self::nullable($data['cover_alt'] ?? null),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function applyUpdates(Post $post, array $data): void
    {
        if ((bool) ($data['remove_cover'] ?? false)) {
            self::clear($post);
            return;
        }

        self::applyMedia($post, $data);
        self::applyFocus($post, $data);
        self::applyAlt($post, $data);
    }

    /** @param array<string, mixed> $data */
    private static function applyMedia(Post $post, array $data): void
    {
        if (!array_key_exists('cover_media_id', $data)) {
            if (array_key_exists('cover_image_url', $data)) {
                $post->cover_image_url = self::nullable($data['cover_image_url']);
            }
            return;
        }

        $mediaId = self::nullable($data['cover_media_id']);
        if ($mediaId === null) {
            return;
        }

        $post->cover_media_id = $mediaId;
        $post->cover_image_url = null;
    }

    /** @param array<string, mixed> $data */
    private static function applyFocus(Post $post, array $data): void
    {
        if (array_key_exists('cover_focus_x', $data)) {
            $post->cover_focus_x = self::focus($data['cover_focus_x']);
        }

        if (array_key_exists('cover_focus_y', $data)) {
            $post->cover_focus_y = self::focus($data['cover_focus_y']);
        }
    }

    /** @param array<string, mixed> $data */
    private static function applyAlt(Post $post, array $data): void
    {
        if (array_key_exists('cover_alt', $data)) {
            $post->cover_alt = self::nullable($data['cover_alt']);
        }
    }

    private static function clear(Post $post): void
    {
        $post->cover_media_id = null;
        $post->cover_image_url = null;
        $post->cover_focus_x = 50;
        $post->cover_focus_y = 50;
        $post->cover_alt = null;
    }

    private static function focus(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 50;
        }

        return max(0, min(100, (int) $value));
    }

    private static function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
