<?php

namespace AdminFlow\CMS\Support;

final class HugoTaxonomyMapper
{
    /**
     * @param array<string, mixed> $attributes
     * @return array{0: string|null, 1: list<string>}
     */
    public function map(string $sourceId, array $attributes): array
    {
        /** @var array<string, string> $categoryMap */
        $categoryMap = config('adminflow-cms.import.category_map', []);
        /** @var array<string, string> $tagMap */
        $tagMap = config('adminflow-cms.import.tag_map', []);

        $mappedCategories = $this->mappedCategories($attributes, $categoryMap);
        $categoryName = $mappedCategories[0] ?? $this->uncategorized($sourceId);
        $tagNames = $this->tagNames($attributes, $tagMap, $mappedCategories);

        return [$categoryName, $tagNames];
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, string> $categoryMap
     * @return list<string>
     */
    private function mappedCategories(array $attributes, array $categoryMap): array
    {
        $rawCategories = $attributes['categories'] ?? [];
        if (is_string($rawCategories)) {
            $rawCategories = [$rawCategories];
        }
        $rawCategories = is_array($rawCategories) ? $rawCategories : [];

        $mapped = [];
        foreach ($rawCategories as $rawCategory) {
            $rawCategory = trim((string) $rawCategory);
            if ($rawCategory === '') {
                continue;
            }
            $mapped[] = $categoryMap[mb_strtolower($rawCategory)] ?? $rawCategory;
        }

        return $mapped;
    }

    private function uncategorized(string $sourceId): ?string
    {
        $uncategorized = config('adminflow-cms.import.uncategorized', []);

        return is_array($uncategorized) ? $uncategorized[$sourceId] ?? null : null;
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, string> $tagMap
     * @param list<string> $mappedCategories
     * @return list<string>
     */
    private function tagNames(array $attributes, array $tagMap, array $mappedCategories): array
    {
        $rawTags = $attributes['tags'] ?? [];
        if (is_string($rawTags)) {
            $rawTags = [$rawTags];
        }
        $rawTags = is_array($rawTags) ? $rawTags : [];

        $candidates = array_merge(array_slice($mappedCategories, 1), $rawTags);
        $names = [];
        foreach ($candidates as $rawTag) {
            $rawTag = trim((string) $rawTag);
            if ($rawTag === '') {
                continue;
            }
            $name = trim($tagMap[$rawTag] ?? $rawTag);
            if ($name === '') {
                continue;
            }
            $names[mb_strtolower($name)] = $name;
        }

        return array_values($names);
    }
}
