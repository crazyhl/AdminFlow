<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\ImportBatch;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class ImportSourceResolver
{
    public function __construct(
        private readonly ImportArchiveService $archives,
    ) {}

    /**
     * @param (Closure(int, int): void)|null $onProgress
     * @return array{directory: string, source_type: string, source_name: string, uploaded: bool}
     */
    public function resolveUpload(UploadedFile $file, ?Closure $onProgress = null): array
    {
        $stored = $this->archives->store($file, $onProgress);

        return [
            'directory' => $stored['directory'],
            'source_type' => ImportBatch::SOURCE_UPLOAD,
            'source_name' => $stored['filename'],
            'uploaded' => true,
        ];
    }

    /**
     * @return array{directory: string, source_type: string, source_name: string, uploaded: bool}
     */
    public function resolvePath(string $sourcePath): array
    {
        $directory = trim($sourcePath);
        if (!$this->validDirectory($directory)) {
            throw ValidationException::withMessages([
                'source_path' => '服务器目录必须是可读的绝对路径，并包含 content/ 目录。',
            ]);
        }

        return [
            'directory' => $directory,
            'source_type' => ImportBatch::SOURCE_PATH,
            'source_name' => $directory,
            'uploaded' => false,
        ];
    }

    public function sourceReady(ImportBatch $batch): bool
    {
        return $this->validDirectory($batch->source_path);
    }

    private function validDirectory(string $directory): bool
    {
        if (!str_starts_with($directory, '/') || !is_dir($directory)) {
            return false;
        }

        $content = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'content';

        return is_dir($content) && is_readable($content);
    }
}
