<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\OperationLogger;
use app\service\RoleService;
use think\facade\Db;

class Role extends \app\BaseController
{
    private RoleService $service;

    public function __construct()
    {
        $this->service = new RoleService();
    }

    /**
     * 角色列表（分页）
     * @title 角色列表
     */
    public function index()
    {
        return $this->success($this->service->paginate(request()->param()));
    }

    /**
     * 可分配的菜单节点
     * @title 菜单节点列表
     */
    public function menus()
    {
        return $this->success($this->service->menuRules());
    }

    /**
     * 新增角色
     * @title 新增角色
     */
    public function store()
    {
        $name   = trim((string) request()->param('name', ''));
        $code   = trim((string) request()->param('code', ''));
        $remark = trim((string) request()->param('remark', ''));
        $sort   = (int) request()->param('sort', 0);
        $status = (string) request()->param('status', 'enabled');
        if ($name === '' || $code === '') {
            return $this->fail(422, '角色名称和标识必填');
        }
        if (preg_match('/^[a-z][a-z0-9_]*$/', $code) !== 1) {
            return $this->fail(422, '角色标识只能使用小写字母、数字与下划线');
        }
        if (!in_array($status, ['enabled', 'disabled'], true)) {
            return $this->fail(422, '角色状态无效');
        }
        if (Db::name('role')->where('code', $code)->whereNull('deleted_at')->count() > 0) {
            return $this->fail(422, '角色标识已存在');
        }

        $id = $this->service->transaction(function () use ($name, $code, $remark, $sort, $status) {
            return (int) Db::name('role')->insertGetId([
                'name'       => $name,
                'code'       => $code,
                'remark'     => $remark,
                'sort'       => $sort,
                'status'     => $status,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });
        OperationLogger::log(request(), 'role.create', 'role', $id, ['code' => $code]);

        return $this->success(['id' => $id]);
    }

    /**
     * 编辑角色（标识不可修改，super 只读）
     * @title 编辑角色
     */
    public function update($id)
    {
        $id = (int) $id;
        $row = Db::name('role')->where('id', $id)->whereNull('deleted_at')->find();
        if (!$row) {
            return $this->fail(404, '角色不存在');
        }
        if ($row['code'] === 'super') {
            return $this->fail(422, '超级管理员角色不可修改');
        }

        $name   = trim((string) request()->param('name', ''));
        $remark = trim((string) request()->param('remark', ''));
        $sort   = (int) request()->param('sort', 0);
        $status = (string) request()->param('status', 'enabled');
        if ($name === '') {
            return $this->fail(422, '角色名称必填');
        }
        if (!in_array($status, ['enabled', 'disabled'], true)) {
            return $this->fail(422, '角色状态无效');
        }

        Db::name('role')->where('id', $id)->update([
            'name'       => $name,
            'remark'     => $remark,
            'sort'       => $sort,
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        OperationLogger::log(request(), 'role.update', 'role', $id, ['code' => $row['code']]);

        return $this->success(null, 'ok');
    }

    /**
     * 删除角色（super 与已分配给用户的角色不可删）
     * @title 删除角色
     */
    public function delete($id)
    {
        $id = (int) $id;
        $row = Db::name('role')->where('id', $id)->whereNull('deleted_at')->find();
        if (!$row) {
            return $this->fail(404, '角色不存在');
        }
        if ($row['code'] === 'super') {
            return $this->fail(422, '超级管理员角色不可删除');
        }
        if (Db::name('admin_role')->where('role_id', $id)->count() > 0) {
            return $this->fail(422, '该角色已分配给用户，请先解除分配');
        }

        $this->service->transaction(function () use ($id) {
            Db::name('role')->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
            Db::name('role_rule')->where('role_id', $id)->delete();
        });
        OperationLogger::log(request(), 'role.delete', 'role', $id, ['code' => $row['code']]);

        return $this->success(null, 'ok');
    }

    /**
     * 给角色分配可见菜单（只写 type=menu 节点）
     * @title 分配角色菜单
     */
    public function assignMenus($id)
    {
        $id = (int) $id;
        $row = Db::name('role')->where('id', $id)->whereNull('deleted_at')->find();
        if (!$row) {
            return $this->fail(404, '角色不存在');
        }
        if ($row['code'] === 'super') {
            return $this->fail(422, '超级管理员角色始终可见全部菜单');
        }
        $menuIds = request()->param('menu_ids', []);
        $menuIds = is_array($menuIds) ? $menuIds : [];

        $this->service->transaction(function () use ($id, $menuIds) {
            $this->service->replaceMenuIds($id, $menuIds);
        });
        OperationLogger::log(request(), 'role.menus', 'role', $id, ['code' => $row['code']]);

        return $this->success(null, 'ok');
    }
}
