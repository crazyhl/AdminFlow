<?php

namespace AdminFlow\CMS\Support;

use AdminFlow\CMS\Models\Post;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

final class HugoImportReport
{
    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    public function entry(array $target): array
    {
        /** @var Post|null $post */
        $post = Post::query()->where('source_id', $target['source_id'])->first();
        if ($post === null) {
            return $this->reportEntry($target, 'created', null, $target['warnings']);
        }

        if ($post->source_hash === $target['source_hash']) {
            return $this->reportEntry($target, 'skipped', $post, $target['warnings']);
        }

        if ($post->imported_hash !== null && hash_equals($post->imported_hash, HugoPostFingerprint::hash($post))) {
            return $this->reportEntry($target, 'updated', $post, $target['warnings']);
        }

        $messages = $target['warnings'];
        $messages[] = 'CMS 已人工修改，跳过并保留 CMS 版本。';

        return $this->reportEntry($target, 'conflict', $post, $messages);
    }

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    public function failure(array $target, Throwable $exception): array
    {
        return [
            'source_id' => $target['source_id'],
            'title' => $target['title'],
            'action' => 'failed',
            'post_id' => null,
            'slug' => $target['slug'],
            'messages' => array_merge($target['warnings'], [$exception->getMessage()]),
        ];
    }

    /** @return array<string, mixed> */
    public function failed(string $sourceId, SplFileInfo $file, Throwable $exception): array
    {
        return [
            'source_id' => $sourceId,
            'title' => pathinfo($file->getFilename(), PATHINFO_FILENAME),
            'action' => 'failed',
            'post_id' => null,
            'slug' => null,
            'messages' => [$exception->getMessage()],
        ];
    }

    /**
     * @param list<array<string, mixed>> $report
     * @param list<array<string, mixed>> $targets
     * @return array<string, int>
     */
    public function stats(array $report, array $targets): array
    {
        $stats = [
            'total' => count($report),
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'conflict' => 0,
            'failed' => 0,
            'warnings' => 0,
            'categories' => 0,
            'tags' => 0,
            'media' => 0,
        ];

        foreach ($report as $entry) {
            $action = $entry['action'];
            if (in_array($action, ['created', 'updated', 'skipped', 'conflict', 'failed'], true)) {
                $stats[$action]++;
            }
            $stats['warnings'] += count($entry['messages']);
            $stats['media'] += (int) ($entry['media'] ?? 0);
        }

        $categories = [];
        $tags = [];
        foreach ($targets as $target) {
            if ($target['category_name'] !== null) {
                $categories[$target['category_name']] = true;
            }
            foreach ($target['tag_names'] as $tag) {
                $tags[$tag] = true;
            }
        }
        $stats['categories'] = count($categories);
        $stats['tags'] = count($tags);

        return $stats;
    }

    /**
     * @param array<string, mixed> $target
     * @param list<string> $messages
     * @return array<string, mixed>
     */
    private function reportEntry(array $target, string $action, ?Post $post, array $messages): array
    {
        return [
            'source_id' => $target['source_id'],
            'title' => $target['title'],
            'action' => $action,
            'post_id' => $post?->id,
            'slug' => $target['slug'],
            'messages' => $messages,
            'media' => (int) ($target['media_count'] ?? 0),
        ];
    }
}
