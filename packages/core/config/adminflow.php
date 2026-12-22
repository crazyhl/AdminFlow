<?php

return [
    // AdminFlow 整体发行版版本。后台侧边栏读取此值，部署可通过 APP_VERSION 覆盖显示。
    'version' => env('APP_VERSION', '0.10.0'),

    // Core 随代码发布，独立于整体发行版与业务插件维护版本。
    'core_version' => '0.4.0',
];
