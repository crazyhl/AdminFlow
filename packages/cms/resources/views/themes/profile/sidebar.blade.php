@php($latestPost = $latest ?? $posts->getCollection()->first())
<aside class="profile" id="about">
    <div class="monogram" aria-hidden="true">{{ mb_substr($settings->site_name, 0, 1) }}</div>
    <h1>{{ $settings->site_name }}</h1>
    <p class="role">独立博客 · {{ $settings->seo_title ?: '记录与发布' }}</p>
    @if($settings->site_description)
        <p class="bio">{{ $settings->site_description }}</p>
    @endif
    <section class="profile-section">
        <h2>现在</h2>
        <ul class="now">
            <li><b>已发布</b> {{ $posts->total() }} 篇文章</li>
            @if($latestPost)
                <li><b>刚更新</b> {{ \Illuminate\Support\Str::limit($latestPost->title, 22) }}</li>
            @endif
            <li><b>订阅</b> <a href="{{ route('cms.feed') }}">RSS</a></li>
        </ul>
    </section>
    @php($profileTags = $posts->getCollection()->flatMap(static fn($post) => $post->tags)->unique('id')->take(6))
    @if($profileTags->isNotEmpty())
        <section class="profile-section" id="tags">
            <h2>常写</h2>
            <div class="links">
                @foreach($profileTags as $tag)
                    <a href="{{ route('cms.tags.show', $tag->slug) }}">{{ $tag->name }}</a>
                @endforeach
            </div>
        </section>
    @endif
    <section class="profile-section">
        <h2>找到我</h2>
        <div class="links">
            <a href="{{ route('cms.archive') }}">归档</a>
            <a href="{{ route('cms.feed') }}">RSS</a>
        </div>
    </section>
</aside>
