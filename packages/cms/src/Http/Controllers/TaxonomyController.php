<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class TaxonomyController extends Controller
{
    public function index(Request $request, string $kind): View|Response
    {
        Gate::authorize('viewAny', Post::class);

        $input = $request->query('search');
        $search = is_string($input) ? trim(mb_substr($input, 0, 100)) : '';
        $relation = $kind === TaxonomyTerm::CATEGORY ? 'categorizedPosts' : 'taggedPosts';
        $baseQuery = TaxonomyTerm::query()
            ->where('kind', $kind)
            ->withCount($relation . ' as posts_count')
            ->when($search !== '', static fn($query) => $query->where(static fn($filter) => $filter->where(
                'name',
                'like',
                "%{$search}%",
            )->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('name')
            ->orderBy('id');

        $appends = $search !== '' ? ['search' => $search] : [];
        $terms = (clone $baseQuery)->paginate(15)->appends($appends);
        $pageAdjusted = false;
        if ($terms->currentPage() > $terms->lastPage()) {
            $terms = $baseQuery->paginate(15, page: $terms->lastPage())->appends($appends);
            $pageAdjusted = true;
        }

        $isPartial = $request->hasHeader('HX-Request') && !$request->hasHeader('HX-History-Restore-Request');
        $view = $isPartial ? 'adminflow-cms::taxonomy.panel' : 'adminflow-cms::taxonomy.index';
        $data = [
            'terms' => $terms,
            'kind' => $kind,
            'label' => $this->label($kind),
            'search' => $search,
            'newTerm' => new TaxonomyTerm(['kind' => $kind]),
        ];

        if ($isPartial && $pageAdjusted) {
            $params = array_filter(
                [
                    'kind' => $kind,
                    'search' => $search !== '' ? $search : null,
                    'page' => $terms->currentPage() > 1 ? $terms->currentPage() : null,
                ],
                static fn($value): bool => $value !== null,
            );

            return response()->view($view, $data)->header('HX-Replace-Url', route('admin.cms.taxonomy.index', $params));
        }

        return view($view, $data);
    }

    public function save(Request $request, string $kind, ?string $termId = null): Response|RedirectResponse
    {
        Gate::authorize('cms.taxonomy.manage');

        $term = $termId === null
            ? new TaxonomyTerm(['kind' => $kind])
            : TaxonomyTerm::query()->where('kind', $kind)->findOrFail($termId);
        $unique = Rule::unique(TaxonomyTerm::class, 'slug')->where('kind', $kind);
        $mode = $term->exists ? 'update' : 'create';
        if ($term->exists) {
            $unique->ignore($term);
        }

        $data = ['kind' => $kind, 'label' => $this->label($kind), 'term' => $term];
        try {
            $fields = $request->validate([
                'name' => ['required', 'string', 'max:60'],
                'slug' => [
                    'required',
                    'string',
                    'max:72',
                    'regex:/^(?!.*\p{Lu})[\p{L}\p{N}_]+(?:-[\p{L}\p{N}_]+)*$/u',
                    $unique,
                ],
            ], [
                'name.required' => '请输入名称。',
                'name.max' => '名称最多 60 个字符。',
                'slug.required' => '请输入标识。',
                'slug.regex' => '标识只能使用小写字母、中文、数字、下划线和连字符。',
                'slug.max' => '标识最多 72 个字符。',
                'slug.unique' => '该标识已存在，请更换。',
            ]);

            DB::transaction(static function () use ($term, $fields, $mode): void {
                $updatedTerm = $term->exists ? TaxonomyTerm::query()->lockForUpdate()->findOrFail($term->id) : $term;
                $updatedTerm->fill($fields)->saveOrFail();
                AuditLogger::record(action: 'cms.taxonomy.' . $mode, target: $updatedTerm, details: [
                    'kind' => $updatedTerm->kind,
                    'slug' => $updatedTerm->slug,
                ]);
            });
        } catch (ValidationException $e) {
            return $this->formError($request, $data, $e);
        } catch (UniqueConstraintViolationException) {
            return $this->formError($request, $data, ValidationException::withMessages([
                'slug' => '该标识已存在，请更换。',
            ]));
        }

        return $this->saved($request, $kind, $data['label'] . '已保存', 'taxonomy-form-' . ($termId ?? 'new'));
    }

    public function destroy(Request $request, string $kind, string $termId): Response|RedirectResponse
    {
        Gate::authorize('cms.taxonomy.manage');

        DB::transaction(static function () use ($kind, $termId): void {
            $term = TaxonomyTerm::query()->where('kind', $kind)->lockForUpdate()->findOrFail($termId);
            AuditLogger::record(action: 'cms.taxonomy.delete', target: $term, details: [
                'kind' => $term->kind,
                'slug' => $term->slug,
            ]);
            $term->delete();
        });

        return $this->saved($request, $kind, $this->label($kind) . '已删除', 'taxonomy-delete-' . $termId);
    }

    private function label(string $kind): string
    {
        return $kind === TaxonomyTerm::CATEGORY ? '分类' : '标签';
    }

    /** @param array<string, mixed> $data */
    private function formError(Request $request, array $data, ValidationException $e): Response|RedirectResponse
    {
        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::validation(
                'adminflow-cms::taxonomy.form',
                $data + ['taxonomyValidation' => true],
                $e,
                $request,
                ['name', 'slug'],
            );
        }

        HtmxResponse::flashSafeInput($request, ['name', 'slug']);

        return redirect()
            ->route('admin.cms.taxonomy.index', $data['kind'])
            ->withErrors($e->errors())
            ->with('taxonomy_form', $data['term']->id ?? 'new');
    }

    private function saved(Request $request, string $kind, string $message, string $overlay): Response|RedirectResponse
    {
        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast($message, additionalEvents: ['taxonomySaved' => [
                'overlay' => $overlay,
            ]])->header('HX-Reswap', 'none');
        }

        return redirect()->route('admin.cms.taxonomy.index', $kind)->with('success', $message);
    }
}
