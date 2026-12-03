<?php
declare(strict_types=1);

namespace app\service;

class NewsService extends ContentService
{
    protected string $table = 'news';
    protected string $alias = 'n';

    protected array $filterRules = [
        'keyword'     => ['field' => 'n.title', 'type' => 'like'],
        'category_id' => ['field' => 'n.category_id', 'type' => 'eq-int', 'min' => 1],
        'status'      => ['field' => 'n.status', 'type' => 'enum', 'values' => ['draft', 'published']],
    ];

    protected array $sortRules = [
        'id'           => 'n.id',
        'published_at' => 'n.published_at',
    ];

    protected string $defaultSort = 'n.id desc';
}
