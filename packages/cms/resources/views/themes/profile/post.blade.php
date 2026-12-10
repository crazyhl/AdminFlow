@extends('adminflow-cms::themes.profile.layout')

@section('title', $post->title)

@section('content')
    <article class="post-article">
        <header class="post-header">
            <div class="post-kicker">
                <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('Y.m.d') }}</time>
                @if($post->category)
                    <span>·</span>
                    <a href="{{ route('cms.categories.show', $post->category->slug) }}">{{ $post->category->name }}</a>
                @endif
                @if($post->type === \AdminFlow\CMS\Enums\PostType::PAGE)
                    <span>·</span>
                    <span>独立页面</span>
                @endif
            </div>
            <h1>{{ $post->title }}</h1>
            @if($post->summary)
                <p class="post-summary">{{ $post->summary }}</p>
            @endif
        </header>

        @if($post->coverUrl())
            <img class="post-cover" src="{{ $post->coverUrl() }}" alt="{{ $post->coverAlt() }}" style="object-position: {{ $post->coverPosition() }}">
        @endif

        <div class="prose">
            {!! $post->body_html !!}
        </div>

        @if($post->tags->isNotEmpty())
            <div class="tag-list">
                @foreach($post->tags as $tag)
                    <a href="{{ route('cms.tags.show', $tag->slug) }}">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        <a class="back-link" href="{{ route('cms.home') }}">← 返回首页</a>

        @include('adminflow-cms::themes.shared.comments')
    </article>
@endsection
