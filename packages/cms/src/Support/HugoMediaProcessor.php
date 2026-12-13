<?php

namespace AdminFlow\CMS\Support;

use AdminFlow\CMS\Services\MarkdownService;
use AdminFlow\CMS\Services\MediaService;
use Illuminate\Support\Facades\File;
use Throwable;

final class HugoMediaProcessor
{
    private const SKIP_FENCES = '^[ ]{0,3}(?<fence>`{3,}|\x7e{3,})[^\n]*\n(?s:.*?)(?:^[ ]{0,3}\k<fence>[`\x7e]*[ \t]*$|\z)(*SKIP)(*F)|';

    private const MARKDOWN_IMAGE = '/' . self::SKIP_FENCES . '!\[([^\]]*)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/um';

    private const HTML_IMAGE = '/' . self::SKIP_FENCES . '<img\b[^>]*\ssrc=(["\'])(.*?)\2[^>]*>/ium';

    public function __construct(
        private readonly MediaService $media,
        private readonly MarkdownService $markdown,
    ) {}

    /** @param array<string, mixed> $target */
    public function count(array $target): int
    {
        $references = $this->references($target['body_markdown']);
        $count = 0;
        foreach ($references as $reference) {
            if ($this->isRemote($reference)) {
                continue;
            }

            $count++;
        }

        return $count;
    }

    /**
     * @param array<string, mixed> $target
     * @return array{body_markdown: string, body_html: string, media: int, warnings: list<string>}
     */
    public function process(array $target): array
    {
        $warnings = [];
        $cache = [];
        $media = 0;

        $replace = function (string $reference) use ($target, &$warnings, &$cache, &$media): string {
            if ($this->isRemote($reference)) {
                return $reference;
            }

            $path = $this->resolve($target, $reference);
            if ($path === null) {
                $warnings[] = '本地图片不存在：' . $reference;

                return $reference;
            }

            if (isset($cache[$path])) {
                return $cache[$path];
            }

            try {
                $result = $this->media->importFile($path);
            } catch (Throwable $exception) {
                $warnings[] = '图片导入失败：' . $reference . '（' . $exception->getMessage() . '）';

                return $reference;
            }

            $url = route('cms.media.original', ['image' => $result['image']->id], absolute: false);
            $cache[$path] = $url;
            $media++;

            return $url;
        };

        $markdown =
            preg_replace_callback(
                self::MARKDOWN_IMAGE,
                static fn(array $matches): string => str_replace(
                    '](' . $matches[3],
                    '](' . $replace($matches[3]),
                    $matches[0],
                ),
                $target['body_markdown'],
            ) ?? $target['body_markdown'];

        $markdown =
            preg_replace_callback(
                self::HTML_IMAGE,
                static function (array $matches) use ($replace): string {
                    $quoted = 'src=' . $matches[2] . $matches[3] . $matches[2];

                    return str_replace(
                        $quoted,
                        'src=' . $matches[2] . $replace($matches[3]) . $matches[2],
                        $matches[0],
                    );
                },
                $markdown,
            ) ?? $markdown;

        return [
            'body_markdown' => $markdown,
            'body_html' => $this->markdown->render($markdown),
            'media' => $media,
            'warnings' => $warnings,
        ];
    }

    /** @return list<string> */
    private function references(string $markdown): array
    {
        $references = [];
        if (preg_match_all(self::MARKDOWN_IMAGE, $markdown, $matches) > 0) {
            $references = array_merge($references, $matches[3]);
        }
        if (preg_match_all(self::HTML_IMAGE, $markdown, $matches) > 0) {
            $references = array_merge($references, $matches[3]);
        }

        return array_values(array_unique($references));
    }

    private function isRemote(string $reference): bool
    {
        return preg_match('/^(?:[a-z][a-z0-9+.-]*:|\/\/)/i', $reference) === 1;
    }

    /** @param array<string, mixed> $target */
    private function resolve(array $target, string $reference): ?string
    {
        $reference = rawurldecode($reference);
        $articleDir = dirname((string) $target['source_path']);
        $contentRoot = (string) $target['content_root'];
        $staticRoot = dirname($contentRoot) . DIRECTORY_SEPARATOR . 'static';

        if (str_starts_with($reference, '/')) {
            $candidates = [$staticRoot . DIRECTORY_SEPARATOR . ltrim($reference, '/')];
        } else {
            $candidates = [
                $articleDir . DIRECTORY_SEPARATOR . $reference,
                $contentRoot . DIRECTORY_SEPARATOR . $reference,
                $staticRoot . DIRECTORY_SEPARATOR . $reference,
            ];
        }

        $roots = [$articleDir, $contentRoot, $staticRoot];
        foreach ($candidates as $candidate) {
            if (!File::isFile($candidate)) {
                continue;
            }

            $real = realpath($candidate);
            if ($real === false) {
                continue;
            }
            foreach ($roots as $root) {
                $realRoot = realpath($root);
                if ($realRoot !== false && str_starts_with($real, $realRoot . DIRECTORY_SEPARATOR)) {
                    return $real;
                }
            }
        }

        return null;
    }
}
