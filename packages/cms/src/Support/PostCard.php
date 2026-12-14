<?php

namespace AdminFlow\CMS\Support;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** 列表展示数据只读取已加载的关联，不向模板传递文章正文。 */
final readonly class PostCard
{
    public string $title;
    public string $slug;
    public ?Carbon $published_at;
    public ?string $summary;
    private string $bodyText;
    public ?TaxonomyTerm $category;
    /** @var Collection<int, TaxonomyTerm> */
    public Collection $tags;
    /** @var array{url: ?string, thumbnail: ?string, alt: string, position: string} */
    public array $cover;

    /** 保留手写摘要全文，仅对正文生成的摘要按版面截断。 */
    public function excerpt(int $limit): string
    {
        return $this->summary !== null && $this->summary !== '' ? $this->summary : Str::limit($this->bodyText, $limit);
    }

    public function __construct(Post $post)
    {
        $this->title = $post->title;
        $this->slug = $post->slug;
        $this->published_at = $post->published_at;
        $this->summary = $post->summary;
        $this->bodyText = html_entity_decode(
            strip_tags((string) ($post->body_html ?? '')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        $this->category = $post->relationLoaded('category') ? $post->category : null;
        $this->tags = $post->relationLoaded('tags') ? $post->tags : collect();
        $this->cover = [
            'url' => $post->coverUrl(),
            'thumbnail' => $post->coverThumbnailUrl(),
            'alt' => $post->coverAlt(),
            'position' => $post->coverPosition(),
        ];
    }
}
