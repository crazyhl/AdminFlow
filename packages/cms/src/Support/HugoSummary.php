<?php

namespace AdminFlow\CMS\Support;

final class HugoSummary
{
    /**
     * @param array<string, mixed> $attributes
     */
    public static function extract(array $attributes, string $body, int $limit = 150): ?string
    {
        $summary = trim((string) ($attributes['summary'] ?? ''));
        if ($summary !== '') {
            return $summary;
        }

        if (preg_match('/<!--\s*more\s*-->/i', $body, $matches, PREG_OFFSET_CAPTURE) === 1) {
            $text = self::clean(substr($body, 0, $matches[0][1]));

            return self::truncate($text, $limit);
        }

        $body = preg_replace('/```.*?```/s', '', $body) ?? $body;
        $paragraphs = preg_split('/\n\s*\n/', $body);
        if ($paragraphs === false) {
            $paragraphs = [];
        }

        $text = '';
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '' || self::isSkippable($paragraph)) {
                continue;
            }

            $cleaned = self::clean($paragraph);
            if ($cleaned === '') {
                continue;
            }

            $text = $text === '' ? $cleaned : $text . ' ' . $cleaned;
            if (mb_strlen($text, 'UTF-8') >= 60) {
                break;
            }
        }

        return self::truncate($text, $limit);
    }

    private static function isSkippable(string $paragraph): bool
    {
        if (preg_match('/^#{1,6}\s/u', $paragraph) === 1) {
            return true;
        }

        if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/u', $paragraph) === 1) {
            return true;
        }

        if (preg_match('/^!\[[^\]]*\]\([^)]*\)$/u', $paragraph) === 1) {
            return true;
        }

        return strip_tags($paragraph) === '';
    }

    private static function clean(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/u', '', $text) ?? $text;
        $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/u', '$1', $text) ?? $text;
        $text = preg_replace('/`([^`]*)`/u', '$1', $text) ?? $text;
        $text = preg_replace('/[*_~]{1,3}/u', '', $text) ?? $text;
        $text = preg_replace('/^>\s*/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private static function truncate(string $text, int $limit): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        if (mb_strlen($text, 'UTF-8') > $limit) {
            return mb_substr($text, 0, $limit, 'UTF-8') . '…';
        }

        return $text;
    }
}
