<?php
declare(strict_types=1);

namespace app\controller\api;

use app\model\NewsCategory as NewsCategoryModel;
use app\service\OperationLogger;

/**
 * 后台新闻分类管理
 */
class NewsCategory extends \app\BaseController
{
    public function index()
    {
        return $this->success(NewsCategoryModel::ordered()->select());
    }

    public function store()
    {
        $model = NewsCategoryModel::create(request()->param());
        OperationLogger::log(request(), 'news_category.create', 'news_category', (int) ($model['id'] ?? 0), ['name' => request()->param('name', '')]);

        return $this->success($model);
    }

    public function update($id)
    {
        NewsCategoryModel::update(request()->param(), ['id' => (int) $id]);
        OperationLogger::log(request(), 'news_category.update', 'news_category', (int) $id, ['name' => request()->param('name', '')]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        NewsCategoryModel::destroy((int) $id);
        OperationLogger::log(request(), 'news_category.delete', 'news_category', (int) $id, ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }
}
