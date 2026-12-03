<?php

namespace AdminFlow\CMS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $label
 * @property int|null $post_id
 * @property string|null $external_url
 * @property int $position
 * @property bool $is_enabled
 * @property-read Post|null $post
 */
final class NavigationItem extends Model
{
    protected $table = 'cms_navigation_items';

    /** @var list<string> */
    protected $fillable = ['label', 'post_id', 'external_url'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'is_enabled' => 'boolean'];
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function hasTarget(): bool
    {
        return $this->post_id !== null || $this->external_url !== null;
    }
}
