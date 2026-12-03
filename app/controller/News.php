<?php
declare(strict_types=1);

namespace app\controller;

use app\model\News as NewsModel;
use app\model\NewsCategory;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 公开新闻列表与详情：只读已发布内容
 */
class News extends \app\BaseController
{
    public function index()
    {
        $categoryId = (int) request()->param('category_id', 0);
        return response(PublicView::fetch('news/index', [
            'settings' => SettingService::publicSettings(),
            'list' => NewsModel::publishedByCategory($categoryId)->paginate(['list_rows' => 10]),
            'categories' => NewsCategory::ordered()->select(),
            'categoryId' => $categoryId
        ]));
    }

    public function read($id)
    {
        $news = NewsModel::where('status', 'published')->find((int) $id);
        if (!$news) {
            abort(404, '新闻不存在');
        }
        return response(PublicView::fetch('news/detail', [
            'settings' => SettingService::publicSettings(),
            'news' => $news,
            'category' => NewsCategory::find((int) $news['category_id'])
        ]));
    }
}
