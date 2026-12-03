<?php

namespace app\controller\admin;

use app\model\NewsCategory;
use think\Request;

class NewsCategoryController
{
    public function index()
    {
        $list = NewsCategory::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        return json(['code' => 0, 'data' => ['list' => $list]]);
    }

    public function save(Request $request)
    {
        $name = trim((string) $request->post('name', ''));
        if ($name === '') {
            return json(['code' => 422, 'message' => '分类名称不能为空'], 422);
        }
        $category = NewsCategory::create([
            'name' => $name,
            'sort' => (int) $request->post('sort', 0),
        ]);
        return json(['code' => 0, 'data' => $category]);
    }

    public function update(Request $request, $id)
    {
        $category = NewsCategory::find((int) $id);
        if (!$category) {
            return json(['code' => 404, 'message' => '分类不存在'], 404);
        }
        $name = trim((string) $request->post('name', ''));
        if ($name === '') {
            return json(['code' => 422, 'message' => '分类名称不能为空'], 422);
        }
        $category->save(['name' => $name, 'sort' => (int) $request->post('sort', 0)]);
        return json(['code' => 0, 'data' => $category]);
    }

    public function delete($id)
    {
        $category = NewsCategory::find((int) $id);
        if (!$category) {
            return json(['code' => 404, 'message' => '分类不存在'], 404);
        }
        $category->delete();
        return json(['code' => 0]);
    }
}
