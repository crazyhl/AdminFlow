<?php

namespace AdminFlow\CMS\Support;

use AdminFlow\CMS\Services\MarkdownService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;

final class HugoEntryParser
{
    public function __construct(
        private readonly MarkdownService $markdown,
        private readonly HugoTaxonomyMapper $taxonomy,
    ) {}

    /** @return array<string, mixed> */
    public function parse(string $contentRoot, SplFileInfo $file, string $sourceId): array
    {
        $contents = File::get($file->getPathname());
        $parsed = HugoFrontMatter::parse($contents);
        $attributes = $parsed['attributes'];
        $body = $parsed['body'];
        $messages = [];

        $title = trim((string) ($attributes['title'] ?? ''));
        if ($title === '') {
            $title = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $messages[] = '缺少标题，已使用文件名。';
        }

        $slugInput = trim((string) ($attributes['slug'] ?? ''));
        if ($slugInput === '') {
            $slugInput = pathinfo($file->getFilename(), PATHINFO_FILENAME);
        }
        $slug = HugoSlugger::slug($slugInput);
        if ($slug === '') {
            $slug = (string) Str::uuid();
            $messages[] = 'slug 为空，已生成 UUID。';
        }

        [$categoryName, $tagNames] = $this->taxonomy->map($sourceId, $attributes);

        $publishedAt = $this->toCarbon(
            $attributes['date'] ?? $attributes['publishDate'] ?? null,
        ) ?? Carbon::createFromTimestamp($file->getMTime());
        $modifiedAt = $this->toCarbon($attributes['updated'] ?? null) ?? Carbon::createFromTimestamp($file->getMTime());

        return [
            'source_id' => $sourceId,
            'source_hash' => hash('sha256', $contents),
            'title' => $title,
            'slug' => $slug,
            'summary' => HugoSummary::extract(
                $attributes,
                $body,
                (int) config('adminflow-cms.import.summary_length', 150),
            ),
            'body_markdown' => $body,
            'body_html' => $this->markdown->render($body),
            'type' => str_starts_with($sourceId, 'pages/') ? 'page' : 'post',
            'status' => (bool) ($attributes['draft'] ?? false) ? 'draft' : 'published',
            'published_at' => $publishedAt->utc(),
            'category_name' => $categoryName,
            'tag_names' => $tagNames,
            'cover_image_url' => null,
            'source_path' => $file->getPathname(),
            'content_root' => $contentRoot,
            'media_count' => 0,
            'warnings' => $messages,
            'source_modified_at' => $modifiedAt,
        ];
    }

    private function toCarbon(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value);
    }
}
