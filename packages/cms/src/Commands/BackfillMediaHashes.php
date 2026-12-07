<?php

namespace AdminFlow\CMS\Commands;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Services\MediaHashes;
use Illuminate\Console\Command;

final class BackfillMediaHashes extends Command
{
    protected $signature = 'adminflow:media-backfill-hashes';

    protected $description = '补算媒体库原图的 SHA-256，保留历史媒体链接';

    public function handle(MediaHashes $hashes): int
    {
        $counts = ['canonical' => 0, 'legacy' => 0, 'missing' => 0, 'skipped' => 0];
        $images = MediaImage::query()->whereNull('sha256')->whereNull('legacy_sha256')->lazyById(100);
        foreach ($images as $image) {
            $result = $hashes->backfill($image);
            ++$counts[$result];
            if ($result === 'missing') {
                $this->warn("图片 {$image->id} 的原文件缺失或长度不匹配，已跳过。");
            }
        }

        $this->info(
            "补算完成。新增复用目标 {$counts['canonical']}，保留历史重复链接 {$counts['legacy']}，"
            . "原文件缺失或长度异常 {$counts['missing']}，已处理 {$counts['skipped']}。",
        );

        return $counts['missing'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
