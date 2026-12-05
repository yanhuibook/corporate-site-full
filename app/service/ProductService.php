<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

class ProductService extends ContentService
{
    protected string $table = 'products';
    protected string $alias = 'p';

    protected array $filterRules = [
        'keyword'     => ['field' => 'p.name', 'type' => 'like'],
        'category_id' => ['field' => 'p.category_id', 'type' => 'eq-int', 'min' => 1],
        'status'      => ['field' => 'p.status', 'type' => 'enum', 'values' => ['on_sale', 'off_sale']],
    ];

    protected array $sortRules = [
        'id'   => 'p.id',
        'name' => 'p.name',
    ];

    protected string $defaultSort = 'p.id desc';

    public function paginate(array $input): array
    {
        $result = parent::paginate($input);
        $ids = array_values(array_unique(array_filter(array_column($result['list'], 'category_id'))));
        $names = $ids ? Db::name('product_categories')->whereIn('id', $ids)->column('name', 'id') : [];
        foreach ($result['list'] as &$row) {
            $row['category_name'] = $names[$row['category_id']] ?? ($row['category'] ?? '');
        }
        unset($row);

        return $result;
    }
}
