<?php

namespace AdminFlow\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * 操作审计日志模型
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $target_type
 * @property string|null $target_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $details
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read string $module_key
 * @property-read string $module_label
 * @property-read string $action_label
 * @property-read string $action_description
 * @property-read string $badge_class
 */
class AuditLog extends Model
{
    /**
     * 表名
     *
     * @var string
     */
    protected $table = 'adminflow_audit_logs';

    /**
     * 审计日志为不可变记录，禁用 updated_at
     */
    public const UPDATED_AT = null;

    /**
     * 可批量赋值属性
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
        'details',
        'created_at',
    ];

    /**
     * 属性类型转换
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * 模块中文字典映射
     *
     * @return array<string, string>
     */
    public static function moduleDictionary(): array
    {
        return \AdminFlow\Core\Services\AuditDictionary::moduleDictionary();
    }

    /**
     * 操作动作中文字典映射
     *
     * @return array<string, array{module: string, label: string, desc: string}>
     */
    public static function actionDictionary(): array
    {
        return \AdminFlow\Core\Services\AuditDictionary::actionDictionary();
    }

    /**
     * 获取所属模块 Key (如 auth, user, admin, cms)
     */
    public function getModuleKeyAttribute(): string
    {
        $parts = explode('.', $this->action);

        return $parts[0] ?? 'system';
    }

    /**
     * 获取模块中文显示名称
     */
    public function getModuleLabelAttribute(): string
    {
        $dict = self::actionDictionary();
        if (isset($dict[$this->action]['module'])) {
            return $dict[$this->action]['module'];
        }

        $moduleDict = self::moduleDictionary();
        $key = $this->module_key;

        return $moduleDict[$key] ?? '综合底座';
    }

    /**
     * 获取操作中文显示名称
     */
    public function getActionLabelAttribute(): string
    {
        $dict = self::actionDictionary();
        if (isset($dict[$this->action]['label'])) {
            return $dict[$this->action]['label'];
        }

        $parts = explode('.', $this->action);
        array_shift($parts);

        $fallback = implode(' ', $parts);

        return $fallback !== '' ? $fallback : $this->action;
    }

    /**
     * 获取操作说明描述
     */
    public function getActionDescriptionAttribute(): string
    {
        $dict = self::actionDictionary();

        return $dict[$this->action]['desc'] ?? '系统常规业务操作记录';
    }

    /**
     * 获取模块徽章样式类名 (符合 Nordic Minimal 规范)
     */
    public function getBadgeClassAttribute(): string
    {
        return match ($this->module_key) {
            'auth'
                => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60',
            'user'
                => 'bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60',
            'cms'
                => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/60',
            'admin' => 'bg-stone-900 text-stone-100 dark:bg-stone-100 dark:text-stone-900',
            default => 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300',
        };
    }

    /**
     * 关联的操作人
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
