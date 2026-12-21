<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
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
        foreach ($terms as $term) {
            if ($term->lastmod === null) {
                continue;
            }

            $term->lastmod = Carbon::parse($term->lastmod);
        }
        $published = Post::query()->published();
        $homeLastmod = (clone $published)->max('updated_at');
        $archiveLastmod = (clone $published)->posts()->max('updated_at');

        return response()->view(
            'adminflow-cms::sitemap',
            [
                'posts' => $posts,
                'pages' => $pages,
                'terms' => $terms,
                'homeLastmod' => $homeLastmod ? Carbon::parse($homeLastmod) : null,
                'archiveLastmod' => $archiveLastmod ? Carbon::parse($archiveLastmod) : null,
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
            ->select(['id', 'kind', 'slug', 'name'])
            ->where('kind', TaxonomyTerm::CATEGORY)
            ->whereHas('categorizedPosts', $published)
            ->withMax(['categorizedPosts as lastmod' => $published], 'updated_at')
            ->orderBy('name')
            ->get();

        $tags = TaxonomyTerm::query()
            ->select(['id', 'kind', 'slug', 'name'])
            ->where('kind', TaxonomyTerm::TAG)
            ->whereHas('taggedPosts', $published)
            ->withMax(['taggedPosts as lastmod' => $published], 'updated_at')
            ->orderBy('name')
            ->get();

        return $categories->concat($tags)->values();
    }
}
