<?php
declare(strict_types=1);

namespace app\controller\api;

use app\model\News;
use app\model\Product;
use app\model\CaseStudy;

/**
 * 后台仪表盘：聚合计数
 */
class Dashboard extends \app\BaseController
{
    public function index()
    {
        return $this->success([
            'news' => News::count(),
            'products' => Product::count(),
            'cases' => CaseStudy::count(),
        ]);
    }
}
