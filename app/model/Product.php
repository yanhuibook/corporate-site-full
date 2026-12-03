<?php
declare(strict_types=1);

namespace app\model;

/**
 * 产品（yc_products）
 */
class Product extends BaseModel
{
    protected $name = 'products';

    protected $type = [
        'id' => 'integer',
        'featured' => 'integer'
    ];

    /** 只查上架产品，草稿不进公开页 */
    public static function onSale()
    {
        return self::where('status', 'on_sale')->order('published_at', 'desc');
    }

    /** 首页精选产品 */
    public static function featured()
    {
        return self::where('status', 'on_sale')->where('featured', 1)->order('published_at', 'desc');
    }
}
