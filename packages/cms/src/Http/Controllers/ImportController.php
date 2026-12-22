<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Exceptions\ImportInProgressException;
use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Services\HugoImportService;
use AdminFlow\CMS\Services\ImportArchiveService;
use AdminFlow\CMS\Services\ImportPreflightRunner;
use AdminFlow\CMS\Services\ImportPreflightStreamer;
use AdminFlow\CMS\Services\ImportReportPaginator;
use AdminFlow\CMS\Services\ImportSourceResolver;
use AdminFlow\Core\Models\User;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ImportController
{
    public function __construct(
        private readonly HugoImportService $service,
        private readonly ImportArchiveService $archives,
        private readonly ImportSourceResolver $sources,
        private readonly ImportReportPaginator $reports,
        private readonly ImportPreflightRunner $runner,
        private readonly ImportPreflightStreamer $streamer,
    ) {}

    public function index(): View
    {
        Gate::authorize('cms.import.view');

        return view('adminflow-cms::imports.index', [
            'batches' => ImportBatch::query()->latest('id')->paginate(15),
        ]);
    }

    public function show(ImportBatch $batch): View
    {
        Gate::authorize('cms.import.view');

        return view('adminflow-cms::imports.show', ['batch' => $batch]);
    }

    public function create(): View
    {
        Gate::authorize('cms.import.run');
        $this->archives->pruneExpired();

        return view('adminflow-cms::imports.create', [
            'defaultPath' => config('adminflow-cms.import.source_path'),
            'uploadMaxKb' => (int) config('adminflow-cms.import.upload_max_kilobytes'),
        ]);
    }

    public function preflight(Request $request): RedirectResponse|StreamedResponse
    {
        Gate::authorize('cms.import.run');
        $this->archives->pruneExpired();
        $data = $this->validateSource($request);
        if ($request->header('X-Import-Progress') === '1') {
            return $this->streamer->response($request, $data);
        }

        try {
            $batch = $this->runner->run($request, $data);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (ImportInProgressException|InvalidArgumentException $exception) {
            $field = $this->sourceField($data);
            throw ValidationException::withMessages([$field => $exception->getMessage()]);
        } catch (Throwable $exception) {
            report($exception);
            $field = $this->sourceField($data);
            throw ValidationException::withMessages([$field => '预检失败，请检查来源内容或稍后重试。']);
        }

        return redirect()->route('admin.cms.imports.review', $batch);
    }

    public function review(Request $request, ImportBatch $batch): View|RedirectResponse
    {
        Gate::authorize('cms.import.run');
        $redirect = $this->reviewRedirect($batch);
        if ($redirect instanceof RedirectResponse) {
            return $redirect;
        }

        $page = $this->reports->paginate($batch, $request);

        return view('adminflow-cms::imports.review', [
            'batch' => $batch,
            'report' => $page['report'],
            'action' => $page['action'],
        ]);
    }

    public function apply(ImportBatch $batch): RedirectResponse
    {
        Gate::authorize('cms.import.run');
        $redirect = $this->applyRedirect($batch);
        if ($redirect instanceof RedirectResponse) {
            return $redirect;
        }

        $user = Auth::user();
        if (!$user instanceof User) {
            abort(403);
        }

        try {
            $applyBatch = $this->service->run(
                $batch->source_path,
                true,
                $user,
                $batch->source_type,
                $batch->source_name,
                $batch->id,
            );
        } catch (ImportInProgressException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($batch->source_type === ImportBatch::SOURCE_UPLOAD) {
            $this->archives->cleanup($batch->source_path);
        }

        AuditLogger::record(
            action: 'cms.import.batch',
            target: $applyBatch,
            details: ['stats' => $applyBatch->stats],
            userId: $user->id,
        );

        $stats = $applyBatch->stats ?? [];
        $summary = sprintf(
            '导入完成：创建 %d、更新 %d、跳过 %d、冲突 %d、失败 %d。',
            $stats['created'] ?? 0,
            $stats['updated'] ?? 0,
            $stats['skipped'] ?? 0,
            $stats['conflict'] ?? 0,
            $stats['failed'] ?? 0,
        );

        return redirect()
            ->route('admin.cms.imports.show', $applyBatch)
            ->with('success', $summary);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSource(Request $request): array
    {
        $uploadMaxKb = (int) config('adminflow-cms.import.upload_max_kilobytes');

        return $request->validate(
            [
                'source_type' => ['required', Rule::in([ImportBatch::SOURCE_UPLOAD, ImportBatch::SOURCE_PATH])],
                'archive' => [
                    'nullable',
                    'required_if:source_type,' . ImportBatch::SOURCE_UPLOAD,
                    'file',
                    'mimes:zip',
                    'max:' . $uploadMaxKb,
                ],
                'source_path' => [
                    'nullable',
                    'required_if:source_type,' . ImportBatch::SOURCE_PATH,
                    'string',
                    'max:500',
                ],
            ],
            [
                'source_type.required' => '请选择导入来源。',
                'source_type.in' => '请选择有效的导入来源。',
                'archive.required_if' => '请选择 Hugo 源目录 ZIP 压缩包。',
                'archive.file' => '上传的 ZIP 文件无效。',
                'archive.mimes' => '仅支持 ZIP 格式的压缩包。',
                'archive.max' => 'ZIP 压缩包不能超过 ' . intdiv($uploadMaxKb, 1024) . ' MB。',
                'source_path.required_if' => '请输入服务器上的 Hugo 源目录。',
                'source_path.max' => '服务器目录不能超过 500 个字符。',
            ],
            [
                'source_type' => '导入来源',
                'archive' => 'ZIP 压缩包',
                'source_path' => '服务器目录',
            ],
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function sourceField(array $data): string
    {
        return (string) $data['source_type'] === ImportBatch::SOURCE_UPLOAD ? 'archive' : 'source_path';
    }

    private function reviewRedirect(ImportBatch $batch): ?RedirectResponse
    {
        if ($batch->mode !== ImportBatch::MODE_DRY_RUN || $batch->status !== ImportBatch::STATUS_COMPLETED) {
            return redirect()
                ->route('admin.cms.imports.show', $batch)
                ->with('error', '只有已完成的预检批次可以确认导入。');
        }

        $applied = ImportBatch::query()->where('source_batch_id', $batch->id)->first();
        if ($applied !== null) {
            return redirect()->route('admin.cms.imports.show', $applied)->with('info', '该预检已执行导入。');
        }

        if (!$this->sources->sourceReady($batch)) {
            return redirect()
                ->route('admin.cms.imports.create')
                ->with('error', '来源目录已失效或临时上传已过期，请重新选择来源并执行预检。');
        }

        return null;
    }

    private function applyRedirect(ImportBatch $batch): ?RedirectResponse
    {
        if ($batch->mode !== ImportBatch::MODE_DRY_RUN || $batch->status !== ImportBatch::STATUS_COMPLETED) {
            return redirect()
                ->route('admin.cms.imports.show', $batch)
                ->with('error', '只有已完成的预检批次可以执行导入。');
        }

        $existing = ImportBatch::query()->where('source_batch_id', $batch->id)->first();
        if ($existing !== null) {
            return redirect()
                ->route('admin.cms.imports.show', $existing)
                ->with('error', '该预检已执行导入，请勿重复提交。');
        }

        if (!$this->sources->sourceReady($batch)) {
            return redirect()
                ->route('admin.cms.imports.create')
                ->with('error', '来源目录已失效或临时上传已过期，请重新选择来源并执行预检。');
        }

        return null;
    }
}
