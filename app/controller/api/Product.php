<?php
declare(strict_types=1);

namespace app\controller\api;

use app\exception\ApiException;
use app\service\OperationLogger;
use app\service\ProductCategoryService;
use app\service\ProductService;
use app\validate\ProductValidate;

class Product extends \app\BaseController
{
    private ProductService $service;
    private ProductCategoryService $categoryService;

    public function __construct()
    {
        $this->service = new ProductService();
        $this->categoryService = new ProductCategoryService();
    }

    public function index()
    {
        return $this->success($this->service->paginate(request()->param()));
    }

    public function show($id)
    {
        return $this->success($this->service->find((int) $id));
    }

    public function store()
    {
        $data = request()->param();
        (new ProductValidate())->goCheck($data);
        $payload = $this->payload($data, null);
        $id = $this->service->transaction(fn () => $this->service->create($payload));
        OperationLogger::log(request(), 'product.create', 'product', (int) $id, ['name' => $payload['name']]);

        return $this->success(['id' => $id]);
    }

    public function update($id)
    {
        $data = request()->param();
        (new ProductValidate())->goCheck($data);
        $existing = $this->service->find((int) $id);
        $current = is_array($existing) ? ($existing['published_at'] ?? null) : null;
        $payload = $this->payload($data, $current);
        $payload['updated_at'] = date('Y-m-d H:i:s');
        $this->service->transaction(fn () => $this->service->update((int) $id, $payload));
        OperationLogger::log(request(), 'product.update', 'product', (int) $id, ['name' => $payload['name']]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        $this->service->transaction(fn () => $this->service->softDelete((int) $id));
        OperationLogger::log(request(), 'product.delete', 'product', (int) $id, ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }

    private function payload(array $data, $currentPublishedAt = null): array
    {
        $status = (string) ($data['status'] ?? 'on_sale');
        $categoryId = (int) ($data['category_id'] ?? 0);
        if (!$this->categoryService->isSelectable($categoryId)) {
            throw ApiException::param('请选择有效的叶子产品分类');
        }
        $category = $this->categoryService->find($categoryId);
        $categoryName = (string) ($category['name'] ?? '');
        if ($categoryName === '') {
            throw ApiException::param('请选择有效的叶子产品分类');
        }
        $ancestorIds = $this->categoryService->ancestorIds($categoryId);

        return [
            'name'         => (string) ($data['name'] ?? ''),
            'category_id'  => $categoryId,
            'ancestor_ids' => $ancestorIds,
            'category'     => $categoryName,
            'summary'      => (string) ($data['summary'] ?? ''),
            'cover_image'  => (string) ($data['cover_image'] ?? ''),
            'content'      => (string) ($data['content'] ?? ''),
            'featured'     => (int) ($data['featured'] ?? 0),
            'status'       => $status,
            'published_at' => $this->service->publishTime($status, ['on_sale'], $currentPublishedAt),
            'created_at'   => date('Y-m-d H:i:s'),
        ];
    }
}
