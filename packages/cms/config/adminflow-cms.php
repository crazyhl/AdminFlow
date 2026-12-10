<?php

return [
    // CMS 插件独立维护版本。
    'version' => '0.5.0',

    'media' => [
        // 新上传使用的 Laravel 存储盘。已入库图片保留原存储盘。
        'disk' => env('CMS_MEDIA_DISK', 'local'),
        'max_kilobytes' => 8192,
        'max_dimension' => 4096,
        'max_pixels' => 12_000_000,
        'thumbnail_edge' => 320,
    ],
];
