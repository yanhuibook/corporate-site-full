<?php
declare(strict_types=1);

namespace app\controller\api;

use app\exception\ApiException;
use app\service\OperationLogger;
use app\service\ProductCategoryService;
use app\validate\ProductCategoryValidate;

class ProductCategory extends \app\BaseController
{
    private ProductCategoryService $service;

    public function __construct()
    {
        $this->service = new ProductCategoryService();
    }

    public function index()
    {
        return $this->success($this->service->paginate(request()->param()));
    }

    public function options()
    {
        return $this->success(['list' => $this->service->enabledOptions()]);
    }

    public function store()
    {
        $data = (new ProductCategoryValidate())->forSave(request()->param());
        if ($this->service->existsName($data['name'])) {
            throw ApiException::param('分类名称已存在');
        }
        $data = $this->service->buildSaveData($data);
        $id = $this->service->transaction(fn () => $this->service->create($data + ['created_at' => now(), 'updated_at' => now()]));
        OperationLogger::log(request(), 'product_category.create', 'product_category', (int) $id, ['name' => $data['name'], 'parent_id' => $data['parent_id']]);

        return $this->success(['id' => (int) $id]);
    }

    public function update($id)
    {
        $id = (int) $id;
        $data = (new ProductCategoryValidate())->forSave(request()->param());
        if ($this->service->existsName($data['name'], $id)) {
            throw ApiException::param('分类名称已存在');
        }
        $data = $this->service->buildSaveData($data, $id);
        $this->service->transaction(function () use ($id, $data): void {
            $this->service->update($id, $data + ['updated_at' => now()]);
            $this->service->refreshDescendants($id);
        });
        OperationLogger::log(request(), 'product_category.update', 'product_category', $id, ['name' => $data['name'], 'parent_id' => $data['parent_id']]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        $id = (int) $id;
        if ($this->service->childrenCount($id) > 0) {
            throw ApiException::param('该分类下还有子分类，不能删除');
        }
        if ($this->service->referencedCount($id) > 0) {
            throw ApiException::param('该分类下还有产品，不能删除');
        }
        $this->service->transaction(fn () => $this->service->softDelete($id));
        OperationLogger::log(request(), 'product_category.delete', 'product_category', $id, ['id' => $id]);

        return $this->success(null, 'ok');
    }
}
