<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use Illuminate\Validation\ValidationException;

final class PostTaxonomy
{
    /** @return array<string, mixed> */
    public static function options(): array
    {
        $terms = TaxonomyTerm::query()->orderBy('name')->orderBy('id')->get()->groupBy('kind');

        return [
            'categories' => $terms->get(TaxonomyTerm::CATEGORY, collect()),
            'tags' => $terms->get(TaxonomyTerm::TAG, collect()),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function syncTags(Post $post, array $data): void
    {
        if (array_key_exists('tag_ids', $data) || ($data['clear_tags'] ?? false)) {
            $post->tags()->sync($data['tag_ids'] ?? []);
        }
    }

    /**
     * 在文章事务内锁住选中的词条，避免校验通过后词条已删除。
     * @param array<string, mixed> $data
     */
    public static function lockSelected(array $data): void
    {
        $expected = [];
        if (isset($data['category_id'])) {
            $expected[(int) $data['category_id']] = TaxonomyTerm::CATEGORY;
        }

        foreach ($data['tag_ids'] ?? [] as $id) {
            if (isset($expected[(int) $id]) && $expected[(int) $id] !== TaxonomyTerm::TAG) {
                throw ValidationException::withMessages(['tag_ids' => '分类不能用作标签。']);
            }

            $expected[(int) $id] = TaxonomyTerm::TAG;
        }

        if ($expected === []) {
            return;
        }

        $terms = TaxonomyTerm::query()
            ->whereKey(array_keys($expected))
            ->orderBy('id')
            ->sharedLock()
            ->pluck('kind', 'id');
        foreach ($expected as $id => $kind) {
            if ($terms->get($id) === $kind) {
                continue;
            }

            $field = $kind === TaxonomyTerm::CATEGORY ? 'category_id' : 'tag_ids';
            throw ValidationException::withMessages([$field => '选中的分类或标签已不可用，请刷新后重新选择。']);
        }
    }
}
