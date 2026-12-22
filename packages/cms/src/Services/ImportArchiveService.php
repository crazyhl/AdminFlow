<?php

namespace AdminFlow\CMS\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use ZipArchive;

final class ImportArchiveService
{
    public function __construct(
        private readonly ImportArchiveEntryInspector $inspector,
        private readonly ImportArchiveExtractor $extractor,
    ) {}

    /**
     * @param (Closure(int, int): void)|null $onProgress
     * @return array{directory: string, filename: string}
     */
    public function store(UploadedFile $file, ?Closure $onProgress = null): array
    {
        $zip = new ZipArchive();
        if ($zip->open((string) $file->getRealPath()) !== true) {
            $this->fail('ZIP 压缩包无法打开，请确认文件完整。');
        }

        $base = $this->baseDirectory();
        if (!is_dir($base)) {
            mkdir($base, 0o750, true);
        }

        $directory = $base . DIRECTORY_SEPARATOR . Str::uuid()->toString();
        if (!mkdir($directory, 0o750, true)) {
            $zip->close();
            $this->fail('无法创建临时导入目录。');
        }

        try {
            $inspected = $this->inspector->inspect($zip);
            $this->extractor->extract($zip, $directory, $inspected['entries'], $inspected['prefix'], $onProgress);

            if (!is_dir($directory . DIRECTORY_SEPARATOR . 'content')) {
                $this->fail('ZIP 内未找到 content 目录，请上传 Hugo 项目根目录或包含 content/ 的压缩包。');
            }

            return [
                'directory' => $directory,
                'filename' => $this->safeFilename($file),
            ];
        } catch (Throwable $exception) {
            $this->cleanup($directory);
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            $this->fail('ZIP 压缩包解压失败，请检查文件内容。');
        } finally {
            $zip->close();
        }
    }

    public function cleanup(string $directory): void
    {
        $base = realpath($this->baseDirectory());
        $target = realpath($directory);
        if ($base === false || $target === false || $target === $base) {
            return;
        }

        if (!str_starts_with($target, $base . DIRECTORY_SEPARATOR)) {
            return;
        }

        File::deleteDirectory($target);
    }

    public function pruneExpired(): void
    {
        $base = $this->baseDirectory();
        if (!is_dir($base)) {
            return;
        }

        $hours = (int) config('adminflow-cms.import.temporary_ttl_hours');
        if ($hours <= 0) {
            return;
        }

        $cutoff = now()->subHours($hours)->getTimestamp();
        foreach (File::directories($base) as $directory) {
            $mtime = filemtime($directory);
            if ($mtime !== false && $mtime < $cutoff) {
                $this->cleanup($directory);
            }
        }
    }

    private function safeFilename(UploadedFile $file): string
    {
        $raw = (string) $file->getClientOriginalName();
        $name = basename(str_replace('\\', '/', $raw));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $name);
        $name = trim($name);
        if ($name === '') {
            return 'hugo.zip';
        }

        return mb_substr($name, 0, 255);
    }

    private function baseDirectory(): string
    {
        return Storage::disk('local')->path('cms/imports');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }
}
