<?php
declare(strict_types=1);

namespace app\service;

class ProductService extends ContentService
{
    protected string $table = 'products';
    protected string $alias = 'p';

    protected array $filterRules = [
        'keyword'  => ['field' => 'p.name', 'type' => 'like'],
        'category' => ['field' => 'p.category', 'type' => 'eq'],
        'status'   => ['field' => 'p.status', 'type' => 'enum', 'values' => ['on_sale', 'off_sale']],
    ];

    protected array $sortRules = [
        'id'   => 'p.id',
        'name' => 'p.name',
    ];

    protected string $defaultSort = 'p.id desc';
}
