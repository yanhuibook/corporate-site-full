<?php
declare(strict_types=1);

namespace app\controller;

use app\model\News;
use app\model\Product;
use app\model\CaseStudy;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 公开首页：hero/公司简介/最新新闻/精选产品案例/联系方式
 */
class Index extends \app\BaseController
{
    public function index()
    {
        return response(PublicView::fetch('home/index', [
            'settings' => SettingService::publicSettings(),
            'latestNews' => News::published()->limit(3)->select(),
            'featuredProducts' => Product::featured()->limit(4)->select(),
            'featuredCases' => CaseStudy::featured()->limit(4)->select()
        ]));
    }
}
