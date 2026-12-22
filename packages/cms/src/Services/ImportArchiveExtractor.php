<?php

namespace AdminFlow\CMS\Services;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class ImportArchiveExtractor
{
    /**
     * @param list<array{raw: string, name: string, directory: bool}> $entries
     */
    public function extract(
        ZipArchive $zip,
        string $directory,
        array $entries,
        string $prefix,
        ?Closure $onProgress = null,
    ): void {
        $maxBytes = (int) config('adminflow-cms.import.archive_max_kilobytes') * 1024;
        $written = 0;
        $processed = 0;
        $total = count($entries);

        foreach ($entries as $entry) {
            $name = $entry['name'];
            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
            }

            if ($name === '') {
                $processed++;
                if ($onProgress !== null) {
                    $onProgress($processed, $total);
                }
                continue;
            }

            $target = $this->targetPath($directory, $name);
            if ($entry['directory']) {
                File::ensureDirectoryExists($target);
                $processed++;
                if ($onProgress !== null) {
                    $onProgress($processed, $total);
                }
                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            $written += $this->writeEntry($zip, $entry['raw'], $target, $maxBytes - $written);
            $processed++;
            if ($onProgress !== null) {
                $onProgress($processed, $total);
            }
        }
    }

    private function targetPath(string $directory, string $name): string
    {
        $target = $directory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, rtrim($name, '/'));
        $base = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($target, $base)) {
            $this->fail('ZIP 压缩包包含不安全的路径。');
        }

        return $target;
    }

    private function writeEntry(ZipArchive $zip, string $rawName, string $target, int $remaining): int
    {
        if ($remaining < 0) {
            $this->fail('ZIP 解压后大小超过限制。');
        }

        $source = $zip->getStream($rawName);
        if ($source === false) {
            $this->fail('ZIP 压缩包条目无法读取。');
        }

        $output = fopen($target, 'wb');
        if ($output === false) {
            fclose($source);
            $this->fail('无法写入临时导入文件。');
        }

        $written = 0;
        try {
            while (!feof($source)) {
                $chunk = fread($source, 65_536);
                if ($chunk === false) {
                    $this->fail('ZIP 压缩包条目读取失败。');
                }

                $written += strlen($chunk);
                if ($written > $remaining) {
                    $this->fail('ZIP 解压后大小超过限制。');
                }

                if (fwrite($output, $chunk) === false) {
                    $this->fail('无法写入临时导入文件。');
                }
            }
        } finally {
            fclose($source);
            fclose($output);
        }

        return $written;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }
}
