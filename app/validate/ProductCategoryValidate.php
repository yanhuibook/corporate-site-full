<?php
declare(strict_types=1);

namespace app\validate;

class ProductCategoryValidate extends BaseValidate
{
    /** @return array{name: string, parent_id: int, sort: int, status: string} */
    public function forSave(array $data): array
    {
        $name = $this->requireText($data['name'] ?? '', '分类名称不能为空');
        if (mb_strlen($name) > 100) {
            $this->fail('分类名称不能超过 100 字符');
        }

        return [
            'name'      => $name,
            'parent_id' => $this->requireNonNegativeInt($data['parent_id'] ?? 0, '父级分类无效'),
            'sort'      => $this->requireNonNegativeInt($data['sort'] ?? 0, '排序不能为负数'),
            'status'    => $this->requireInList((string) ($data['status'] ?? 'enabled'), ['enabled', 'disabled'], '分类状态无效'),
        ];
    }
}
