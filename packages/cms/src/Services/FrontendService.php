<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Support\PostCard;
use AdminFlow\Core\Models\CoreSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class FrontendService
{
    public function settings(): SiteSettings
    {
        $attributes = request()->attributes;
        $settings = $attributes->get(SiteSettings::class);
        if (!$settings instanceof SiteSettings) {
            $settings = SiteSettings::current();
            $attributes->set(SiteSettings::class, $settings);
        }

        return $settings;
    }

    public function icpNumber(): ?string
    {
        $cms = trim((string) ($this->settings()->icp_number ?? ''));
        if ($cms !== '') {
            return $cms;
        }

        $attributes = request()->attributes;
        $core = $attributes->get(CoreSetting::class);
        if (!$core instanceof CoreSetting) {
            $core = CoreSetting::current();
            $attributes->set(CoreSetting::class, $core);
        }

        $value = trim((string) ($core->icp_number ?? ''));

        return $value !== '' ? $value : null;
    }

    public function theme(): string
    {
        $theme = $this->settings()->frontend_theme;

        return in_array($theme, SiteSettings::THEMES, true) ? $theme : SiteSettings::THEME_PROFILE;
    }

    /**
     * 公开导航：只保留已启用项，站内目标必须是已发布内容
     *
     * @return Collection<int, array{label: string, url: string, is_external: bool}>
     */
    public function navigation(): Collection
    {
        return NavigationItem::query()
            ->with('post:id,slug,type,status,published_at')
            ->where('is_enabled', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(static function (NavigationItem $item): bool {
                if ($item->post_id !== null) {
                    return $item->post instanceof Post && $item->post->isPublished();
                }

                return filled($item->external_url);
            })
            ->map(static function (NavigationItem $item): array {
                $post = $item->post;
                $route = $post?->type === PostType::PAGE ? 'cms.pages.show' : 'cms.posts.show';

                return [
                    'label' => $item->label,
                    'url' => $post === null ? $item->external_url : route($route, $post->slug),
                    'is_external' => $post === null,
                ];
            })
            ->values();
    }

    /**
     * @return LengthAwarePaginator<int, PostCard>
     */
    public function homePosts(int $perPage = 8): LengthAwarePaginator
    {
        return $this->paginateCards($this->cardQuery()->orderByDesc('is_pinned'), $perPage);
    }

    /**
     * @return LengthAwarePaginator<int, PostCard>
     */
    public function archivePosts(int $perPage = 30): LengthAwarePaginator
    {
        return $this->paginateCards($this->publishedPosts(), $perPage);
    }

    /**
     * @return LengthAwarePaginator<int, PostCard>
     */
    public function termPosts(TaxonomyTerm $term, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->cardQuery();

        $query = match ($term->kind) {
            TaxonomyTerm::CATEGORY => $query->where('category_id', $term->id),
            default => $query->whereHas('tags', static fn($tags) => $tags->whereKey($term->id)),
        };

        return $this->paginateCards($query, $perPage);
    }

    /**
     * @return Collection<int, Comment>
     */
    public function recentComments(int $limit = 3): Collection
    {
        return Comment::query()
            ->select(['id', 'nickname', 'body', 'status'])
            ->where('status', CommentStatus::APPROVED)
            ->whereHas('post', static fn($post) => $post->published()->posts())
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function latestPost(): ?PostCard
    {
        $post = $this->cardQuery()->orderByDesc('published_at')->orderByDesc('id')->first();

        return $post === null ? null : new PostCard($post);
    }

    /** @return Collection<int, TaxonomyTerm> */
    public function popularTags(): Collection
    {
        return TaxonomyTerm::query()
            ->where('kind', TaxonomyTerm::TAG)
            ->withCount(['taggedPosts' => static fn($query) => $query->published()->posts()])
            ->having('tagged_posts_count', '>', 0)
            ->orderByDesc('tagged_posts_count')
            ->orderBy('id')
            ->limit(6)
            ->get();
    }

    /** @return array<string, mixed> */
    public function profileSidebar(?int $total = null): array
    {
        if ($this->theme() !== SiteSettings::THEME_PROFILE) {
            return [];
        }

        return [
            'siteStats' => [
                'posts' => $total ?? Post::query()->published()->posts()->count(),
                'latest_title' => Post::query()
                    ->published()
                    ->posts()
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->value('title'),
            ],
            'popularTags' => $this->popularTags(),
        ];
    }

    public function view(string $page): string
    {
        return 'adminflow-cms::themes.' . $this->theme() . '.' . $page;
    }

    /**
     * @param Builder<Post> $query
     * @return LengthAwarePaginator<int, PostCard>
     */
    private function paginateCards(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->through(static fn(Post $post): PostCard => new PostCard($post));
    }

    /**
     * @return Builder<Post>
     */
    private function publishedPosts(): Builder
    {
        return Post::query()
            ->published()
            ->posts()
            ->select([
                'id',
                'title',
                'slug',
                'published_at',
                'summary',
                'cover_media_id',
                'cover_image_url',
                'cover_alt',
                'cover_focus_x',
                'cover_focus_y',
            ])
            ->with('coverMedia:id');
    }

    /** @return Builder<Post> */
    private function cardQuery(): Builder
    {
        $query = $this
            ->publishedPosts()
            ->addSelect('category_id')
            ->selectRaw("CASE WHEN summary IS NULL OR summary = '' THEN body_html END AS body_html")
            ->with('category:id,name,slug');
        if ($this->theme() === SiteSettings::THEME_PROFILE) {
            $query->with(['tags' => static fn($tags) => $tags->select('cms_terms.id', 'name', 'slug')->limit(3)]);
        }

        return $query;
    }
}
