<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use think\facade\Db;

class ProductCategoryService extends ContentService
{
    public const MAX_LEVEL = 3;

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
        'level' => 'c.level',
    ];

    protected string $defaultSort = 'c.level asc, c.sort asc, c.id asc';

    public function paginate(array $input): array
    {
        return $this->list(Db::name($this->table)->alias($this->alias)->whereNull('c.deleted_at'), $input);
    }

    public function enabledOptions(): array
    {
        $rows = Db::name($this->table)
            ->whereNull('deleted_at')
            ->where('status', 'enabled')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->field('id, parent_id, level, path, name')
            ->select()
            ->toArray();

        $parentIds = Db::name($this->table)->whereNull('deleted_at')->where('parent_id', '>', 0)->column('parent_id');
        $parentIdSet = [];
        foreach ($parentIds as $parentId) {
            $parentIdSet[(int) $parentId] = true;
        }

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['parent_id'] = (int) ($row['parent_id'] ?? 0);
            $row['level'] = (int) ($row['level'] ?? 1);
            if ((string) ($row['path'] ?? '') === '') {
                $row['path'] = (string) $row['name'];
            }
            $row['leaf'] = !isset($parentIdSet[$row['id']]);
        }
        unset($row);

        return $rows;
    }

    /** @param array<string, mixed> $data */
    public function buildSaveData(array $data, int $excludeId = 0): array
    {
        $parentId = max(0, (int) ($data['parent_id'] ?? 0));
        $level = 1;
        $path = (string) $data['name'];

        if ($parentId > 0) {
            if ($parentId === $excludeId || $this->isDescendant($parentId, $excludeId)) {
                throw ApiException::param('父级分类不能选择自己或自己的子分类');
            }
            $parent = Db::name($this->table)->whereNull('deleted_at')->find($parentId);
            if (!$parent || ($parent['status'] ?? '') !== 'enabled') {
                throw ApiException::param('请选择有效的父级分类');
            }
            $parentLevel = (int) ($parent['level'] ?? 1);
            if ($parentLevel >= self::MAX_LEVEL) {
                throw ApiException::param('产品分类最多支持三级');
            }
            $level = $parentLevel + 1;
            $parentPath = trim((string) ($parent['path'] ?? ''));
            $parentName = (string) ($parent['name'] ?? '');
            $prefix = $parentPath !== '' ? $parentPath : $parentName;
            $path = ($prefix !== '' ? $prefix . ' / ' : '') . $data['name'];
        }

        return array_merge($data, [
            'parent_id' => $parentId,
            'level' => $level,
            'path' => $path,
        ]);
    }

    public function refreshDescendants(int $id): void
    {
        $parent = $this->find($id);
        if (!$parent) {
            return;
        }
        $children = Db::name($this->table)
            ->whereNull('deleted_at')
            ->where('parent_id', $id)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        $parentPath = trim((string) ($parent['path'] ?? ''));
        $prefix = $parentPath !== '' ? $parentPath : (string) ($parent['name'] ?? '');

        foreach ($children as $child) {
            $childId = (int) $child['id'];
            $childPath = ($prefix !== '' ? $prefix . ' / ' : '') . (string) ($child['name'] ?? '');
            Db::name($this->table)->where('id', $childId)->update([
                'level' => (int) ($parent['level'] ?? 1) + 1,
                'path' => $childPath,
                'updated_at' => now(),
            ]);
            $this->refreshDescendants($childId);
        }
    }

    public function existsName(string $name, int $excludeId = 0): bool
    {
        $query = Db::name($this->table)->where('name', $name)->whereNull('deleted_at');
        if ($excludeId > 0) {
            $query->where('id', '<>', $excludeId);
        }
        return (int) $query->count() > 0;
    }

    public function childrenCount(int $id): int
    {
        return (int) Db::name($this->table)->where('parent_id', $id)->whereNull('deleted_at')->count();
    }

    public function referencedCount(int $id): int
    {
        return (int) Db::name('products')->where('category_id', $id)->whereNull('deleted_at')->count();
    }

    public function isSelectable(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        foreach ($this->enabledOptions() as $row) {
            if ((int) $row['id'] === $id) {
                return !empty($row['leaf']);
            }
        }
        return false;
    }

    public function ancestorIds(int $id): string
    {
        $ids = [];
        $current = (int) Db::name($this->table)->whereNull('deleted_at')->where('id', $id)->value('parent_id');
        $seen = [];
        while ($current > 0 && !isset($seen[$current])) {
            $ids[] = $current;
            $seen[$current] = true;
            $current = (int) Db::name($this->table)->whereNull('deleted_at')->where('id', $current)->value('parent_id');
        }
        return implode(',', array_reverse($ids));
    }

    private function isDescendant(int $candidateParentId, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $current = $candidateParentId;
        $seen = [];
        while ($current > 0 && !isset($seen[$current])) {
            if ($current === $id) {
                return true;
            }
            $seen[$current] = true;
            $current = (int) Db::name($this->table)->whereNull('deleted_at')->where('id', $current)->value('parent_id');
        }
        return false;
    }
}
