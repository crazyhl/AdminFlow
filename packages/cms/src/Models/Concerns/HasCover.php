<?php

namespace AdminFlow\CMS\Models\Concerns;

use AdminFlow\CMS\Models\MediaImage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasCover
{
    /** @return BelongsTo<MediaImage, $this> */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaImage::class, 'cover_media_id');
    }

    public function coverUrl(): ?string
    {
        return $this->coverMedia?->url() ?? $this->cover_image_url;
    }

    public function coverThumbnailUrl(): ?string
    {
        return $this->coverMedia?->thumbnailUrl() ?? $this->cover_image_url;
    }

    public function coverPosition(): string
    {
        $x = max(0, min(100, (int) ($this->cover_focus_x ?? 50)));
        $y = max(0, min(100, (int) ($this->cover_focus_y ?? 50)));

        return $x . '% ' . $y . '%';
    }

    public function coverAlt(): string
    {
        return filled($this->cover_alt) ? (string) $this->cover_alt : $this->title;
    }
}
