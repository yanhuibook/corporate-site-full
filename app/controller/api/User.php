<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\OperationLogger;
use app\service\UserService;
use think\facade\Db;

class User extends \app\BaseController
{
    private UserService $service;

    public function __construct()
    {
        $this->service = new UserService();
    }

    public function index()
    {
        $data = $this->service->paginate(request()->param());
        foreach ($data['list'] as &$row) {
            $row['role_ids'] = $this->service->roleIdsOf((int) $row['id']);
        }
        unset($row);

        return $this->success($data);
    }

    public function roles()
    {
        $rows = Db::name('role')->whereNull('deleted_at')->where('status', 'enabled')
            ->field('id, name, code')->order('sort', 'asc')->select()->toArray();

        return $this->success($rows);
    }

    public function store()
    {
        $username = trim((string) request()->param('username', ''));
        $password = (string) request()->param('password', '');
        $roleIds  = request()->param('role_ids', []);
        if ($username === '' || strlen($password) < 10) {
            return $this->fail(422, '用户名必填且密码至少 10 位');
        }
        if (Db::name('admins')->where('username', $username)->whereNull('deleted_at')->count() > 0) {
            return $this->fail(422, '用户名已存在');
        }

        $id = $this->service->transaction(function () use ($username, $password, $roleIds) {
            $newId = (int) Db::name('admins')->insertGetId([
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            $this->service->replaceRoles($newId, is_array($roleIds) ? $roleIds : []);

            return $newId;
        });

        OperationLogger::log(request(), 'user.create', 'admin', (int) $id, ['username' => $username]);

        return $this->success(['id' => $id]);
    }

    public function update($id)
    {
        $id = (int) $id;
        $username = trim((string) request()->param('username', ''));
        $roleIds  = request()->param('role_ids', []);
        if ($username === '') {
            return $this->fail(422, '用户名必填');
        }
        if (Db::name('admins')->where('username', $username)->where('id', '<>', $id)->whereNull('deleted_at')->count() > 0) {
            return $this->fail(422, '用户名已存在');
        }

        $this->service->transaction(function () use ($id, $username, $roleIds) {
            Db::name('admins')->where('id', $id)->update([
                'username'   => $username,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->service->replaceRoles($id, is_array($roleIds) ? $roleIds : []);
        });
        OperationLogger::log(request(), 'user.update', 'admin', $id, ['username' => $username]);

        return $this->success(null, 'ok');
    }

    public function resetPassword($id)
    {
        $password = (string) request()->param('password', '');
        if (strlen($password) < 10) {
            return $this->fail(422, '密码至少 10 位');
        }
        $this->service->transaction(function () use ($id, $password) {
            Db::name('admins')->where('id', (int) $id)->update([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        });
        OperationLogger::log(request(), 'user.password.reset', 'admin', (int) $id, ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        $id = (int) $id;
        $this->service->transaction(function () use ($id) {
            Db::name('admins')->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
            Db::name('admin_role')->where('admin_id', $id)->delete();
        });
        OperationLogger::log(request(), 'user.delete', 'admin', $id, ['id' => $id]);

        return $this->success(null, 'ok');
    }
}
