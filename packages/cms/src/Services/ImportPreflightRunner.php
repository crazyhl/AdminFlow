<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\ImportBatch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

final class ImportPreflightRunner
{
    public function __construct(
        private readonly HugoImportService $service,
        private readonly ImportArchiveService $archives,
        private readonly ImportSourceResolver $sources,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @param (Closure(int, int): void)|null $extractProgress
     * @param (Closure(int, int): void)|null $preflightProgress
     */
    public function run(
        Request $request,
        array $data,
        ?Closure $extractProgress = null,
        ?Closure $preflightProgress = null,
    ): ImportBatch {
        $resolved = $this->resolve($request, $data, $extractProgress);

        return $this->execute($resolved, $preflightProgress);
    }

    /**
     * @param array<string, mixed> $data
     * @param (Closure(int, int): void)|null $extractProgress
     * @return array{directory: string, source_type: string, source_name: string, uploaded: bool}
     */
    public function resolve(Request $request, array $data, ?Closure $extractProgress = null): array
    {
        if ((string) $data['source_type'] === ImportBatch::SOURCE_UPLOAD) {
            $file = $request->file('archive');
            if (!$file instanceof UploadedFile) {
                throw ValidationException::withMessages(['archive' => '请选择 Hugo 源目录 ZIP 压缩包。']);
            }

            return $this->sources->resolveUpload($file, $extractProgress);
        }

        return $this->sources->resolvePath((string) $data['source_path']);
    }

    /**
     * @param array{directory: string, source_type: string, source_name: string, uploaded: bool} $resolved
     * @param (Closure(int, int): void)|null $preflightProgress
     */
    public function execute(array $resolved, ?Closure $preflightProgress = null): ImportBatch
    {
        try {
            return $this->service->run(
                $resolved['directory'],
                ImportBatch::MODE_DRY_RUN,
                null,
                $resolved['source_type'],
                $resolved['source_name'],
                null,
                $preflightProgress,
            );
        } catch (Throwable $exception) {
            $this->cleanup($resolved);
            throw $exception;
        }
    }

    /**
     * @param array{directory: string, source_type: string, source_name: string, uploaded: bool} $resolved
     */
    public function cleanup(array $resolved): void
    {
        if ($resolved['uploaded']) {
            $this->archives->cleanup($resolved['directory']);
        }
    }
}
