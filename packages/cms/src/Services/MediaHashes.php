<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\MediaImage;
use Illuminate\Support\Facades\DB;

final class MediaHashes
{
    public function __construct(
        private readonly MediaService $media,
    ) {}

    /** @return 'canonical'|'legacy'|'missing'|'skipped' */
    public function backfill(MediaImage $image): string
    {
        $stream = $this->media->disk($image)->readStream($image->originalPath());
        if (!is_resource($stream)) {
            return 'missing';
        }

        try {
            $hash = hash_init('sha256');
            if (hash_update_stream($hash, $stream) !== $image->size_bytes) {
                return 'missing';
            }
            $digest = hash_final($hash);
        } finally {
            fclose($stream);
        }

        return DB::transaction(static function () use ($image, $digest): string {
            $existing = MediaImage::query()->where('sha256', $digest)->lockForUpdate()->first();
            $column = $existing === null ? 'sha256' : 'legacy_sha256';
            $updated = MediaImage::query()
                ->whereKey($image->id)
                ->whereNull('sha256')
                ->whereNull('legacy_sha256')
                ->update([$column => $digest]);

            if ($updated === 0) {
                return 'skipped';
            }

            return $existing === null ? 'canonical' : 'legacy';
        }, 3);
    }

    /**
     * 删除原复用目标后，保留副本原有 ID，并将其设为后续上传的复用目标。
     * 调用者负责在删除主记录的同一事务中完成。
     */
    public static function promoteLegacy(string $sha256): void
    {
        $image = MediaImage::query()->where('legacy_sha256', $sha256)->orderBy('id')->lockForUpdate()->first();
        if ($image !== null) {
            $image->sha256 = $sha256;
            $image->legacy_sha256 = null;
            $image->saveOrFail();
        }
    }
}
