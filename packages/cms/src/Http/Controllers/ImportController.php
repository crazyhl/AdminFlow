<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\ImportBatch;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

final class ImportController
{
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
}
