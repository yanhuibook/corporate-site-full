<?php
declare(strict_types=1);

namespace app\model;

/**
 * 站点设置（yc_settings），key/value 结构
 */
class Setting extends BaseModel
{
    protected $name = 'settings';

    protected $type = [
        'id' => 'integer'
    ];
}
