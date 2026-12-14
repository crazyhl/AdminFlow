<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Services\CommentService;
use AdminFlow\CMS\Services\FrontendService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class FrontendController extends Controller
{
    public function __construct(
        private readonly FrontendService $frontend,
        private readonly CommentService $comments,
    ) {}

    public function home(): View
    {
        $posts = $this->frontend->homePosts();
        $data = $this->baseData() + ['posts' => $posts];
        if ($data['theme'] === SiteSettings::THEME_READING) {
            $data += [
                'latestPost' => $this->frontend->latestPost(),
                'popularTags' => $this->frontend->popularTags(),
                'recentComments' => $this->frontend->recentComments(),
            ];
        }

        return view($this->frontend->view('home'), $data + $this->frontend->profileSidebar($posts->total()));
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

        $post->loadMissing(['category:id,name,slug', 'tags:id,name,slug']);

        return view($this->frontend->view('post'), ['isPage' => $type === PostType::PAGE]
        + $this->baseData()
        + $this->comments->thread($post));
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
        $posts = $this->frontend->archivePosts();
        $postsByYear = $posts->getCollection()->groupBy(static fn($post) => $post->published_at->format('Y'));

        return view(
            $this->frontend->view('archive'),
            $this->baseData() + compact('posts', 'postsByYear') + $this->frontend->profileSidebar($posts->total()),
        );
    }

    /** @return array<string, mixed> */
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
            + $this->frontend->profileSidebar()
            + [
                'term' => $term,
                'kindLabel' => $label,
                'posts' => $this->frontend->termPosts($term),
            ],
        );
    }
}
