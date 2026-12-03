<?php

namespace app\controller;

use app\model\CaseModel;
use app\model\News;
use app\model\Product;
use app\model\Setting;
use think\facade\View;

class Home
{
    public function index()
    {
        $settings = Setting::allAsMap();

        $latestNews = News::where('status', 'published')
            ->order('published_at', 'desc')
            ->limit(3)
            ->select()
            ->toArray();

        $featuredProducts = Product::where('status', 'on_sale')
            ->where('featured', 1)
            ->order('published_at', 'desc')
            ->limit(3)
            ->select()
            ->toArray();

        $featuredCases = CaseModel::where('status', 'published')
            ->where('featured', 1)
            ->order('published_at', 'desc')
            ->limit(3)
            ->select()
            ->toArray();

        return View::fetch('home/index', [
            'settings' => $settings,
            'latestNews' => $latestNews,
            'featuredProducts' => $featuredProducts,
            'featuredCases' => $featuredCases,
        ]);
    }
}
