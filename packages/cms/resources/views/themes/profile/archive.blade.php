@extends('adminflow-cms::themes.profile.layout')

@section('title', '归档')

@section('content')
    <div class="layout">
        @include('adminflow-cms::themes.profile.sidebar')

        <section class="feed" aria-labelledby="archive-title">
            <div class="feed-head">
                <h2 id="archive-title">归档</h2>
                <span>{{ $posts->total() }} 篇</span>
            </div>

            @forelse($posts->getCollection()->groupBy(static fn($post) => $post->published_at?->format('Y')) as $year => $yearPosts)
                <section class="archive-year">
                    <h2>{{ $year }}</h2>
                    @foreach($yearPosts as $post)
                        <article class="entry">
                            <time class="date" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('m.d') }}</time>
                            <div>
                                <h3><a href="{{ route('cms.posts.show', $post->slug) }}">{{ $post->title }}</a></h3>
                                @if($post->summary)
                                    <p>{{ \Illuminate\Support\Str::limit($post->summary, 110) }}</p>
                                @endif
                            </div>
                            <div class="entry-cover">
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
    </div>
@endsection
