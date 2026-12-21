<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\Concerns\AppliesPostUpdates;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PostDataResolver
{
    use AppliesPostUpdates;

    /**
     * 解析内容类型枚举
     */
    public function resolveType(mixed $type): PostType
    {
        return $type instanceof PostType ? $type : PostType::tryFrom((string) $type) ?? PostType::POST;
    }

    /**
     * 解析状态枚举
     */
    public function resolveStatus(mixed $status): PostStatus
    {
        return $status instanceof PostStatus ? $status : PostStatus::tryFrom((string) $status) ?? PostStatus::DRAFT;
    }

    /**
     * 解析发布时间
     */
    public function resolvePublishedAt(PostStatus $status, mixed $publishedAt, ?Carbon $fallback = null): ?Carbon
    {
        if (!empty($publishedAt)) {
            return Carbon::parse($publishedAt);
        }

        if ($status === PostStatus::PUBLISHED) {
            return $fallback ?? Carbon::now();
        }

        return null;
    }

    /**
     * 解析更新时最终写入数据库的发布时间
     *
     * 仅当提交值与表单回填格式 Y-m-d H:i 完全一致（即分钟精度显示值未改动）时沿用库内原值，
     * 保留数据库原有的秒，避免无发布权限的普通保存把 :42 秒静默抹成 :00。
     */
    public function resolveUpdatedPublishedAt(Post $post, PostStatus $status, mixed $publishedAt): ?Carbon
    {
        if ($this->isUnchangedFormValue($post, $publishedAt)) {
            return $post->published_at;
        }

        return $this->resolvePublishedAt($status, $publishedAt, $post->published_at);
    }

    /**
     * 判断提交值是否等于表单回填的分钟精度原值
     */
    private function isUnchangedFormValue(Post $post, mixed $publishedAt): bool
    {
        if (!is_string($publishedAt) || $post->published_at === null) {
            return false;
        }

        return $publishedAt === $post->published_at->format('Y-m-d H:i');
    }

    /**
     * 解析新建内容固定链接（手填原样校验占用，留空按标题自动生成）
     *
     * @throws ValidationException
     */
    public function resolveCreateSlug(string $title, ?string $customSlug, PostSlugService $slugService): string
    {
        if ($customSlug === null || trim($customSlug) === '') {
            return $slugService->generate($title, null);
        }

        $slug = trim($customSlug);
        if (Post::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => '该固定链接已被其他内容占用，请更换',
            ]);
        }

        return $slug;
    }

    /**
     * 提前渲染 Markdown 正文，缩短写操作数据库行锁持有时间
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function preRenderMarkdown(array $data, MarkdownService $markdownService): array
    {
        if (isset($data['body_markdown'])) {
            $data['body_html'] = $markdownService->render((string) $data['body_markdown']);
        }

        return $data;
    }

    /**
     * 解析新建文章所需的基础属性
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function resolveCreateAttributes(
        array $data,
        \AdminFlow\Core\Models\User $author,
        ?string $customSlug,
        PostSlugService $slugService,
    ): array {
        $status = $this->resolveStatus($data['status'] ?? null);

        return (
            PostCoverResolver::createAttributes($data)
            + [
                'user_id' => $author->id,
                'category_id' => $data['category_id'] ?? null,
                'title' => trim($data['title']),
                'slug' => $this->resolveCreateSlug($data['title'], $customSlug, $slugService),
                'summary' => $this->resolveNullableString($data['summary'] ?? null),
                'seo_title' => $this->resolveNullableString($data['seo_title'] ?? null),
                'seo_description' => $this->resolveNullableString($data['seo_description'] ?? null),
                'body_markdown' => (string) ($data['body_markdown'] ?? ''),
                'body_html' => (string) ($data['body_html'] ?? ''),
                'type' => $this->resolveType($data['type'] ?? null),
                'status' => $status,
                'published_at' => $this->resolvePublishedAt($status, $data['published_at'] ?? null),
                'is_pinned' => (bool) ($data['is_pinned'] ?? false),
                'allow_comments' => (bool) ($data['allow_comments'] ?? true),
                'lock_version' => 1,
            ]
        );
    }

    private function resolveNullableString(mixed $value): ?string
    {
        return $value !== null && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
