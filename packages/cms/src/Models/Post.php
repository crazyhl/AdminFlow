<?php

namespace AdminFlow\CMS\Models;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Concerns\HasCover;
use AdminFlow\Core\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * AdminFlow CMS 内容模型（文章与独立页面）
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string $body_markdown
 * @property string|null $body_html
 * @property string|null $cover_image_url
 * @property string|null $cover_media_id
 * @property int $cover_focus_x
 * @property int $cover_focus_y
 * @property string|null $cover_alt
 * @property PostType $type
 * @property PostStatus $status
 * @property Carbon|null $published_at
 * @property bool $is_pinned
 * @property bool $allow_comments
 * @property int $lock_version
 * @property string|null $source_id
 * @property string|null $source_hash
 * @property string|null $imported_hash
 * @property Carbon|null $source_modified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $author
 * @property-read MediaImage|null $coverMedia
 */
class Post extends Model
{
    use HasCover;

    /**
     * 数据表名
     *
     * @var string
     */
    protected $table = 'cms_posts';

    /**
     * 可批量赋值的字段
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'summary',
        'seo_title',
        'seo_description',
        'body_markdown',
        'body_html',
        'cover_image_url',
        'cover_media_id',
        'cover_focus_x',
        'cover_focus_y',
        'cover_alt',
        'type',
        'status',
        'published_at',
        'is_pinned',
        'allow_comments',
        'lock_version',
        'source_id',
        'source_hash',
        'imported_hash',
        'source_modified_at',
    ];

    /**
     * 字段类型转换
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'category_id' => 'integer',
            'cover_focus_x' => 'integer',
            'cover_focus_y' => 'integer',
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'is_pinned' => 'boolean',
            'allow_comments' => 'boolean',
            'lock_version' => 'integer',
            'source_modified_at' => 'datetime',
        ];
    }

    /**
     * 模型事件钩子：删除内容时同步停用引用该内容的导航项，避免残留无目标的已启用导航
     */
    protected static function booted(): void
    {
        static::created(static function (self $post): void {
            app(\AdminFlow\CMS\Services\MediaReferences::class)->index($post);
        });
        static::updated(static function (self $post): void {
            if ($post->wasChanged(['body_html', 'cover_image_url', 'cover_media_id'])) {
                app(\AdminFlow\CMS\Services\MediaReferences::class)->sync($post);
            }
        });

        static::deleting(static function (self $post): void {
            NavigationItem::query()
                ->where('post_id', $post->id)
                ->update([
                    'post_id' => null,
                    'is_enabled' => false,
                ]);
        });
    }

    /**
     * 内容作者关联
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<TaxonomyTerm, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TaxonomyTerm::class);
    }

    /** @return BelongsToMany<TaxonomyTerm, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TaxonomyTerm::class, 'cms_post_tags', 'post_id', 'term_id')->orderBy('name');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * 作用域：仅已发布内容
     *
     * @param Builder<$this> $query
     * @return Builder<$this>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', PostStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * 作用域：仅常规文章
     *
     * @param Builder<$this> $query
     * @return Builder<$this>
     */
    public function scopePosts(Builder $query): Builder
    {
        return $query->where('type', PostType::POST);
    }

    /**
     * 作用域：仅独立页面
     *
     * @param Builder<$this> $query
     * @return Builder<$this>
     */
    public function scopePages(Builder $query): Builder
    {
        return $query->where('type', PostType::PAGE);
    }

    /**
     * 判定是否已公开发布
     */
    public function isPublished(): bool
    {
        return $this->status === PostStatus::PUBLISHED && $this->published_at !== null && $this->published_at->isPast();
    }

    /**
     * 判定是否为草稿
     */
    public function isDraft(): bool
    {
        return $this->status === PostStatus::DRAFT;
    }

    /**
     * 判定是否已归档
     */
    public function isArchived(): bool
    {
        return $this->status === PostStatus::ARCHIVED;
    }
}
