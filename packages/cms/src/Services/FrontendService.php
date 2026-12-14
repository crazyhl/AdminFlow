<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class FrontendService
{
    public function __construct(
        private readonly CommentService $commentService,
    ) {}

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

    public function theme(): string
    {
        $theme = $this->settings()->frontend_theme;

        return in_array($theme, SiteSettings::THEMES, true) ? $theme : SiteSettings::THEME_PROFILE;
    }

    /**
     * 公开导航：只保留已启用项，站内目标必须是已发布内容
     *
     * @return Collection<int, NavigationItem>
     */
    public function navigation(): Collection
    {
        return NavigationItem::query()
            ->with('post:id,slug,title,type,status,published_at')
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
            ->values();
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function homePosts(int $perPage = 8): LengthAwarePaginator
    {
        return $this
            ->publishedPosts()
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function archivePosts(int $perPage = 30): LengthAwarePaginator
    {
        return $this->publishedPosts()->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function termPosts(TaxonomyTerm $term, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->publishedPosts();

        $query = match ($term->kind) {
            TaxonomyTerm::CATEGORY => $query->where('category_id', $term->id),
            default => $query->whereHas('tags', static fn($tags) => $tags->whereKey($term->id)),
        };

        return $query->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @return Collection<int, Comment>
     */
    public function recentComments(int $limit = 3): Collection
    {
        return Comment::query()
            ->with('post:id,slug,title,type,status,published_at')
            ->where('status', CommentStatus::APPROVED)
            ->whereHas('post', static fn($post) => $post->published()->posts())
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function latestPost(): ?Post
    {
        return $this->publishedPosts()->orderByDesc('published_at')->orderByDesc('id')->first();
    }

    public function view(string $page): string
    {
        return 'adminflow-cms::themes.' . $this->theme() . '.' . $page;
    }

    /** @return array<string, mixed> */
    public function comments(Post $post): array
    {
        return $this->commentService->thread($post);
    }

    /**
     * @return Builder<Post>
     */
    private function publishedPosts(): Builder
    {
        return Post::query()->with(['author', 'category', 'tags', 'coverMedia'])->published()->posts();
    }
}
