<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Models\User;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CommentService
{
    public function __construct(
        private readonly CommentTreeBuilder $treeBuilder = new CommentTreeBuilder(),
    ) {}

    /**
     * 接收访客评论，默认进入待审核状态
     *
     * @param array<string, mixed> $data
     */
    public function submit(Post $post, array $data, ?string $ip): Comment
    {
        abort_unless($post->isPublished(), 404);

        if (!$post->allow_comments) {
            throw ValidationException::withMessages(['body' => '本文暂未开放评论。']);
        }

        $body = trim((string) ($data['body'] ?? ''));
        $duplicate = Comment::query()
            ->where('post_id', $post->id)
            ->where('body', $body)
            ->where('ip_address', $ip)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['body' => '请勿重复提交相同评论。']);
        }

        $parent = null;
        $rootId = null;
        if (!empty($data['parent_id'])) {
            $parent = Comment::query()->whereKey($data['parent_id'])->where('post_id', $post->id)->first();

            if (!$parent instanceof Comment || !$parent->status->isPublic()) {
                throw ValidationException::withMessages(['parent_id' => '回复的评论不可用。']);
            }

            $rootId = $parent->root_id ?? $parent->id;
        }

        $autoApprove = (int) SiteSettings::current()->comments_auto_approve;
        $status = [CommentStatus::PENDING, CommentStatus::APPROVED][$autoApprove];

        return Comment::query()->create([
            'post_id' => $post->id,
            'parent_id' => $parent?->id,
            'root_id' => $rootId,
            'user_id' => null,
            'is_admin' => false,
            'nickname' => trim((string) $data['nickname']),
            'email' => filled($data['email'] ?? null) ? mb_strtolower(trim((string) $data['email'])) : null,
            'body' => $body,
            'status' => $status,
            'ip_address' => $ip,
            'approved_at' => [null, now()][$autoApprove],
        ]);
    }

    /**
     * 后台评论分页列表
     *
     * @param array{search?: string|null, status?: string|null} $filters
     * @return LengthAwarePaginator<int, Comment>
     */
    public function paginateForAdmin(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = CommentStatus::tryFrom((string) ($filters['status'] ?? ''));

        return Comment::query()
            ->with(['post', 'parent'])
            ->when($status !== null, static fn($query) => $query->where('status', $status))
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($inner) use ($search): void {
                    $inner
                        ->where('nickname', 'like', '%' . $search . '%')
                        ->orWhere('body', 'like', '%' . $search . '%')
                        ->orWhereHas('post', static fn($post) => $post->where('title', 'like', '%' . $search . '%'));
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->appends(array_filter($filters, static fn($value): bool => $value !== null && $value !== ''));
    }

    /**
     * 以管理员身份回复已公开评论
     */
    public function replyAsAdmin(Comment $parent, string $body, User $admin, ?string $ip = null): Comment
    {
        return DB::transaction(static function () use ($parent, $body, $admin, $ip): Comment {
            $freshParent = Comment::query()->lockForUpdate()->findOrFail($parent->id);

            if ($freshParent->status !== CommentStatus::APPROVED) {
                throw ValidationException::withMessages(['body' => '只能回复已公开的评论。']);
            }

            $post = $freshParent->post;
            if (!$post instanceof Post || !$post->isPublished()) {
                throw ValidationException::withMessages(['body' => '该内容尚未公开，无法回复。']);
            }

            if (!$post->allow_comments) {
                throw ValidationException::withMessages(['body' => '该内容已关闭评论。']);
            }

            $body = trim($body);
            if ($body === '') {
                throw ValidationException::withMessages(['body' => '回复正文不能为空。']);
            }

            $reply = Comment::query()->create([
                'post_id' => $freshParent->post_id,
                'parent_id' => $freshParent->id,
                'root_id' => $freshParent->parent_id === null
                    ? $freshParent->id
                    : $freshParent->root_id ?? $freshParent->id,
                'user_id' => $admin->id,
                'is_admin' => true,
                'nickname' => (string) $admin->name,
                'email' => null,
                'body' => $body,
                'status' => CommentStatus::APPROVED,
                'ip_address' => $ip ?? request()->ip(),
                'approved_at' => now(),
            ]);

            AuditLogger::record(
                action: 'cms.comments.reply',
                target: $reply,
                details: [
                    'post_id' => $reply->post_id,
                    'parent_id' => $reply->parent_id,
                    'is_admin' => true,
                ],
                userId: $admin->id,
            );

            return $reply;
        });
    }

    /**
     * 审核评论状态流转
     */
    public function moderate(Comment $comment, CommentStatus $status, User $actor): Comment
    {
        if (!in_array($status, [CommentStatus::APPROVED, CommentStatus::SPAM], true)) {
            throw ValidationException::withMessages(['status' => '不支持的审核状态。']);
        }

        return DB::transaction(static function () use ($comment, $status, $actor): Comment {
            $fresh = Comment::query()->lockForUpdate()->findOrFail($comment->id);
            if ($fresh->status === CommentStatus::DELETED) {
                throw ValidationException::withMessages(['status' => '已删除的评论不能变更状态。']);
            }

            $from = $fresh->status;
            $fresh->status = $status;
            $fresh->approved_at = $status === CommentStatus::APPROVED ? now() : null;
            $fresh->save();

            AuditLogger::record(
                action: $status === CommentStatus::APPROVED ? 'cms.comments.approve' : 'cms.comments.spam',
                target: $fresh,
                details: [
                    'post_id' => $fresh->post_id,
                    'from' => $from->value,
                    'to' => $status->value,
                ],
                userId: $actor->id,
            );

            return $fresh;
        });
    }

    /**
     * 软删除评论并保留公开占位与子回复
     */
    public function delete(Comment $comment, User $actor): Comment
    {
        return DB::transaction(static function () use ($comment, $actor): Comment {
            $fresh = Comment::query()->lockForUpdate()->findOrFail($comment->id);
            if ($fresh->status === CommentStatus::DELETED) {
                return $fresh;
            }

            $children = $fresh->children()->count();
            $fresh->status = CommentStatus::DELETED;
            $fresh->body = '';
            $fresh->nickname = '';
            $fresh->email = null;
            $fresh->user_id = null;
            $fresh->is_admin = false;
            $fresh->approved_at = null;
            $fresh->save();

            AuditLogger::record(
                action: 'cms.comments.delete',
                target: $fresh,
                details: [
                    'post_id' => $fresh->post_id,
                    'parent_id' => $fresh->parent_id,
                    'children' => $children,
                ],
                userId: $actor->id,
            );

            return $fresh;
        });
    }

    /** @return array<string, mixed> */
    public function thread(Post $post, int $perPage = 20): array
    {
        return ['post' => $post, 'canComment' => $post->allow_comments] + $this->treeBuilder->thread($post, $perPage);
    }

    /** @return array<string, mixed> */
    public function replies(Post $post, int $parentId): array
    {
        return $this->treeBuilder->replies($post, $parentId);
    }

    /**
     * 评论状态统计，供仪表盘与审核页复用
     *
     * @return array{pending: int, approved: int, spam: int, deleted: int, total: int}
     */
    public function statistics(): array
    {
        $raw = Comment::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [CommentStatus::PENDING->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as approved', [CommentStatus::APPROVED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as spam', [CommentStatus::SPAM->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as deleted', [CommentStatus::DELETED->value])
            ->first();

        return [
            'pending' => (int) ($raw->pending ?? 0),
            'approved' => (int) ($raw->approved ?? 0),
            'spam' => (int) ($raw->spam ?? 0),
            'deleted' => (int) ($raw->deleted ?? 0),
            'total' => (int) ($raw->total ?? 0),
        ];
    }
}
