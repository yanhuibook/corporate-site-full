<?php
declare(strict_types=1);

namespace app\service;

use think\db\Query;
use think\facade\Db;

/**
 * 角色域服务：角色列表 / 启停 / 菜单节点授权。
 * 只管理 type=menu 的授权，不改动 rule:grant 登记的操作节点。
 */
class RoleService extends BaseService
{
    protected array $filterRules = [
        'keyword' => ['field' => 'r.name', 'type' => 'like'],
        'code'    => ['field' => 'r.code', 'type' => 'like'],
        'status'  => ['field' => 'r.status', 'type' => 'enum', 'values' => ['enabled', 'disabled']],
    ];

    protected array $sortRules = [
        'id'         => 'r.id',
        'sort'       => 'r.sort',
        'created_at' => 'r.created_at',
    ];

    protected string $defaultSort = 'r.sort asc, r.id asc';

    public function baseQuery(): Query
    {
        return Db::name('role')->alias('r')
            ->field('r.id, r.name, r.code, r.remark, r.sort, r.status, r.created_at, r.updated_at')
            ->whereNull('r.deleted_at');
    }

    /** @return array{list: array<int, mixed>, total: int, page: int, page_size: int} */
    public function paginate(array $input): array
    {
        $data = $this->list($this->baseQuery(), $input);
        foreach ($data['list'] as &$row) {
            $row['menu_ids'] = $this->menuIdsOf((int) $row['id']);
        }
        unset($row);

        return $data;
    }

    /** @return array<int, array<string, mixed>> */
    public function allEnabled(): array
    {
        return Db::name('role')->whereNull('deleted_at')->where('status', 'enabled')
            ->field('id, name, code, sort, status')->order('sort', 'asc')->select()->toArray();
    }

    /** @return array<int, int> */
    public function menuIdsOf(int $roleId): array
    {
        $ids = Db::name('role_rule')->alias('rr')
            ->join('rule r', 'r.id = rr.rule_id')
            ->where('rr.role_id', $roleId)
            ->where('r.type', 'menu')
            ->whereNull('r.deleted_at')
            ->column('r.id');

        return array_values(array_map('intval', $ids ?: []));
    }

    /** @return array<int, array<string, mixed>> */
    public function menuRules(): array
    {
        return Db::name('rule')->where('type', 'menu')->where('status', 'enabled')->whereNull('deleted_at')
            ->field('id, parent_id, title, node, type, sort')->order('sort', 'asc')->select()->toArray();
    }

    /** @param array<int, int> $menuIds */
    public function replaceMenuIds(int $roleId, array $menuIds): void
    {
        $menuRuleIds = array_values(array_map('intval', Db::name('rule')
            ->where('type', 'menu')->whereNull('deleted_at')->column('id') ?: []));
        if ($menuRuleIds !== []) {
            Db::name('role_rule')->where('role_id', $roleId)->where('rule_id', 'in', $menuRuleIds)->delete();
        }
        foreach (array_values(array_unique($menuIds)) as $ruleId) {
            $ruleId = (int) $ruleId;
            if ($ruleId > 0 && in_array($ruleId, $menuRuleIds, true)) {
                Db::name('role_rule')->insert([
                    'role_id'    => $roleId,
                    'rule_id'    => $ruleId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
