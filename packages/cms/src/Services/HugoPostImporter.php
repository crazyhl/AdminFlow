<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Support\HugoMediaProcessor;
use AdminFlow\CMS\Support\HugoPostFingerprint;
use AdminFlow\CMS\Support\HugoSlugger;
use AdminFlow\Core\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class HugoPostImporter
{
    public function __construct(
        private readonly HugoMediaProcessor $media,
    ) {}

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    public function apply(array $target, User $author): array
    {
        return DB::transaction(function () use ($target, $author): array {
            /** @var Post|null $post */
            $post = Post::query()->where('source_id', $target['source_id'])->lockForUpdate()->first();

            if ($post !== null && $post->source_hash === $target['source_hash']) {
                return $this->entry($target, 'skipped', $post);
            }

            if ($post !== null && !$this->isUnmodified($post)) {
                return $this->entry($target, 'conflict', $post, ['CMS 已人工修改，跳过并保留 CMS 版本。']);
            }

            $slugOwner = Post::query()
                ->where('slug', $target['slug'])
                ->when($post !== null, static fn($query) => $query->whereKeyNot($post->id))
                ->first();
            if ($slugOwner !== null) {
                return $this->entry($target, 'conflict', $post, ['slug 已被其他文章占用。']);
            }

            $processed = $this->media->process($target);
            $target['body_markdown'] = $processed['body_markdown'];
            $target['body_html'] = $processed['body_html'];
            $target['warnings'] = array_merge($target['warnings'], $processed['warnings']);

            $category = $target['category_name'] === null
                ? null
                : $this->term(TaxonomyTerm::CATEGORY, $target['category_name']);
            $tags = array_map(fn(string $name): TaxonomyTerm => $this->term(
                TaxonomyTerm::TAG,
                $name,
            ), $target['tag_names']);

            $action = $post === null ? 'created' : 'updated';
            $post = $post === null
                ? $this->createPost($target, $author, $category)
                : $this->updatePost($post, $target, $category);

            $post->tags()->sync(array_map(static fn(TaxonomyTerm $term): int => $term->id, $tags));
            $post->forceFill(['imported_hash' => HugoPostFingerprint::hash($post)])->saveQuietly();

            return $this->entry($target, $action, $post->fresh(), [], $processed['media']);
        });
    }

    private function isUnmodified(Post $post): bool
    {
        if ($post->imported_hash === null) {
            return false;
        }

        return hash_equals($post->imported_hash, HugoPostFingerprint::hash($post));
    }

    /**
     * @param array<string, mixed> $target
     */
    private function createPost(array $target, User $author, ?TaxonomyTerm $category): Post
    {
        $post = Post::query()->create($this->postAttributes($target, $category) + ['user_id' => $author->id]);
        $post->forceFill(['created_at' => $target['published_at']])->saveQuietly();

        return $post;
    }

    /**
     * @param array<string, mixed> $target
     */
    private function updatePost(Post $post, array $target, ?TaxonomyTerm $category): Post
    {
        $post->fill($this->postAttributes($target, $category))->save();

        return $post;
    }

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    private function postAttributes(array $target, ?TaxonomyTerm $category): array
    {
        return [
            'category_id' => $category?->id,
            'title' => $target['title'],
            'slug' => $target['slug'],
            'summary' => $target['summary'],
            'body_markdown' => $target['body_markdown'],
            'body_html' => $target['body_html'],
            'type' => $target['type'],
            'status' => $target['status'],
            'published_at' => $target['published_at'],
            'cover_image_url' => $target['cover_image_url'],
            'source_id' => $target['source_id'],
            'source_hash' => $target['source_hash'],
            'source_modified_at' => $target['source_modified_at'],
        ];
    }

    private function term(string $kind, string $name): TaxonomyTerm
    {
        $name = mb_substr(trim($name), 0, 60);
        $slug = HugoSlugger::slug($name);
        if ($slug === '') {
            throw new RuntimeException('词条名称为空，无法生成标识：' . $name);
        }

        try {
            return TaxonomyTerm::query()->firstOrCreate(['kind' => $kind, 'slug' => $slug], ['name' => $name]);
        } catch (UniqueConstraintViolationException) {
            $term = TaxonomyTerm::query()->where(['kind' => $kind, 'slug' => $slug])->first();
            if ($term === null) {
                throw new RuntimeException('词条写入竞态失败：' . $name);
            }

            return $term;
        }
    }

    /**
     * @param array<string, mixed> $target
     * @param list<string> $messages
     * @return array<string, mixed>
     */
    private function entry(array $target, string $action, ?Post $post, array $messages = [], int $media = 0): array
    {
        $messages = array_merge($target['warnings'], $messages);

        return [
            'source_id' => $target['source_id'],
            'title' => $target['title'],
            'action' => $action,
            'post_id' => $post?->id,
            'slug' => $target['slug'],
            'messages' => $messages,
            'media' => $media,
        ];
    }
}
