<?php

namespace AdminFlow\CMS\Support;

use InvalidArgumentException;
use Symfony\Component\Yaml\Yaml;

final class HugoFrontMatter
{
    /**
     * @return array{attributes: array<string, mixed>, body: string}
     */
    public static function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);

        if (str_starts_with($contents, '+++')) {
            throw new InvalidArgumentException('仅支持 YAML front matter');
        }

        if (preg_match('/\A---\n(.*?)\n---(?:\n|\z)/s', $contents, $matches) !== 1) {
            throw new InvalidArgumentException('缺少 YAML front matter');
        }

        $attributes = Yaml::parse($matches[1]);
        if (!is_array($attributes)) {
            throw new InvalidArgumentException('YAML front matter 不是有效映射');
        }

        $body = ltrim(substr($contents, strlen($matches[0])), "\n");

        return ['attributes' => $attributes, 'body' => $body];
    }
}
