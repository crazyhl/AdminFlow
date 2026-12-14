<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $posts = Post::query()
            ->select(['slug', 'updated_at'])
            ->published()
            ->posts()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $pages = Post::query()
            ->select(['slug', 'updated_at'])
            ->published()
            ->pages()
            ->orderBy('title')
            ->get();

        $terms = $this->publicTerms();

        return response()->view(
            'adminflow-cms::sitemap',
            [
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
        $published = static fn(Builder $query): Builder => $query->published()->posts();

        $categories = TaxonomyTerm::query()
            ->select(['kind', 'slug'])
            ->where('kind', TaxonomyTerm::CATEGORY)
            ->whereHas('categorizedPosts', $published)
            ->orderBy('name')
            ->get();

        $tags = TaxonomyTerm::query()
            ->select(['kind', 'slug'])
            ->where('kind', TaxonomyTerm::TAG)
            ->whereHas('taggedPosts', $published)
            ->orderBy('name')
            ->get();

        return $categories->concat($tags)->values();
    }
}
