<?php
declare(strict_types=1);

namespace app\model;

/**
 * 统一文件资源（yc_files）：图片、视频、音频、文档。
 */
class File extends BaseModel
{
    protected $name = 'files';

    protected $type = [
        'id' => 'integer',
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'uploader_id' => 'integer',
    ];
}
