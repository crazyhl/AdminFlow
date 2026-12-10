<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\FrontendService;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

final class FeedController extends Controller
{
    public function __invoke(FrontendService $frontend): Response
    {
        $posts = Post::query()
            ->with(['category', 'tags'])
            ->where('status', PostStatus::PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('type', PostType::POST)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->view(
            'adminflow-cms::feeds.rss',
            [
                'settings' => $frontend->settings(),
                'posts' => $posts,
                'feedUrl' => route('cms.feed'),
                'homeUrl' => route('cms.home'),
                'lastBuildDate' => $posts->first()->published_at ?? now(),
            ],
            200,
            ['Content-Type' => 'application/rss+xml; charset=UTF-8'],
        );
    }
}
