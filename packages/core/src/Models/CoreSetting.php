<?php

namespace AdminFlow\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Core 全局系统设置（单行）
 *
 * @property int $id
 * @property string|null $icp_number
 */
final class CoreSetting extends Model
{
    public const SETTING_ID = 1;

    public $timestamps = false;

    protected $table = 'adminflow_settings';

    /** @var list<string> */
    protected $fillable = ['icp_number'];

    public static function current(): self
    {
        return self::query()->findOrFail(self::SETTING_ID);
    }
}
