<?php

namespace AdminFlow\CMS\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $site_name
 * @property string|null $site_description
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $icp_number
 * @property string $frontend_theme
 * @property bool $comments_auto_approve
 */
final class SiteSettings extends Model
{
    public const SITE_ID = 1;

    public const THEME_PROFILE = 'profile';

    public const THEME_READING = 'reading';

    public const THEMES = [self::THEME_PROFILE, self::THEME_READING];

    public $timestamps = false;

    protected $table = 'cms_site_settings';

    /** @var list<string> */
    protected $fillable = [
        'site_name',
        'site_description',
        'seo_title',
        'seo_description',
        'icp_number',
        'frontend_theme',
        'comments_auto_approve',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['comments_auto_approve' => 'boolean'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(self::SITE_ID);
    }
}
