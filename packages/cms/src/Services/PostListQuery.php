<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PostListQuery
{
    /**
     * 分页查询内容列表
     *
     * @param array{
     *     search?: string|null,
     *     status?: string|null,
     *     type?: string|null,
     *     category_id?: int|string|null,
     *     tag_id?: int|string|null
     * } $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Post::query()
            ->select([
                'id',
                'user_id',
                'category_id',
                'title',
                'slug',
                'type',
                'status',
                'published_at',
                'is_pinned',
                'lock_version',
                'created_at',
            ])
            ->with(['author:id,name', 'category:id,name', 'tags:id,name']);

        $rawSearch = $filters['search'] ?? null;
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        $query->when($search !== '', static function ($q) use ($search): void {
            $q->where(static function ($inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            });
        });

        $rawStatus = $filters['status'] ?? null;
        $status = is_string($rawStatus) ? PostStatus::tryFrom($rawStatus)?->value : null;
        $query->when($status !== null, static fn($q) => $q->where('status', $status));

        $rawType = $filters['type'] ?? null;
        $type = is_string($rawType) ? PostType::tryFrom($rawType)?->value : null;
        $query->when($type !== null, static fn($q) => $q->where('type', $type));

        $query->when($filters['category_id'] ?? null, static fn($q, $id) => $q->where('category_id', $id));
        $query->when($filters['tag_id'] ?? null, static fn(
            $q,
            $id,
        ) => $q->whereHas('tags', static fn($tags) => $tags->whereKey($id)));

        return $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->appends($filters);
    }

    /**
     * 获取全站内容统计指标（单次聚合查询，避免 Blade 额外多次 count()）
     *
     * @return array{
     *     total: int,
     *     published: int,
     *     draft: int,
     *     pages: int
     * }
     */
    public function getStatistics(): array
    {
        $raw = Post::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published', [PostStatus::PUBLISHED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as draft', [PostStatus::DRAFT->value])
            ->selectRaw('SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as pages', [PostType::PAGE->value])
            ->first();

        return [
            'total' => (int) ($raw->total ?? 0),
            'published' => (int) ($raw->published ?? 0),
            'draft' => (int) ($raw->draft ?? 0),
            'pages' => (int) ($raw->pages ?? 0),
        ];
    }
}
