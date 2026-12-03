<?php
declare(strict_types=1);

namespace app\model;

/**
 * 客户案例（yc_cases）
 */
class CaseStudy extends BaseModel
{
    protected $name = 'cases';

    protected $type = [
        'id' => 'integer',
        'featured' => 'integer'
    ];

    /** 只查已发布案例，草稿不进公开页 */
    public static function published()
    {
        return self::where('status', 'published')->order('published_at', 'desc');
    }

    /** 首页精选案例 */
    public static function featured()
    {
        return self::where('status', 'published')->where('featured', 1)->order('published_at', 'desc');
    }
}
