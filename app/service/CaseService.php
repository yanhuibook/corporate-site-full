<?php
declare(strict_types=1);

namespace app\service;

class CaseService extends ContentService
{
    protected string $table = 'cases';
    protected string $alias = 'c';

    protected array $filterRules = [
        'keyword' => ['field' => 'c.title', 'type' => 'like'],
        'client'  => ['field' => 'c.client', 'type' => 'eq'],
        'status'  => ['field' => 'c.status', 'type' => 'enum', 'values' => ['draft', 'published']],
    ];

    protected array $sortRules = [
        'id'    => 'c.id',
        'title' => 'c.title',
    ];

    protected string $defaultSort = 'c.id desc';
}
