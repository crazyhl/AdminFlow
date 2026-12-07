<?php

namespace AdminFlow\CMS\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

/**
 * @property string $id
 * @property string $original_name
 * @property string $mime_type
 * @property string $storage_disk
 * @property int $width
 * @property int $height
 * @property int $size_bytes
 * @property string|null $sha256
 * @property string|null $legacy_sha256
 */
final class MediaImage extends Model
{
    use HasUuids;

    protected $table = 'cms_media';

    protected $fillable = ['original_name', 'mime_type', 'width', 'height', 'size_bytes'];

    public function storageDirectory(): string
    {
        return 'cms/media/' . $this->id;
    }

    public function originalPath(): string
    {
        return $this->storageDirectory() . '/original';
    }

    public function thumbnailPath(): string
    {
        return $this->storageDirectory() . '/thumbnail.webp';
    }

    public function url(): string
    {
        return route('cms.media.original', ['image' => $this->id]);
    }

    public function thumbnailUrl(): string
    {
        return route('cms.media.thumbnail', ['image' => $this->id]);
    }

    public function markdown(): string
    {
        $path = route('cms.media.original', ['image' => $this->id], absolute: false);

        return '![' . addcslashes($this->original_name, '\\[]&') . '](' . $path . ')';
    }

    public function metadata(): string
    {
        return $this->width . ' × ' . $this->height . ' · ' . Number::fileSize($this->size_bytes, precision: 1);
    }
}
