@extends('adminflow-cms::themes.reading.layout')

@section('content')
    @if($latestPost)
        <section class="hero" aria-labelledby="hero-title">
            <div>
                <div class="eyebrow">最新发布 / {{ $latestPost->published_at?->format('Y.m.d') }}</div>
                <h1 id="hero-title"><a href="{{ route('cms.posts.show', $latestPost->slug) }}">{{ $latestPost->title }}</a></h1>
                <p>{{ $latestPost->excerpt(180) }}</p>
                <div class="meta">
                    @if($latestPost->category)
                        <span>分类</span>
                        <span class="dot">·</span>
                        <a href="{{ route('cms.categories.show', $latestPost->category->slug) }}">{{ $latestPost->category->name }}</a>
                    @else
                        <span>文章</span>
                    @endif
                </div>
            </div>
            @if($latestPost->cover['url'])
                <figure class="cover cover-media">
                    <img src="{{ $latestPost->cover['url'] }}" alt="{{ $latestPost->cover['alt'] }}" loading="lazy" style="object-position: {{ $latestPost->cover['position'] }}">
                </figure>
            @else
                <div class="cover" aria-label="{{ $settings->site_name }} 第 {{ $posts->total() }} 篇文章封面">
                    <div class="cover-top"><span>{{ mb_strtoupper($settings->site_name) }} / LATEST</span><span>{{ $latestPost->published_at?->format('Y') }}</span></div>
                    <div class="big">{{ str_pad((string) $posts->total(), 2, '0', STR_PAD_LEFT) }}</div>
                    <div class="cover-bottom">READING ROOM<br>LATEST UPDATE</div>
                </div>
            @endif
        </section>
    @else
        <section class="hero">
            <div>
                <div class="eyebrow">最新发布</div>
                <h1>{{ $settings->site_name }}</h1>
                <p>{{ $settings->site_description ?: '还没有公开文章。' }}</p>
            </div>
        </section>
    @endif

    <div class="content">
        <section id="stream" aria-labelledby="stream-title">
            <div class="stream-head">
                <h2 id="stream-title">最近更新</h2>
                <span>{{ $posts->total() }} 篇</span>
            </div>

            @forelse($posts as $post)
                <article class="post">
                    <div class="n">{{ str_pad((string) (($posts->firstItem() ?? 1) + $loop->index), 3, '0', STR_PAD_LEFT) }}</div>
                    <div>
                        <h3><a href="{{ route('cms.posts.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <p>{{ $post->excerpt(110) }}</p>
                        <div class="meta">
                            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('Y-m-d') }}</time>
                            @if($post->category)
                                <span class="dot">·</span>
                                <a href="{{ route('cms.categories.show', $post->category->slug) }}">{{ $post->category->name }}</a>
                            @endif
                        </div>
                    </div>
                    <div class="post-thumb-wrap">
                        @include('adminflow-cms::themes.shared.cover-thumb', ['post' => $post])
                    </div>
                </article>
            @empty
                <p class="empty-state">还没有公开文章。</p>
            @endforelse

            {{ $posts->links('adminflow-cms::themes.shared.pagination') }}

            @if($latestPost)
                <section class="excerpt" aria-labelledby="excerpt-title">
                    <div class="label">从最新一篇开始</div>
                    <h2 id="excerpt-title">{{ $latestPost->title }}</h2>
                    <p>{{ $latestPost->excerpt(360) }}</p>
                    <a class="more" href="{{ route('cms.posts.show', $latestPost->slug) }}">继续阅读 <span aria-hidden="true">↗</span></a>
                </section>
            @endif
        </section>

        <aside class="rail">
            <section class="rail-block" id="about">
                <h2>关于这间阅读室</h2>
                <p>{{ $settings->site_description ?: '记录与发布。' }}</p>
            </section>
            @if($popularTags->isNotEmpty())
                <section class="rail-block" id="tags">
                    <h2>常写</h2>
                    <div class="link-list">
                        @foreach($popularTags as $tag)
                            <a href="{{ route('cms.tags.show', $tag->slug) }}">{{ $tag->name }}</a>
                        @endforeach
                    </div>
                </section>
            @endif
            @if($recentComments->isNotEmpty())
                <section class="rail-block">
                    <h2>最新评论</h2>
                    @foreach($recentComments as $comment)
                        <div class="comment">
                            <p>{{ \Illuminate\Support\Str::limit($comment->body, 80) }}</p>
                            <cite>{{ $comment->displayName() }}</cite>
                        </div>
                    @endforeach
                </section>
            @endif
            <section class="rail-block">
                <h2>订阅</h2>
                <p>新文章通过 RSS 发布，不另发邮件。</p>
                <a class="subscribe" href="{{ route('cms.feed') }}">RSS / 订阅更新</a>
            </section>
        </aside>
    </div>
@endsection
