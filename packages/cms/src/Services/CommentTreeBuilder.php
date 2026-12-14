<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CommentTreeBuilder
{
    private const PREVIEW_SIZE = 2;
    private const PREVIEW_DEPTH = 3;

    /** @return array{roots: LengthAwarePaginator<int, Comment>, tree: list<array<string, mixed>>} */
    public function thread(Post $post, int $perPage = 20): array
    {
        $roots = $this
            ->visible($post)
            ->whereNull('parent_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withPath(route('cms.comments.index', $post->slug));

        return ['roots' => $roots, 'tree' => $this->nodes($post, $roots->items(), 0)];
    }

    /** 只加载指定父评论的下一批直接回复。重新核对整条祖先链，避免审核后旧链接展示隐藏分支。
     * @return array<string, mixed>
     */
    public function replies(Post $post, int $parentId): array
    {
        $parent = $this->visible($post)->findOrFail($parentId);
        $path = DB::selectOne('WITH RECURSIVE ancestors AS (
                SELECT id, parent_id, 1 AS depth FROM cms_comments WHERE id = ? AND post_id = ? AND status IN (?, ?)
                UNION ALL
                SELECT c.id, c.parent_id, a.depth + 1 FROM cms_comments c JOIN ancestors a ON c.id = a.parent_id
                WHERE c.post_id = ? AND c.status IN (?, ?)
            ) SELECT depth FROM ancestors WHERE parent_id IS NULL', [
            $parentId,
            $post->id,
            CommentStatus::APPROVED->value,
            CommentStatus::DELETED->value,
            $post->id,
            CommentStatus::APPROVED->value,
            CommentStatus::DELETED->value,
        ]);
        abort_if($path === null, 404);

        $children = $this
            ->visible($post)
            ->where('parent_id', $parentId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->cursorPaginate(20);

        return [
            'post' => $post,
            'canComment' => $post->allow_comments,
            'tree' => $this->nodes($post, $children->items(), (int) $path->depth, $parent),
            'next' => $children->nextPageUrl(),
        ];
    }

    /** @return Builder<Comment> */
    private function visible(Post $post): Builder
    {
        return Comment::query()
            ->where('post_id', $post->id)
            ->whereIn('status', [CommentStatus::APPROVED, CommentStatus::DELETED]);
    }

    /**
     * 按层批量预览，额外读取一条判断是否需要展开，避免每个节点单独查询。
     * @param list<Comment> $comments
     * @return list<array<string, mixed>>
     */
    private function nodes(Post $post, array $comments, int $depth, ?Comment $parent = null): array
    {
        $level = new Comment()->newCollection($comments);
        $layers = [];
        for ($i = 0; $i <= self::PREVIEW_DEPTH && $level->isNotEmpty(); ++$i) {
            $size = $i === self::PREVIEW_DEPTH ? 0 : self::PREVIEW_SIZE;
            $level->load([
                'children' => static fn($query) => $query
                    ->where('post_id', $post->id)
                    ->whereIn('status', [CommentStatus::APPROVED, CommentStatus::DELETED])
                    ->limit($size + 1),
            ]);
            $next = [];
            foreach ($level as $item) {
                $children = $item->getRelation('children');
                $layers[$item->id] = [$children->take($size)->all(), $children->count() > $size];
                array_push($next, ...$layers[$item->id][0]);
            }
            $level = new Comment()->newCollection($next);
        }

        $build = static function (Comment $item, int $depth, ?Comment $parent) use (&$build, $layers, $post): array {
            [$children, $more] = $layers[$item->id];
            $next = null;
            if ($more) {
                $last = $children === [] ? null : $children[array_key_last($children)];
                $cursor = $last === null
                    ? null
                    : new \Illuminate\Pagination\Cursor([
                        'created_at' => $last->getRawOriginal('created_at'),
                        'id' => $last->id,
                    ]);
                $next = route('cms.comments.replies', [$post->slug, $item->id, 'cursor' => $cursor?->encode()]);
            }

            return [
                'comment' => $item,
                'can_reply' => $post->allow_comments && $item->status->isPublic(),
                'depth' => $depth,
                'display_depth' => min($depth, 3),
                'reply_to' => $depth >= 3 ? $parent?->displayName() : null,
                'children' => array_map(static fn(Comment $child) => $build($child, $depth + 1, $item), $children),
                'next' => $next,
            ];
        };

        return array_map(static fn(Comment $item) => $build($item, $depth, $parent), $comments);
    }
}
