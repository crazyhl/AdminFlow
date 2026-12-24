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

    /** 由 MIME 类型推导的公开文件扩展名，用于对外 URL。 */
    public function extension(): string
    {
        return match ($this->mime_type) {
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };
    }

    public function url(bool $absolute = true): string
    {
        return route(
            'cms.media.original',
            ['image' => $this->id, 'extension' => $this->extension()],
            absolute: $absolute,
        );
    }

    public function thumbnailUrl(): string
    {
        return route('cms.media.thumbnail', ['image' => $this->id, 'extension' => 'webp']);
    }

    public function markdown(): string
    {
        $path = $this->url(absolute: false);

        return '![' . addcslashes($this->original_name, '\\[]&') . '](' . $path . ')';
    }

    public function metadata(): string
    {
        return $this->width . ' × ' . $this->height . ' · ' . Number::fileSize($this->size_bytes, precision: 1);
    }
}
