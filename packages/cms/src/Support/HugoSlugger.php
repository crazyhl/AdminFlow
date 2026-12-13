<?php

namespace AdminFlow\CMS\Support;

final class HugoSlugger
{
    public static function slug(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/\s+/u', '-', $value) ?? '';
        $value = preg_replace('/[^\p{L}\p{N}._-]+/u', '', $value) ?? '';
        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/-+/u', '-', $value) ?? '';

        return trim($value, '-');
    }
}
