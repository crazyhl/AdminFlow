@extends('adminflow-cms::themes.reading.layout')

@section('title', $term->name)

@section('content')
    <section class="hero" aria-labelledby="term-title">
        <div>
            <div class="eyebrow">{{ $kindLabel }} / {{ $term->slug }}</div>
            <h1 id="term-title">{{ $term->name }}</h1>
            <p>{{ $kindLabel }}下的公开文章。</p>
            <div class="meta"><span>{{ $posts->total() }} 篇</span></div>
        </div>
    </section>

    <div class="content">
        <section id="stream" aria-labelledby="term-stream-title">
            <div class="stream-head">
                <h2 id="term-stream-title">{{ $kindLabel }}文章</h2>
                <span>{{ $posts->total() }} 篇</span>
            </div>

            @forelse($posts as $post)
                <article class="post">
                    <div class="n">{{ str_pad((string) (($posts->firstItem() ?? 1) + $loop->index), 3, '0', STR_PAD_LEFT) }}</div>
                    <div>
                        <h3><a href="{{ route('cms.posts.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <p>{{ $post->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body_html), 110) }}</p>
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
                <p class="empty-state">这个{{ $kindLabel }}下还没有公开文章。</p>
            @endforelse

            {{ $posts->links('adminflow-cms::themes.shared.pagination') }}
        </section>

        <aside class="rail">
            <section class="rail-block">
                <h2>关于这间阅读室</h2>
                <p>{{ $settings->site_description ?: '记录与发布。' }}</p>
            </section>
            <section class="rail-block">
                <h2>订阅</h2>
                <p>新文章通过 RSS 发布，不另发邮件。</p>
                <a class="subscribe" href="{{ route('cms.feed') }}">RSS / 订阅更新</a>
            </section>
        </aside>
    </div>
@endsection
