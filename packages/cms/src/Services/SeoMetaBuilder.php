<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Support\SeoMeta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

final class SeoMetaBuilder
{
    public function forHome(SiteSettings $settings, LengthAwarePaginator $posts): SeoMeta
    {
        $url = route('cms.home');
        $description = $this->firstText($settings->seo_description, $settings->site_description);
        $schema = ['@type' => 'WebSite', 'name' => $settings->site_name, 'url' => $url];
        if ($description !== null) {
            $schema['description'] = $description;
        }

        return new SeoMeta(
            title: $this->firstText($settings->seo_title) ?? $settings->site_name,
            description: $description,
            canonical: $this->pageUrl($url, $posts),
            robots: null,
            ogType: 'website',
            imageUrl: null,
            imageAlt: null,
            schemas: [$schema],
        );
    }

    public function forArchive(SiteSettings $settings, LengthAwarePaginator $posts): SeoMeta
    {
        $url = route('cms.archive');
        $description = $this->firstText($settings->seo_description, $settings->site_description);
        $schema = ['@type' => 'CollectionPage', 'name' => '归档', 'url' => $url];
        if ($description !== null) {
            $schema['description'] = $description;
        }

        return new SeoMeta(
            title: '归档 · ' . $settings->site_name,
            description: $description,
            canonical: $this->pageUrl($url, $posts),
            robots: null,
            ogType: 'website',
            imageUrl: null,
            imageAlt: null,
            schemas: [$schema, $this->breadcrumbs($settings, [['name' => '归档', 'url' => $url]])],
        );
    }

    public function forTaxonomy(
        SiteSettings $settings,
        TaxonomyTerm $term,
        string $kindLabel,
        LengthAwarePaginator $posts,
    ): SeoMeta {
        $url = $term->kind === TaxonomyTerm::CATEGORY
            ? route('cms.categories.show', $term->slug)
            : route('cms.tags.show', $term->slug);
        $description = $this->firstText($settings->seo_description, $settings->site_description);
        $schema = ['@type' => 'CollectionPage', 'name' => $term->name, 'url' => $url];
        if ($description !== null) {
            $schema['description'] = $description;
        }

        return new SeoMeta(
            title: $term->name . ' · ' . $settings->site_name,
            description: $description,
            canonical: $this->pageUrl($url, $posts),
            robots: null,
            ogType: 'website',
            imageUrl: null,
            imageAlt: null,
            schemas: [$schema, $this->breadcrumbs($settings, [['name' => $term->name, 'url' => $url]])],
        );
    }

    public function forContent(SiteSettings $settings, Post $post): SeoMeta
    {
        $isPage = $post->type->value === 'page';
        $url = $isPage ? route('cms.pages.show', $post->slug) : route('cms.posts.show', $post->slug);
        $imagePath = $post->coverUrl();
        $imageUrl = $imagePath === null ? null : $this->absoluteUrl($imagePath);
        $bodyText = html_entity_decode(strip_tags((string) $post->body_html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $description = $this->firstText(
            $post->seo_description,
            $post->summary,
            Str::of($bodyText)->squish()->limit(160, '')->toString(),
            $settings->seo_description,
            $settings->site_description,
        );
        $schema = [
            '@type' => $isPage ? 'WebPage' : 'BlogPosting',
            'url' => $url,
            'publisher' => ['@type' => 'Organization', 'name' => $settings->site_name, 'url' => route('cms.home')],
        ];
        $schema += $isPage ? ['name' => $post->title] : ['headline' => $post->title];
        if ($description !== null) {
            $schema['description'] = $description;
        }
        if ($post->author !== null) {
            $schema['author'] = ['@type' => 'Person', 'name' => $post->author->name];
        }
        if ($imageUrl !== null) {
            $schema['image'] = $imageUrl;
        }
        if ($post->published_at !== null) {
            $schema['datePublished'] = $post->published_at->toAtomString();
        }
        if ($post->updated_at !== null) {
            $schema['dateModified'] = $post->updated_at->toAtomString();
        }

        $crumbs = [];
        if ($post->category !== null) {
            $crumbs[] = [
                'name' => $post->category->name,
                'url' => route('cms.categories.show', $post->category->slug),
            ];
        }
        $crumbs[] = ['name' => $post->title, 'url' => $url];

        return new SeoMeta(
            title: $this->firstText($post->seo_title) ?? $post->title . ' · ' . $settings->site_name,
            description: $description,
            canonical: $url,
            robots: null,
            ogType: $isPage ? 'website' : 'article',
            imageUrl: $imageUrl,
            imageAlt: $imageUrl === null ? null : $post->coverAlt(),
            schemas: [$schema, $this->breadcrumbs($settings, $crumbs)],
        );
    }

    private function firstText(?string ...$values): ?string
    {
        foreach ($values as $value) {
            if ($value === null) {
                continue;
            }

            $text = Str::of($value)->squish()->limit(250, '')->toString();
            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    private function absoluteUrl(string $path): string
    {
        return Str::startsWith($path, ['http://', 'https://']) ? $path : url($path);
    }

    private function pageUrl(string $url, LengthAwarePaginator $paginator): string
    {
        if ($paginator->currentPage() <= 1) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'page=' . $paginator->currentPage();
    }

    /**
     * @param list<array{name: string, url: string}> $items
     * @return array<string, mixed>
     */
    private function breadcrumbs(SiteSettings $settings, array $items): array
    {
        $all = array_merge([['name' => $settings->site_name, 'url' => route('cms.home')]], $items);
        $elements = [];
        foreach ($all as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $elements];
    }
}
