<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\Post;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class PostSlugService
{
    /**
     * 生成并保证内容 Slug 唯一性
     */
    public function generate(string $title, ?string $providedSlug = null, ?int $ignoreId = null): string
    {
        $candidate = trim((string) $providedSlug);
        if ($candidate === '') {
            $slugified = Str::slug($title);
            $candidate = $slugified !== '' ? $slugified : (string) Str::uuid();
        }

        $candidate = Str::substr($candidate, 0, 255);
        $query = Post::query()->when($ignoreId !== null, static fn($q) => $q->where('id', '!=', $ignoreId));
        if (!(clone $query)->where('slug', $candidate)->exists()) {
            return $candidate;
        }

        // 仅冲突时批量检查。按数据库排序规则比较，保留最小可用后缀。
        for ($start = 1;; $start += 32) {
            $batch = [];
            for ($i = $start; $i < ($start + 32); ++$i) {
                $suffix = "-{$i}";
                $base = Str::substr($candidate, 0, 255 - strlen($suffix));
                $trimmed = rtrim($base, '-');
                $batch[] = ($trimmed !== '' ? $trimmed : $base) . $suffix;
            }

            $positions = (clone $query)
                ->whereIn('slug', $batch)
                ->selectRaw('FIELD(slug, ' . implode(',', array_fill(0, count($batch), '?')) . ') AS position', $batch)
                ->pluck('position')
                ->all();
            foreach ($batch as $index => $slug) {
                if (!in_array($index + 1, $positions, true)) {
                    return $slug;
                }
            }
        }
    }

    /**
     * 判定是否由 Slug 唯一约束冲突导致的数据库异常
     */
    public function isUniqueViolation(QueryException $e): bool
    {
        $message = $e->getMessage();
        $errorCode = (int) ($e->errorInfo[1] ?? 0);

        $isUniqueError =
            $errorCode === 1062
            || str_contains($message, 'Duplicate entry')
            || str_contains($message, 'UNIQUE constraint failed')
            || str_contains($message, 'unique constraint')
            || str_contains($message, 'duplicate key');

        if (!$isUniqueError) {
            return false;
        }

        // 必须核对是否针对 slug 字段或 cms_posts_slug_unique 唯一索引，避免 SQL 中的字段名引起误判
        if (str_contains($message, 'cms_posts_slug_unique') || str_contains($message, 'cms_posts.slug')) {
            return true;
        }

        return (bool) preg_match('/(?:for key|constraint) [^\n;]*slug/i', $message);
    }
}
