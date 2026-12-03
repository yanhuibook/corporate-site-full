<?php

namespace app\controller;

use app\model\Product;
use app\model\Setting;
use think\facade\View;

class ProductController
{
    public function index()
    {
        $settings = Setting::allAsMap();
        $list = Product::where('status', 'on_sale')
            ->order('published_at', 'desc')
            ->paginate(12);

        return View::fetch('product/index', [
            'settings' => $settings,
            'list' => $list,
        ]);
    }

    public function detail($id)
    {
        $settings = Setting::allAsMap();
        $product = Product::where('id', (int) $id)->where('status', 'on_sale')->find();
        if (!$product) {
            abort(404, '产品不存在');
        }

        return View::fetch('product/detail', [
            'settings' => $settings,
            'product' => $product,
        ]);
    }
}
