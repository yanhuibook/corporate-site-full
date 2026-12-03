<?php
declare(strict_types=1);

namespace app\model;

/**
 * 新闻（yc_news），按分类关联 yc_news_categories
 */
class News extends BaseModel
{
    protected $name = 'news';

    protected $type = [
        'id' => 'integer',
        'category_id' => 'integer'
    ];

    /** 只查已发布新闻，草稿不进公开页 */
    public static function published()
    {
        return self::where('status', 'published')->order('published_at', 'desc');
    }

    /** 按分类筛选已发布新闻 */
    public static function publishedByCategory($categoryId)
    {
        $query = self::where('status', 'published');
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }
        return $query->order('published_at', 'desc');
    }
}
