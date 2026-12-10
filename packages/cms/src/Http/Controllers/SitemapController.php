<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Services\FrontendService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;

final class SitemapController extends Controller
{
    public function __invoke(FrontendService $frontend): Response
    {
        $posts = Post::query()
            ->where('status', PostStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('type', PostType::POST)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $pages = Post::query()
            ->where('status', PostStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('type', PostType::PAGE)
            ->orderBy('title')
            ->get();

        $terms = $this->publicTerms();

        return response()->view(
            'adminflow-cms::sitemap',
            [
                'settings' => $frontend->settings(),
                'posts' => $posts,
                'pages' => $pages,
                'terms' => $terms,
            ],
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8'],
        );
    }

    /**
     * @return Collection<int, TaxonomyTerm>
     */
    private function publicTerms(): Collection
    {
        $published = static fn(Builder $query): Builder => $query
            ->where('status', PostStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('type', PostType::POST);

        $categories = TaxonomyTerm::query()
            ->where('kind', TaxonomyTerm::CATEGORY)
            ->whereHas('categorizedPosts', $published)
            ->orderBy('name')
            ->get();

        $tags = TaxonomyTerm::query()
            ->where('kind', TaxonomyTerm::TAG)
            ->whereHas('taggedPosts', $published)
            ->orderBy('name')
            ->get();

        return $categories->concat($tags)->values();
    }
}
