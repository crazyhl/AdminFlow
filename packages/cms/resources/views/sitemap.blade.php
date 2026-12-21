@php echo '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' . PHP_EOL; @endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('cms.home') }}</loc>
        @if($homeLastmod)<lastmod>{{ $homeLastmod->toAtomString() }}</lastmod>@endif
    </url>
    <url>
        <loc>{{ route('cms.archive') }}</loc>
        @if($archiveLastmod)<lastmod>{{ $archiveLastmod->toAtomString() }}</lastmod>@endif
    </url>
    @foreach($posts as $post)
        <url>
            <loc>{{ route('cms.posts.show', $post->slug) }}</loc>
            @if($post->updated_at)
                <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach
    @foreach($pages as $page)
        <url>
            <loc>{{ route('cms.pages.show', $page->slug) }}</loc>
            @if($page->updated_at)
                <lastmod>{{ $page->updated_at->toAtomString() }}</lastmod>
            @endif
        </url>
    @endforeach
    @foreach($terms as $term)
        <url>
            <loc>{{ $term->kind === \AdminFlow\CMS\Models\TaxonomyTerm::CATEGORY ? route('cms.categories.show', $term->slug) : route('cms.tags.show', $term->slug) }}</loc>
            @if($term->lastmod)<lastmod>{{ $term->lastmod->toAtomString() }}</lastmod>@endif
        </url>
    @endforeach
</urlset>
