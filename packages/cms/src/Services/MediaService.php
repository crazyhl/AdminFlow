<?php

namespace AdminFlow\CMS\Services;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\Core\Services\AuditLogger;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class MediaService
{
    private const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function disk(MediaImage $image): Filesystem
    {
        return Storage::disk($image->storage_disk);
    }

    /** @return array{image: MediaImage, reused: bool} */
    public function upload(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        if (!in_array($mime, self::TYPES, true)) {
            throw ValidationException::withMessages(['image' => '请选择有效的 JPEG、PNG 或 WebP 图片。']);
        }

        $contents = $file->getContent();
        $sha256 = hash('sha256', $contents);
        $existing = MediaImage::query()->where('sha256', $sha256)->first();
        if ($existing !== null) {
            return ['image' => $existing, 'reused' => true];
        }

        [$decoded, $width, $height] = $this->decode($contents, $mime);
        $name = preg_replace('/[\p{C}]+/u', ' ', $file->getClientOriginalName()) ?? '';
        $name = mb_substr(trim($name), 0, 255);
        $image = new MediaImage([
            'original_name' => $name !== '' ? $name : '图片',
            'mime_type' => $mime,
            'width' => $width,
            'height' => $height,
            'size_bytes' => strlen($contents),
        ]);
        $diskName = config('adminflow-cms.media.disk');
        if (!is_string($diskName) || trim($diskName) === '' || $diskName === '0') {
            throw new RuntimeException('CMS_MEDIA_DISK must name a Laravel filesystem disk.');
        }
        $image->sha256 = $sha256;
        $image->storage_disk = $diskName;
        $image->setUniqueIds();

        $disk = $this->disk($image);
        $thumbnail = $this->thumbnail($decoded);
        try {
            if (!$disk->put($image->originalPath(), $contents) || !$disk->put($image->thumbnailPath(), $thumbnail)) {
                throw new RuntimeException('Failed to store CMS image.');
            }
            try {
                $this->saveUpload($image);
            } catch (UniqueConstraintViolationException $exception) {
                $existing = MediaImage::query()->where('sha256', $sha256)->first();
                if ($existing === null) {
                    throw $exception;
                }

                $this->removeFiles($image);

                return ['image' => $existing, 'reused' => true];
            }
        } catch (Throwable $exception) {
            $this->removeFiles($image);
            throw $exception;
        }

        return ['image' => $image, 'reused' => false];
    }

    /** @return array{image: MediaImage, reused: bool} */
    public function importFile(string $path): array
    {
        return $this->upload(new UploadedFile($path, basename($path), null, null, true));
    }

    private function saveUpload(MediaImage $image): void
    {
        DB::transaction(static function () use ($image): void {
            $image->saveOrFail();
            AuditLogger::record(action: 'cms.media.upload', target: $image);
        });
    }

    public function delete(string $id): bool
    {
        $image = DB::transaction(static function () use ($id): MediaImage {
            $image = MediaImage::query()->lockForUpdate()->findOrFail($id);
            AuditLogger::record(action: 'cms.media.delete', target: $image);
            $image->deleteOrFail();
            if ($image->sha256 !== null) {
                MediaHashes::promoteLegacy($image->sha256);
            }

            return $image;
        }, 3);

        return $this->removeFiles($image);
    }

    /** @return array{GdImage, int, int} */
    private function decode(string $contents, string $mime): array
    {
        set_error_handler(static function (): never {
            throw ValidationException::withMessages(['image' => '图片无法解码，请重新导出后上传。']);
        }, E_WARNING | E_NOTICE);
        try {
            $info = getimagesizefromstring($contents);
            if ($info === false || $info['mime'] !== $mime) {
                throw ValidationException::withMessages(['image' => '请选择有效的 JPEG、PNG 或 WebP 图片。']);
            }

            [$width, $height] = $info;
            if (
                max($width, $height) > config('adminflow-cms.media.max_dimension')
                || ($width * $height) > config('adminflow-cms.media.max_pixels')
            ) {
                throw ValidationException::withMessages(['image' => '图片尺寸或总像素超出上传上限。']);
            }

            $decoded = imagecreatefromstring($contents);
            if ($decoded === false) {
                throw ValidationException::withMessages(['image' => '图片无法解码，请重新导出后上传。']);
            }

            return [$decoded, $width, $height];
        } finally {
            restore_error_handler();
        }
    }

    private function removeFiles(MediaImage $image): bool
    {
        try {
            if ($this->disk($image)->deleteDirectory($image->storageDirectory())) {
                return true;
            }
            report(new RuntimeException('Failed to remove stored CMS image ' . $image->id));
        } catch (Throwable $exception) {
            report($exception);
        }

        return false;
    }

    private function thumbnail(GdImage $image): string
    {
        $scale = min(1, config('adminflow-cms.media.thumbnail_edge') / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));
        $thumbnail = imagecreatetruecolor($width, $height);
        if ($thumbnail === false) {
            throw new RuntimeException('Failed to allocate CMS thumbnail.');
        }

        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        $stream = fopen('php://memory', 'w+b');
        if ($stream === false) {
            throw new RuntimeException('Failed to open CMS thumbnail stream.');
        }
        try {
            if (!imagewebp($thumbnail, $stream, 82) || !rewind($stream)) {
                throw new RuntimeException('Failed to encode CMS thumbnail.');
            }
            $data = stream_get_contents($stream);
            if ($data === false || $data === '') {
                throw new RuntimeException('CMS thumbnail output is empty.');
            }

            return $data;
        } finally {
            fclose($stream);
        }
    }
}
