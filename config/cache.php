<?php
// 缓存配置。缺失时 think\Cache 抛 "Unable to resolve NULL driver"。
// File 驱动 path 留空时默认写入 runtime/cache。
return [
    'default' => 'file',
    'stores'  => [
        'file' => [
            'type'   => 'File',
            'prefix' => '',
            'expire' => 0,
        ],
    ],
];
