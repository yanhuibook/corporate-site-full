<?php

namespace app\controller;

use app\model\News;
use app\model\NewsCategory;
use app\model\Setting;
use think\facade\View;
use think\Request;

class NewsController
{
    public function index(Request $request)
    {
        $settings = Setting::allAsMap();
        $categories = NewsCategory::order('sort', 'asc')->select()->toArray();
        $categoryId = (int) $request->get('category_id', 0);

        $query = News::where('status', 'published');
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }
        $list = $query->order('published_at', 'desc')->paginate(10);

        return View::fetch('news/index', [
            'settings' => $settings,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'list' => $list,
        ]);
    }

    public function detail($id)
    {
        $settings = Setting::allAsMap();
        $news = News::where('id', (int) $id)->where('status', 'published')->find();
        if (!$news) {
            abort(404, '新闻不存在');
        }
        $category = NewsCategory::find($news->category_id);

        return View::fetch('news/detail', [
            'settings' => $settings,
            'news' => $news,
            'category' => $category,
        ]);
    }
}
