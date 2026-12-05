<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

class ProductCategoryService extends ContentService
{
    protected string $table = 'product_categories';
    protected string $alias = 'c';

    protected array $filterRules = [
        'keyword' => ['field' => 'c.name', 'type' => 'like'],
        'status'  => ['field' => 'c.status', 'type' => 'enum', 'values' => ['enabled', 'disabled']],
    ];

    protected array $sortRules = [
        'id'   => 'c.id',
        'name' => 'c.name',
        'sort' => 'c.sort',
    ];

    protected string $defaultSort = 'c.sort asc, c.id asc';

    public function paginate(array $input): array
    {
        return $this->list(Db::name($this->table)->alias($this->alias)->whereNull('c.deleted_at'), $input);
    }

    public function enabledOptions(): array
    {
        return Db::name($this->table)
            ->whereNull('deleted_at')
            ->where('status', 'enabled')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->field('id, name')
            ->select()
            ->toArray();
    }

    public function existsName(string $name, int $excludeId = 0): bool
    {
        $query = Db::name($this->table)->where('name', $name)->whereNull('deleted_at');
        if ($excludeId > 0) {
            $query->where('id', '<>', $excludeId);
        }
        return (int) $query->count() > 0;
    }

    public function referencedCount(int $id): int
    {
        return (int) Db::name('products')->where('category_id', $id)->whereNull('deleted_at')->count();
    }
}
