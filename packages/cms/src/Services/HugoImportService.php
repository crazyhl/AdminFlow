<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Support\HugoEntryParser;
use AdminFlow\CMS\Support\HugoImportReport;
use AdminFlow\CMS\Support\HugoMediaProcessor;
use AdminFlow\CMS\Support\HugoSourceFinder;
use AdminFlow\Core\Models\User;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Throwable;

final class HugoImportService
{
    public function __construct(
        private readonly HugoSourceFinder $finder,
        private readonly HugoEntryParser $parser,
        private readonly HugoImportReport $report,
        private readonly HugoPostImporter $importer,
        private readonly HugoMediaProcessor $media,
    ) {}

    public function run(string $sourcePath, bool $apply, ?User $author = null): ImportBatch
    {
        $mode = $apply ? ImportBatch::MODE_APPLY : ImportBatch::MODE_DRY_RUN;
        $batch = ImportBatch::query()->create([
            'mode' => $mode,
            'status' => ImportBatch::STATUS_RUNNING,
            'source_path' => $sourcePath,
            'user_id' => $author?->id,
            'started_at' => now(),
        ]);

        try {
            $contentRoot = rtrim($sourcePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'content';
            if (!File::isDirectory($contentRoot)) {
                throw new InvalidArgumentException('找不到 Hugo content 目录：' . $contentRoot);
            }

            $targets = [];
            $report = [];
            foreach ($this->finder->files($contentRoot) as $file) {
                $sourceId = $this->finder->sourceId($contentRoot, $file);
                try {
                    $target = $this->parser->parse($contentRoot, $file, $sourceId);
                    $target['media_count'] = $this->media->count($target);
                    $targets[] = $target;
                } catch (Throwable $exception) {
                    $report[] = $this->report->failed($sourceId, $file, $exception);
                }
            }

            if ($apply) {
                if ($author === null) {
                    throw new InvalidArgumentException('执行导入需要指定作者。');
                }
                foreach ($targets as $target) {
                    try {
                        $report[] = $this->importer->apply($target, $author);
                    } catch (Throwable $exception) {
                        $report[] = $this->report->failure($target, $exception);
                    }
                }
            } else {
                foreach ($targets as $target) {
                    $report[] = $this->report->entry($target);
                }
            }

            $batch->update([
                'status' => ImportBatch::STATUS_COMPLETED,
                'stats' => $this->report->stats($report, $targets),
                'report' => $report,
                'finished_at' => now(),
            ]);

            return $batch->fresh();
        } catch (Throwable $exception) {
            $batch->update([
                'status' => ImportBatch::STATUS_FAILED,
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }
}
