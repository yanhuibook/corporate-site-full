<?php

namespace app\controller\admin;

use app\model\CaseModel;
use app\model\News;
use app\model\Product;

class DashboardController
{
    public function index()
    {
        return json([
            'code' => 0,
            'data' => [
                'news_count' => News::count(),
                'published_news_count' => News::where('status', 'published')->count(),
                'product_count' => Product::count(),
                'on_sale_product_count' => Product::where('status', 'on_sale')->count(),
                'case_count' => CaseModel::count(),
                'published_case_count' => CaseModel::where('status', 'published')->count(),
            ],
        ]);
    }
}
