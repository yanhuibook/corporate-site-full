<?php

namespace app\controller\admin;

use app\model\Product;
use think\Request;

class ProductController
{
    public function index(Request $request)
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = min(100, max(1, (int) $request->get('page_size', 10)));
        $keyword = trim((string) $request->get('keyword', ''));

        $query = Product::order('id', 'desc');
        if ($keyword !== '') {
            $query->whereLike('name', '%' . $keyword . '%');
        }
        $total = $query->count();
        $list = $query->page($page, $pageSize)->select()->toArray();

        return json(['code' => 0, 'data' => ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize]]);
    }

    public function read($id)
    {
        $product = Product::find((int) $id);
        if (!$product) {
            return json(['code' => 404, 'message' => '产品不存在'], 404);
        }
        return json(['code' => 0, 'data' => $product]);
    }

    public function save(Request $request)
    {
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $product = Product::create($data);
        return json(['code' => 0, 'data' => $product]);
    }

    public function update(Request $request, $id)
    {
        $product = Product::find((int) $id);
        if (!$product) {
            return json(['code' => 404, 'message' => '产品不存在'], 404);
        }
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $product->save($data);
        return json(['code' => 0, 'data' => $product]);
    }

    public function delete($id)
    {
        $product = Product::find((int) $id);
        if (!$product) {
            return json(['code' => 404, 'message' => '产品不存在'], 404);
        }
        $product->delete();
        return json(['code' => 0]);
    }

    private function validateData(Request $request): array
    {
        $name = trim((string) $request->post('name', ''));
        if ($name === '') {
            return ['error' => '产品名称不能为空'];
        }
        $status = (string) $request->post('status', 'on_sale');
        if (!in_array($status, ['on_sale', 'off_sale'], true)) {
            return ['error' => '状态不合法'];
        }
        return [
            'name' => $name,
            'category' => (string) $request->post('category', ''),
            'summary' => (string) $request->post('summary', ''),
            'content' => (string) $request->post('content', ''),
            'cover_image' => (string) $request->post('cover_image', ''),
            'status' => $status,
            'featured' => (int) $request->post('featured', 0) ? 1 : 0,
            'published_at' => $request->post('published_at') ?: date('Y-m-d H:i:s'),
        ];
    }
}
