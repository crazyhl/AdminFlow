<?php

namespace AdminFlow\CMS\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $site_name
 * @property string|null $site_description
 * @property string|null $seo_title
 * @property string|null $seo_description
 */
final class SiteSettings extends Model
{
    public const SITE_ID = 1;

    public $timestamps = false;

    protected $table = 'cms_site_settings';

    /** @var list<string> */
    protected $fillable = ['site_name', 'site_description', 'seo_title', 'seo_description'];

    public static function current(): self
    {
        return self::query()->findOrFail(self::SITE_ID);
    }
}
