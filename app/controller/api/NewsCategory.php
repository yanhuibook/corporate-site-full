<?php
declare(strict_types=1);

namespace app\controller\api;

use app\model\NewsCategory as NewsCategoryModel;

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

        return $this->success($model);
    }

    public function update($id)
    {
        NewsCategoryModel::update(request()->param(), ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        NewsCategoryModel::destroy((int) $id);

        return $this->success(null, 'ok');
    }
}
