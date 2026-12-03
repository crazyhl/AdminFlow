<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class NavigationService
{
    /** @param array<string, mixed> $fields */
    public function save(NavigationItem $item, array $fields): void
    {
        DB::transaction(static function () use ($item, $fields): void {
            SiteSettings::query()->lockForUpdate()->findOrFail(SiteSettings::SITE_ID);

            if (
                isset($fields['post_id'])
                && Post::query()->whereKey($fields['post_id'])->sharedLock()->first() === null
            ) {
                throw ValidationException::withMessages(['post_id' => '所选内容已删除，请重新选择。']);
            }

            $current = $item->exists ? NavigationItem::query()->findOrFail($item->id) : $item;
            $action = $current->exists ? 'update' : 'create';
            if (!$current->exists) {
                $current->position = (int) NavigationItem::query()->max('position') + 1;
                $current->is_enabled = true;
            }

            $current->fill($fields)->saveOrFail();
            AuditLogger::record(action: 'cms.navigation.' . $action, target: $current);
        }, attempts: 3);
    }

    public function move(NavigationItem $item, string $direction): void
    {
        DB::transaction(static function () use ($item, $direction): void {
            SiteSettings::query()->lockForUpdate()->findOrFail(SiteSettings::SITE_ID);
            $current = NavigationItem::query()->findOrFail($item->id);

            $up = $direction === 'up';
            $neighbor = NavigationItem::query()
                ->where('position', $up ? '<' : '>', $current->position)
                ->orderBy('position', $up ? 'desc' : 'asc')
                ->first();

            if ($neighbor === null) {
                return;
            }

            [$current->position, $neighbor->position] = [$neighbor->position, $current->position];
            $current->saveOrFail();
            $neighbor->saveOrFail();
            AuditLogger::record(action: 'cms.navigation.move', target: $current, details: ['direction' => $direction]);
        }, attempts: 3);
    }

    // The requested persisted value makes repeating the same status request safe.
    // @mago-expect lint:no-boolean-flag-parameter
    public function changeStatus(NavigationItem $item, bool $enabled): void
    {
        DB::transaction(static function () use ($item, $enabled): void {
            SiteSettings::query()->lockForUpdate()->findOrFail(SiteSettings::SITE_ID);
            $current = NavigationItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($enabled && !$current->hasTarget()) {
                throw ValidationException::withMessages(['is_enabled' => '请先选择有效的导航目标。']);
            }

            $current->is_enabled = $enabled;
            $current->saveOrFail();
            AuditLogger::record(action: 'cms.navigation.status', target: $current, details: ['enabled' => $enabled]);
        }, attempts: 3);
    }

    public function delete(NavigationItem $item): void
    {
        DB::transaction(static function () use ($item): void {
            SiteSettings::query()->lockForUpdate()->findOrFail(SiteSettings::SITE_ID);
            $current = NavigationItem::query()->findOrFail($item->id);
            AuditLogger::record(action: 'cms.navigation.delete', target: $current);
            $current->delete();
        }, attempts: 3);
    }
}
