<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class CommentTreeBuilder
{
    /**
     * @return array{roots: LengthAwarePaginator<int, Comment>, tree: array<int, array{comment: Comment, depth: int, display_depth: int, reply_to: string|null, children: array}>}
     */
    public function thread(Post $post, int $perPage = 20): array
    {
        $roots = Comment::query()
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->whereIn('status', [CommentStatus::APPROVED, CommentStatus::DELETED])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($perPage);

        $rootIds = $roots
            ->pluck('id')
            ->map(static fn($id): int => (int) $id)
            ->all();
        if ($rootIds === []) {
            return ['roots' => $roots, 'tree' => []];
        }

        $comments = Comment::query()
            ->where('post_id', $post->id)
            ->where(static function ($query) use ($rootIds): void {
                $query->whereIn('id', $rootIds)->orWhereIn('root_id', $rootIds);
            })
            ->whereIn('status', [CommentStatus::APPROVED, CommentStatus::DELETED])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return ['roots' => $roots, 'tree' => $this->buildTree($comments)];
    }

    /**
     * @param Collection<int, Comment> $comments
     * @return array<int, array{comment: Comment, depth: int, display_depth: int, reply_to: string|null, children: array}>
     */
    private function buildTree(Collection $comments): array
    {
        $grouped = $comments->groupBy(static fn(Comment $comment): int => (int) ($comment->parent_id ?? 0));
        $visited = [];

        $build = static function (int $parentId, int $depth, ?Comment $parent) use (
            &$build,
            &$visited,
            $grouped,
        ): array {
            $nodes = [];
            foreach ($grouped->get($parentId, collect()) as $comment) {
                if (isset($visited[$comment->id])) {
                    continue;
                }
                $visited[$comment->id] = true;
                $nodes[] = [
                    'comment' => $comment,
                    'depth' => $depth,
                    'display_depth' => min($depth, 3),
                    'reply_to' => $depth >= 3 && $parent !== null ? $parent->displayName() : null,
                    'children' => $build((int) $comment->id, $depth + 1, $comment),
                ];
            }

            return $nodes;
        };

        return $build(0, 0, null);
    }
}
