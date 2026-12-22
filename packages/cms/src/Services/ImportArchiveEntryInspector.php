<?php

namespace AdminFlow\CMS\Services;

use Illuminate\Validation\ValidationException;
use ZipArchive;

final class ImportArchiveEntryInspector
{
    public function __construct(
        private readonly ImportArchiveLayoutDetector $layout,
    ) {}

    /**
     * @return array{entries: list<array{raw: string, name: string, directory: bool}>, prefix: string}
     */
    public function inspect(ZipArchive $zip): array
    {
        $maxEntries = (int) config('adminflow-cms.import.archive_max_entries');
        $maxBytes = (int) config('adminflow-cms.import.archive_max_kilobytes') * 1024;
        if ($zip->numFiles > $maxEntries) {
            $this->fail('ZIP 压缩包包含过多文件，已超过限制。');
        }

        $entries = [];
        $totalBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            if ($stat === false) {
                $this->fail('ZIP 压缩包条目损坏。');
            }

            $raw = (string) ($stat['name'] ?? '');
            $name = str_replace('\\', '/', $raw);
            if ($name === '' || $this->ignored($name)) {
                continue;
            }

            $this->validateEntryName($name);
            if (!$this->supportedType($zip, $index)) {
                $this->fail('ZIP 压缩包包含符号链接或不支持的条目类型。');
            }

            $isDirectory = str_ends_with($raw, '/');
            if (!$isDirectory) {
                $totalBytes += (int) ($stat['size'] ?? 0);
                if ($totalBytes > $maxBytes) {
                    $this->fail('ZIP 解压后大小超过限制。');
                }
            }

            $entries[] = ['raw' => $raw, 'name' => $name, 'directory' => $isDirectory];
        }

        if ($entries === []) {
            $this->fail('ZIP 压缩包为空。');
        }

        return ['entries' => $entries, 'prefix' => $this->layout->prefix($entries)];
    }

    private function validateEntryName(string $name): void
    {
        if (str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:\//', $name) === 1) {
            $this->fail('ZIP 压缩包包含不安全的路径。');
        }

        foreach (explode('/', rtrim($name, '/')) as $segment) {
            if (!($segment === '' || $segment === '..')) {
                continue;
            }

            $this->fail('ZIP 压缩包包含不安全的路径。');
        }
    }

    private function supportedType(ZipArchive $zip, int $index): bool
    {
        if (!$zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
            return true;
        }

        if ($opsys !== ZipArchive::OPSYS_UNIX) {
            return true;
        }

        $type = ($attributes >> 16) & 0o170_000;

        return $type === 0 || $type === 0o100_000 || $type === 0o040_000;
    }

    private function ignored(string $name): bool
    {
        return str_starts_with($name, '__MACOSX/') || basename($name) === '.DS_Store' || $name === '.DS_Store';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }
}
