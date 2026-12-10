<?php

namespace AdminFlow\CMS\Models;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\Core\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $post_id
 * @property int|null $parent_id
 * @property int|null $root_id
 * @property int|null $user_id
 * @property bool $is_admin
 * @property string $nickname
 * @property string|null $email
 * @property string $body
 * @property CommentStatus $status
 * @property string|null $ip_address
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Post $post
 * @property-read Comment|null $parent
 * @property-read Comment|null $root
 * @property-read User|null $user
 */
final class Comment extends Model
{
    protected $table = 'cms_comments';

    /** @var list<string> */
    protected $fillable = [
        'post_id',
        'parent_id',
        'root_id',
        'user_id',
        'is_admin',
        'nickname',
        'email',
        'body',
        'status',
        'ip_address',
        'approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'status' => CommentStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return BelongsTo<self, $this> */
    public function root(): BelongsTo
    {
        return $this->belongsTo(self::class, 'root_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @param Builder<$this> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', CommentStatus::APPROVED);
    }

    public function isDeleted(): bool
    {
        return $this->status === CommentStatus::DELETED;
    }

    public function displayName(): string
    {
        if ($this->isDeleted()) {
            return '匿名访客';
        }

        return $this->nickname !== '' ? $this->nickname : '匿名访客';
    }

    public function isAdminReply(): bool
    {
        return $this->is_admin || $this->user_id !== null;
    }
}
