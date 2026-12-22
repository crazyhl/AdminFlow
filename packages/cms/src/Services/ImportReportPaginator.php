<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\ImportBatch;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

final class ImportReportPaginator
{
    private const ACTIONS = ['created', 'updated', 'skipped', 'conflict', 'failed'];

    private const PER_PAGE = 30;

    /**
     * @return array{report: LengthAwarePaginator, action: string}
     */
    public function paginate(ImportBatch $batch, Request $request): array
    {
        $action = (string) $request->query('action', 'all');
        if (!in_array($action, self::ACTIONS, true)) {
            $action = 'all';
        }

        $items = collect($batch->report ?? []);
        if ($action !== 'all') {
            $items = $items->where('action', $action)->values();
        }

        $page = max(1, (int) $request->query('page', 1));
        $total = $items->count();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $lastPage);
        $query = [];
        if ($action !== 'all') {
            $query['action'] = $action;
        }

        $report = new LengthAwarePaginator(
            $items->forPage($page, self::PER_PAGE)->values(),
            $total,
            self::PER_PAGE,
            $page,
            [
                'path' => route('admin.cms.imports.review', $batch),
                'query' => $query,
            ],
        );

        return ['report' => $report, 'action' => $action];
    }
}
