<?php
declare(strict_types=1);

namespace app\service;

use think\db\Query;
use think\facade\Db;

/**
 * 用户（管理员）域服务：列表不返回 password_hash，角色读写收口在此。
 */
class UserService extends BaseService
{
    protected array $filterRules = [
        'username' => ['field' => 'a.username', 'type' => 'like'],
    ];

    protected array $sortRules = [
        'id'         => 'a.id',
        'username'   => 'a.username',
        'created_at' => 'a.created_at',
    ];

    protected string $defaultSort = 'a.id desc';

    public function baseQuery(): Query
    {
        return Db::name('admins')->alias('a')
            ->field('a.id, a.username, a.created_at')
            ->whereNull('a.deleted_at');
    }

    /** @return array{list: array<int, mixed>, total: int, page: int, page_size: int} */
    public function paginate(array $input): array
    {
        return $this->list($this->baseQuery(), $input);
    }

    /** @return array<int, int> */
    public function roleIdsOf(int $adminId): array
    {
        $rows = Db::name('admin_role')->where('admin_id', $adminId)->column('role_id');

        return array_values(array_map('intval', $rows));
    }

    /** @param array<int, int> $roleIds */
    public function replaceRoles(int $adminId, array $roleIds): void
    {
        Db::name('admin_role')->where('admin_id', $adminId)->delete();
        foreach (array_values(array_unique($roleIds)) as $roleId) {
            $roleId = (int) $roleId;
            if ($roleId > 0 && Db::name('role')->where('id', $roleId)->whereNull('deleted_at')->count() > 0) {
                Db::name('admin_role')->insert([
                    'admin_id'   => $adminId,
                    'role_id'    => $roleId,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}
