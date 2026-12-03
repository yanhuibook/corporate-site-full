<?php
declare(strict_types=1);

namespace app\model;

/**
 * 新闻分类（yc_news_categories）
 */
class NewsCategory extends BaseModel
{
    protected $name = 'news_categories';

    protected $type = [
        'id' => 'integer',
        'sort' => 'integer'
    ];

    /** 分类按 sort 升序展示 */
    public static function ordered()
    {
        return self::order('sort', 'asc')->order('id', 'asc');
    }
}
