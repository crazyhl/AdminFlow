<?php

namespace AdminFlow\Core\Http\Controllers;

use AdminFlow\Core\Http\Responses\HtmxResponse;
use AdminFlow\Core\Models\CoreSetting;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CoreSettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('core.settings.manage');

        return view('adminflow-core::settings', ['settings' => CoreSetting::current()]);
    }

    public function update(Request $request): Response|RedirectResponse
    {
        Gate::authorize('core.settings.manage');

        try {
            $fields = $request->validate(
                [
                    'icp_number' => ['nullable', 'string', 'max:64'],
                ],
                [
                    'icp_number.string' => 'ICP 备案号必须为文本。',
                    'icp_number.max' => 'ICP 备案号不能超过 64 个字符。',
                ],
                [
                    'icp_number' => 'ICP 备案号',
                ],
            );
        } catch (ValidationException $exception) {
            $fields = ['icp_number'];
            if ($request->isHtmx()) {
                return HtmxResponse::validation(
                    'adminflow-core::settings-form',
                    ['settings' => CoreSetting::current()],
                    $exception,
                    $request,
                    $fields,
                );
            }

            HtmxResponse::flashSafeInput($request, $fields);

            return redirect()->route('admin.settings.edit')->withErrors($exception->errors());
        }

        $value = trim((string) ($fields['icp_number'] ?? ''));
        $fields['icp_number'] = $value !== '' ? $value : null;

        $settings = DB::transaction(static function () use ($fields): CoreSetting {
            $settings = CoreSetting::query()->lockForUpdate()->findOrFail(CoreSetting::SETTING_ID);
            $settings->fill($fields)->saveOrFail();
            AuditLogger::record(action: 'core.settings.update', target: $settings);

            return $settings;
        });

        if ($request->isHtmx()) {
            return HtmxResponse::toast(
                '系统设置已保存',
                content: view('adminflow-core::settings-form', ['settings' => $settings])->render(),
            );
        }

        return redirect()->route('admin.settings.edit')->with('success', '系统设置已保存');
    }
}
