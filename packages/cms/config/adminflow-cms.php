<?php

return [
    // CMS 插件独立维护版本。
    'version' => '0.10.1',

    'media' => [
        // 新上传使用的 Laravel 存储盘。已入库图片保留原存储盘。
        'disk' => env('CMS_MEDIA_DISK', 'local'),
        'max_kilobytes' => 8192,
        'max_dimension' => 4096,
        'max_pixels' => 12_000_000,
        'thumbnail_edge' => 320,
    ],

    'import' => [
        // Hugo 源目录；仅在执行 cms:import-hugo 时读取。
        'source_path' => env('CMS_HUGO_PATH'),
        'summary_length' => 150,
        'upload_max_kilobytes' => (int) env('CMS_IMPORT_UPLOAD_MAX_KB', 204_800),
        'archive_max_entries' => 20_000,
        'archive_max_kilobytes' => 512_000,
        'temporary_ttl_hours' => 24,

        // 原始分类（小写）→ 目标分类名称。
        'category_map' => [
            'php' => 'PHP',
            '生活' => '生活',
            '影视' => '生活',
            '运维' => '运维',
            '技巧' => '运维',
            'docker' => '运维',
            'golang' => 'Golang',
            '前端' => '前端',
            '开发碎碎念' => '开发随笔',
            '开发感悟' => '开发随笔',
            '算法' => '算法',
            'leetcode' => '算法',
            '架构设计' => '架构设计',
            '设计模式' => '架构设计',
            '读书笔记' => '读书笔记',
            'mysql' => '数据库',
            'redis' => '数据库',
            'java' => 'Java',
        ],

        // 原始标签 → 目标标签；未命中的标签保留原样。
        'tag_map' => [
            'IOC' => '依赖注入',
            'DI' => '依赖注入',
            'Container' => '依赖注入',
            '容器' => '依赖注入',
            '控制反转' => '依赖注入',
            '依赖注入' => '依赖注入',
            '面向切面编程' => 'AOP',
            '归并排序' => '排序',
            'mysql update' => 'MySQL',
            'docker' => 'Docker',
            'docker hub' => 'Docker',
            'Docker hub' => 'Docker',
            'docker-compose' => 'Docker Compose',
            'Lomboks' => 'Lombok',
            'lomboks' => 'Lombok',
            'debain' => 'Debian',
            'spl_autoload_register' => '自动加载',
            '自动加载' => '自动加载',
            '匿名函数' => '闭包',
            '闭包' => '闭包',
        ],

        // 源文件（相对 content 目录）→ 目标分类，用于无分类文章。
        'uncategorized' => [
            'posts/20200411利用Jenkins+Github自动部署hugo博客.md' => '运维',
            'posts/2021年01月12日 迟来的年终总结以及最近的一些思考.md' => '生活',
            'posts/2024 年 11 月 23 日为什么软件在上线后或者添加新模块后总会发现新问题.md' => '开发随笔',
        ],
    ],
];
