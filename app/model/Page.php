<?php
declare(strict_types=1);

namespace app\model;

/**
 * 单页内容（yc_pages）：根页 about/contact + 可选章节/子页
 */
class Page extends BaseModel
{
    protected $name = 'pages';

    protected $type = [
        'id' => 'integer',
        'parent_id' => 'integer',
        'sort' => 'integer'
    ];
}
