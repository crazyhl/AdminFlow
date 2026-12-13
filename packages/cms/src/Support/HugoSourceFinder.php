<?php

namespace AdminFlow\CMS\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;

final class HugoSourceFinder
{
    /** @return list<SplFileInfo> */
    public function files(string $contentRoot): array
    {
        $files = [];
        foreach (File::allFiles($contentRoot) as $file) {
            $sourceId = $this->sourceId($contentRoot, $file);
            if (!str_ends_with($sourceId, '.md')) {
                continue;
            }
            if (preg_match('/(^|\/)\./', $sourceId) === 1) {
                continue;
            }
            if (!str_starts_with($sourceId, 'posts/') && !str_starts_with($sourceId, 'pages/')) {
                continue;
            }
            $files[] = $file;
        }

        usort($files, static fn(SplFileInfo $a, SplFileInfo $b): int => strcmp($a->getPathname(), $b->getPathname()));

        return $files;
    }

    public function sourceId(string $contentRoot, SplFileInfo $file): string
    {
        $path = $file->getPathname();
        $prefix = rtrim($contentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $relative = Str::startsWith($path, $prefix) ? substr($path, strlen($prefix)) : $path;

        return str_replace('\\', '/', $relative);
    }
}
