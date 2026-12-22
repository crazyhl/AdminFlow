<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Exceptions\ImportInProgressException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ImportPreflightStreamer
{
    public function __construct(
        private readonly ImportPreflightRunner $runner,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public function response(Request $request, array $data): StreamedResponse
    {
        return response()->stream(
            function () use ($request, $data): void {
                $this->stream($request, $data);
            },
            200,
            [
                'Content-Type' => 'application/x-ndjson; charset=UTF-8',
                'Cache-Control' => 'no-cache, no-store',
                'X-Accel-Buffering' => 'no',
            ],
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function stream(Request $request, array $data): void
    {
        $uploaded = (string) $data['source_type'] === \AdminFlow\CMS\Models\ImportBatch::SOURCE_UPLOAD;
        $resolved = null;

        try {
            if ($uploaded) {
                $this->emit(['stage' => 'extract', 'done' => 0, 'total' => 0]);
            }
            $resolved = $this->runner->resolve($request, $data, $uploaded ? $this->progress('extract') : null);
            $this->emit(['stage' => 'preflight', 'done' => 0, 'total' => 0]);
            $batch = $this->runner->execute($resolved, $this->progress('preflight'));
            $this->emit(['stage' => 'done', 'redirect' => route('admin.cms.imports.review', $batch)]);
        } catch (Throwable $exception) {
            if ($resolved !== null) {
                $this->runner->cleanup($resolved);
            }
            $this->emit(['stage' => 'error', 'message' => $this->message($exception)]);
        }
    }

    private function progress(string $stage): Closure
    {
        $lastPercent = -1;

        return function (int $done, int $total) use ($stage, &$lastPercent): void {
            if ($total <= 0) {
                return;
            }
            $percent = (int) floor(($done / $total) * 100);
            if ($done < $total && $percent === $lastPercent) {
                return;
            }
            $lastPercent = $percent;
            $this->emit(['stage' => $stage, 'done' => $done, 'total' => $total, 'percent' => $percent]);
        };
    }

    /**
     * @param array<string, mixed> $event
     */
    private function emit(array $event): void
    {
        echo json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }

    private function message(Throwable $exception): string
    {
        if ($exception instanceof ValidationException) {
            $message = collect($exception->errors())->flatten()->first();
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        if ($exception instanceof ImportInProgressException || $exception instanceof InvalidArgumentException) {
            return $exception->getMessage();
        }

        report($exception);

        return '预检失败，请检查来源内容或稍后重试。';
    }
}
