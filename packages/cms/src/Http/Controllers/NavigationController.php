<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\NavigationService;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class NavigationController extends Controller
{
    public function __construct(
        private readonly NavigationService $navigation,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('cms.site.manage');

        $view = $request->hasHeader('HX-Request') && !$request->hasHeader('HX-History-Restore-Request')
            ? 'adminflow-cms::site.navigation-panel'
            : 'adminflow-cms::site.navigation';

        return view($view, [
            'items' => NavigationItem::query()->with('post')->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function form(Request $request, ?NavigationItem $item = null): View
    {
        Gate::authorize('cms.site.manage');
        $item ??= new NavigationItem();
        $isPartial = $request->hasHeader('HX-Request') && !$request->hasHeader('HX-History-Restore-Request');

        return view($isPartial ? 'adminflow-cms::site.navigation-form' : 'adminflow-cms::site.navigation-form-page', [
            'item' => $item,
            'options' => $this->contentOptions(),
            'standalone' => !$isPartial,
        ]);
    }

    public function save(Request $request, ?NavigationItem $item = null): Response|RedirectResponse
    {
        Gate::authorize('cms.site.manage');
        $item ??= new NavigationItem();

        try {
            $fields = $request->validate(
                [
                    'label' => ['required', 'string', 'max:60'],
                    'kind' => ['required', Rule::in(['content', 'external'])],
                    'post_id' => [
                        'exclude_unless:kind,content',
                        'required',
                        'integer',
                        Rule::exists(Post::class, 'id'),
                    ],
                    'external_url' => [
                        'exclude_unless:kind,external',
                        'bail',
                        'required',
                        'string',
                        'max:500',
                        'url:http,https',
                        static function (string $attribute, string $value, Closure $fail): void {
                            $parts = parse_url($value);
                            if (
                                !is_array($parts)
                                || empty($parts['host'])
                                || isset($parts['user'])
                                || isset($parts['pass'])
                                || str_contains($value, '\\')
                            ) {
                                $fail('请输入有效的 HTTP 或 HTTPS 地址。');
                            }
                        },
                    ],
                ],
                [
                    'label.required' => '请输入导航名称。',
                    'post_id.required' => '请选择已有文章或独立页面。',
                    'post_id.exists' => '所选内容已删除，请重新选择。',
                    'external_url.url' => '请输入有效的 HTTP 或 HTTPS 地址。',
                ],
                ['label' => '导航名称', 'kind' => '链接类型', 'post_id' => '站内内容', 'external_url' => '外部链接'],
            );

            $this->navigation->save($item, [
                'label' => $fields['label'],
                'post_id' => $fields['post_id'] ?? null,
                'external_url' => $fields['external_url'] ?? null,
            ]);
        } catch (ValidationException $exception) {
            return $this->formError($request, $item, $exception);
        }

        return $this->saved($request, '导航项已保存', 'navigation-form-modal');
    }

    public function move(Request $request, NavigationItem $item): Response|RedirectResponse
    {
        Gate::authorize('cms.site.manage');
        $validated = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);
        $this->navigation->move($item, $validated['direction']);

        return $this->saved($request, '导航顺序已更新');
    }

    public function status(Request $request, NavigationItem $item): Response|RedirectResponse
    {
        Gate::authorize('cms.site.manage');
        $request->validate(['is_enabled' => ['required', 'boolean']]);
        try {
            $this->navigation->changeStatus($item, $request->boolean('is_enabled'));
        } catch (ValidationException $exception) {
            $message = $exception->validator->errors()->first();
            if ($request->hasHeader('HX-Request')) {
                return HtmxResponse::toast($message, 'error')->header('HX-Reswap', 'none');
            }

            return redirect()->route('admin.cms.navigation.index')->with('error', $message);
        }

        return $this->saved($request, '导航状态已更新');
    }

    public function destroy(Request $request, NavigationItem $item): Response|RedirectResponse
    {
        Gate::authorize('cms.site.manage');
        $this->navigation->delete($item);

        return $this->saved($request, '导航项已删除', 'navigation-delete-' . $item->id);
    }

    /** @return array<int, string> */
    private function contentOptions(): array
    {
        return Post::query()
            ->orderBy('title')
            ->orderBy('id')
            ->get(['id', 'title', 'type'])
            ->mapWithKeys(static fn(Post $post): array => [$post->id => $post->type->label() . ' · ' . $post->title])
            ->all();
    }

    private function formError(
        Request $request,
        NavigationItem $item,
        ValidationException $exception,
    ): Response|RedirectResponse {
        $fields = ['label', 'kind', 'post_id', 'external_url'];
        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::validation(
                'adminflow-cms::site.navigation-form',
                ['item' => $item, 'options' => $this->contentOptions(), 'navigationValidation' => true],
                $exception,
                $request,
                $fields,
            );
        }

        HtmxResponse::flashSafeInput($request, $fields);

        return redirect()
            ->route(
                $item->exists ? 'admin.cms.navigation.edit' : 'admin.cms.navigation.create',
                $item->exists ? [$item] : [],
            )
            ->withErrors($exception->errors())
            ->with('navigation_form', $item->id ?? 'new');
    }

    private function saved(Request $request, string $message, ?string $overlay = null): Response|RedirectResponse
    {
        if ($request->hasHeader('HX-Request')) {
            return HtmxResponse::toast($message, additionalEvents: ['navigationSaved' => [
                'overlay' => $overlay,
            ]])->header('HX-Reswap', 'none');
        }

        return redirect()->route('admin.cms.navigation.index')->with('success', $message);
    }
}
