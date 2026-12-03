<?php

namespace app\controller\admin;

use app\model\Admin;
use think\facade\Session;
use think\Request;

class AuthController
{
    public function login(Request $request)
    {
        $username = trim((string) $request->post('username', ''));
        $password = (string) $request->post('password', '');

        if ($username === '' || $password === '') {
            return json(['code' => 422, 'message' => '请输入用户名和密码'], 422);
        }

        $admin = Admin::where('username', $username)->find();
        if (!$admin || !password_verify($password, $admin->password_hash)) {
            return json(['code' => 401, 'message' => '用户名或密码错误'], 401);
        }

        Session::set('admin_id', $admin->id);
        Session::set('admin_name', $admin->username);
        Session::set('csrf_token', bin2hex(random_bytes(32)));

        return json([
            'code' => 0,
            'data' => [
                'id' => $admin->id,
                'username' => $admin->username,
                'csrf_token' => Session::get('csrf_token'),
            ],
        ]);
    }

    public function logout()
    {
        Session::delete('admin_id');
        Session::delete('admin_name');
        Session::delete('csrf_token');
        return json(['code' => 0]);
    }

    public function me()
    {
        if (!Session::has('admin_id')) {
            return json(['code' => 401, 'message' => '未登录'], 401);
        }
        return json([
            'code' => 0,
            'data' => [
                'id' => Session::get('admin_id'),
                'username' => Session::get('admin_name'),
                'csrf_token' => Session::get('csrf_token'),
            ],
        ]);
    }

    public function csrf()
    {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return json(['code' => 0, 'data' => ['csrf_token' => Session::get('csrf_token')]]);
    }
}
