@extends('adminflow-cms::themes.profile.layout')

@section('title', $term->name)

@section('content')
    <div class="layout">
        @include('adminflow-cms::themes.profile.sidebar')

        <section class="feed" aria-labelledby="term-title">
            <div class="feed-head">
                <h2 id="term-title">{{ $kindLabel }} · {{ $term->name }}</h2>
                <span>{{ $posts->total() }} 篇</span>
            </div>

            @forelse($posts as $post)
                <article class="entry">
                    <time class="date" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('Y.m.d') }}</time>
                    <div>
                        <h3><a href="{{ route('cms.posts.show', $post->slug) }}">{{ $post->title }}</a></h3>
                        <p>{{ $post->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body_html), 120) }}</p>
                        <div class="meta">
                            @if($post->category)
                                <a href="{{ route('cms.categories.show', $post->category->slug) }}">{{ $post->category->name }}</a>
                                <span class="dot">·</span>
                            @endif
                            @foreach($post->tags->take(3) as $tag)
                                <a href="{{ route('cms.tags.show', $tag->slug) }}">{{ $tag->name }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="entry-cover">
                        @include('adminflow-cms::themes.shared.cover-thumb', ['post' => $post])
                    </div>
                </article>
            @empty
                <p class="empty-state">这个{{ $kindLabel }}下还没有公开文章。</p>
            @endforelse

            {{ $posts->links('adminflow-cms::themes.shared.pagination') }}
        </section>
    </div>
@endsection
