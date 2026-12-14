<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Services\FrontendService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class FrontendController extends Controller
{
    public function __construct(
        private readonly FrontendService $frontend,
    ) {}

    public function home(): View
    {
        return view(
            $this->frontend->view('home'),
            $this->baseData()
            + [
                'posts' => $this->frontend->homePosts(),
                'latest' => $this->frontend->latestPost(),
                'recentComments' => $this->frontend->recentComments(),
            ],
        );
    }

    public function post(Post $post): View
    {
        return $this->content($post, PostType::POST);
    }

    public function page(Post $post): View
    {
        return $this->content($post, PostType::PAGE);
    }

    private function content(Post $post, PostType $type): View
    {
        abort_unless($post->isPublished() && $post->type === $type, 404);

        return view($this->frontend->view('post'), $this->baseData() + $this->frontend->comments($post));
    }

    public function category(TaxonomyTerm $term): View
    {
        abort_unless($term->kind === TaxonomyTerm::CATEGORY, 404);

        return $this->taxonomy($term, '分类');
    }

    public function tag(TaxonomyTerm $term): View
    {
        abort_unless($term->kind === TaxonomyTerm::TAG, 404);

        return $this->taxonomy($term, '标签');
    }

    public function archive(): View
    {
        return view(
            $this->frontend->view('archive'),
            $this->baseData()
            + [
                'posts' => $this->frontend->archivePosts(),
            ],
        );
    }

    /**
     * @return array{settings: SiteSettings, navigation: \Illuminate\Support\Collection<int, \AdminFlow\CMS\Models\NavigationItem>, theme: string}
     */
    private function baseData(): array
    {
        return [
            'settings' => $this->frontend->settings(),
            'navigation' => $this->frontend->navigation(),
            'theme' => $this->frontend->theme(),
        ];
    }

    private function taxonomy(TaxonomyTerm $term, string $label): View
    {
        return view(
            $this->frontend->view('taxonomy'),
            $this->baseData()
            + [
                'term' => $term,
                'kindLabel' => $label,
                'posts' => $this->frontend->termPosts($term),
            ],
        );
    }
}
