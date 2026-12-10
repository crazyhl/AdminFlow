@extends('adminflow-cms::themes.reading.layout')

@section('title', '归档')

@section('content')
    <div class="content">
        <section id="stream" aria-labelledby="archive-title">
            <div class="stream-head">
                <h2 id="archive-title">归档</h2>
                <span>{{ $posts->total() }} 篇</span>
            </div>

            @forelse($posts->getCollection()->groupBy(static fn($post) => $post->published_at?->format('Y')) as $year => $yearPosts)
                <section class="archive-year">
                    <h2>{{ $year }}</h2>
                    @foreach($yearPosts as $post)
                        <article class="post">
                            <div class="n">{{ $post->published_at?->format('m.d') }}</div>
                            <div>
                                <h3><a href="{{ route('cms.posts.show', $post->slug) }}">{{ $post->title }}</a></h3>
                                @if($post->summary)
                                    <p>{{ \Illuminate\Support\Str::limit($post->summary, 110) }}</p>
                                @endif
                            </div>
                            <div class="post-thumb-wrap">
                                @include('adminflow-cms::themes.shared.cover-thumb', ['post' => $post])
                            </div>
                        </article>
                    @endforeach
                </section>
            @empty
                <p class="empty-state">还没有公开文章。</p>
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
