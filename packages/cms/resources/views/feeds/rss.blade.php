@php echo '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' . PHP_EOL; @endphp
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $settings->site_name }}</title>
        <link>{{ $homeUrl }}</link>
        <description>{{ $settings->site_description ?: $settings->seo_description }}</description>
        <language>zh-CN</language>
        <lastBuildDate>{{ $lastBuildDate->toRfc2822String() }}</lastBuildDate>
        <atom:link href="{{ $feedUrl }}" rel="self" type="application/rss+xml" />
        @foreach($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ route('cms.posts.show', $post->slug) }}</link>
                <guid isPermaLink="true">{{ route('cms.posts.show', $post->slug) }}</guid>
                <pubDate>{{ $post->published_at?->toRfc2822String() }}</pubDate>
                <description>{{ $post->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body_html), 320) }}</description>
                @if($post->category)
                    <category>{{ $post->category->name }}</category>
                @endif
                @foreach($post->tags as $tag)
                    <category>{{ $tag->name }}</category>
                @endforeach
            </item>
        @endforeach
    </channel>
</rss>
