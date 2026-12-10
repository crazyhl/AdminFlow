<nav class="nav" aria-label="主导航">
    <a href="{{ route('cms.home') }}" @if(request()->routeIs('cms.home')) aria-current="page" @endif>文章</a>
    @foreach($navigation as $item)
        @php($href = $item->post?->type === \AdminFlow\CMS\Enums\PostType::PAGE ? route('cms.pages.show', $item->post->slug) : ($item->post ? route('cms.posts.show', $item->post->slug) : $item->external_url))
        @if($href)
            <a href="{{ $href }}" @if($item->external_url) rel="noopener noreferrer" @endif>{{ $item->label }}</a>
        @endif
    @endforeach
    <a class="desktop" href="{{ route('cms.archive') }}">归档</a>
    <a href="{{ route('cms.feed') }}">RSS</a>
    <button class="theme" type="button" data-theme-toggle aria-label="切换深浅模式">
        <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.65 17.65l1.42 1.42M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.65 6.35l1.42-1.42"/></svg>
        <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>
    </button>
</nav>
