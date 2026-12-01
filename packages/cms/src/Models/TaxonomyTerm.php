<?php

namespace AdminFlow\CMS\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $kind
 * @property string $name
 * @property string $slug
 */
class TaxonomyTerm extends Model
{
    public const CATEGORY = 'category';
    public const TAG = 'tag';

    protected $table = 'cms_terms';

    /** @var list<string> */
    protected $fillable = ['kind', 'name', 'slug'];

    /** @return HasMany<Post, $this> */
    public function categorizedPosts(): HasMany
    {
        return $this->hasMany(Post::class, 'category_id');
    }

    /** @return BelongsToMany<Post, $this> */
    public function taggedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'cms_post_tags', 'term_id', 'post_id');
    }
}
