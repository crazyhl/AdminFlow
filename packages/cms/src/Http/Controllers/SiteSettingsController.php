<?php

namespace AdminFlow\CMS\Http\Controllers;

use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class SiteSettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('cms.site.manage');

        return view('adminflow-cms::site.settings', ['settings' => SiteSettings::current()]);
    }

    public function update(Request $request): Response|RedirectResponse
    {
        Gate::authorize('cms.site.manage');

        try {
            $fields = $request->validate(
                [
                    'site_name' => ['required', 'string', 'max:80'],
                    'site_description' => ['nullable', 'string', 'max:200'],
                    'seo_title' => ['nullable', 'string', 'max:120'],
                    'seo_description' => ['nullable', 'string', 'max:250'],
                    'icp_number' => ['nullable', 'string', 'max:64'],
                    'frontend_theme' => ['nullable', 'string', 'in:profile,reading'],
                    'comments_auto_approve' => ['nullable', 'boolean'],
                ],
                [],
                [
                    'site_name' => '站点名称',
                    'site_description' => '站点简介',
                    'seo_title' => '默认 SEO 标题',
                    'seo_description' => '默认 SEO 描述',
                    'icp_number' => 'ICP 备案号',
                    'frontend_theme' => '前台主题',
                    'comments_auto_approve' => '评论自动通过',
                ],
            );
        } catch (ValidationException $exception) {
            $fields = [
                'site_name',
                'site_description',
                'seo_title',
                'seo_description',
                'icp_number',
                'frontend_theme',
                'comments_auto_approve',
            ];
            if ($request->isHtmx()) {
                return HtmxResponse::validation(
                    'adminflow-cms::site.settings-form',
                    ['settings' => SiteSettings::current()],
                    $exception,
                    $request,
                    $fields,
                );
            }

            HtmxResponse::flashSafeInput($request, $fields);

            return redirect()->route('admin.cms.settings.edit')->withErrors($exception->errors());
        }

        $fields['comments_auto_approve'] = (bool) ($fields['comments_auto_approve'] ?? false);
        if (($fields['frontend_theme'] ?? null) === null || $fields['frontend_theme'] === '') {
            unset($fields['frontend_theme']);
        }

        $settings = DB::transaction(static function () use ($fields): SiteSettings {
            $settings = SiteSettings::query()->lockForUpdate()->findOrFail(SiteSettings::SITE_ID);
            $settings->fill($fields)->saveOrFail();
            AuditLogger::record(action: 'cms.settings.update', target: $settings);

            return $settings;
        });

        if ($request->isHtmx()) {
            return HtmxResponse::toast(
                '站点设置已保存',
                content: view('adminflow-cms::site.settings-form', ['settings' => $settings])->render(),
            );
        }

        return redirect()->route('admin.cms.settings.edit')->with('success', '站点设置已保存');
    }
}
