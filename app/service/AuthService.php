<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use app\model\Admin;
use think\facade\Session;

class AuthService extends BaseService
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 300;

    /**
     * 登录：校验身份、绑定默认角色、建立完整会话并返回身份与 CSRF。
     *
     * @return array{admin: array{id:int,username:string}, csrf_token:string}
     */
    public static function login($data): array
    {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if ($username === '' || $password === '') {
            throw new ApiException(422, '用户名或密码错误');
        }

        $attempts = (int) Session::get('login_attempts', 0);
        $firstAt  = (int) Session::get('login_first_at', 0);
        if ($attempts >= self::MAX_ATTEMPTS && (time() - $firstAt) < self::WINDOW_SECONDS) {
            throw new ApiException(429, '尝试过于频繁，请稍后再试');
        }
        if ($firstAt > 0 && (time() - $firstAt) >= self::WINDOW_SECONDS) {
            Session::set('login_attempts', 0);
            Session::set('login_first_at', 0);
            $attempts = 0;
        }

        $admin = Admin::findByUsername($username);
        if (!$admin || !password_verify($password, (string) $admin->getAttr('password_hash'))) {
            if ($attempts === 0) {
                Session::set('login_first_at', time());
            }
            Session::set('login_attempts', $attempts + 1);
            throw new ApiException(401, '用户名或密码错误');
        }

        // 存量管理员（手工添加）没有角色时，首次登录自动绑定默认「管理员」角色。
        $permission = new PermissionService();
        $adminId = (int) $admin->getAttr('id');
        if ($permission->roleIds($adminId) === []) {
            $roleId = $permission->roleIdByCode(PermissionService::SUPER_ROLE);
            if ($roleId > 0) {
                $permission->bindRole($adminId, $roleId);
            }
        }

        Session::regenerate();
        Session::set('admin_id', $adminId);
        Session::set('admin_username', (string) $admin->getAttr('username'));
        Session::set('login_attempts', 0);
        Session::set('login_first_at', 0);
        $csrf = bin2hex(random_bytes(32));
        Session::set('csrf_token', $csrf);

        return [
            'admin' => [
                'id' => $adminId,
                'username' => (string) $admin->getAttr('username'),
            ],
            'csrf_token' => $csrf,
        ];
    }

    public static function logout(): void
    {
        Session::clear();
        Session::destroy();
    }

    /**
     * 当前身份与 CSRF；token 缺失时主动补发。
     *
     * @return array{admin: array{id:int,username:string}, csrf_token:string}
     */
    public static function me(): array
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            throw new ApiException(401, '未登录');
        }

        return [
            'admin' => [
                'id' => $adminId,
                'username' => (string) Session::get('admin_username', ''),
            ],
            'csrf_token' => self::ensureCsrf(),
        ];
    }

    /** CSRF 令牌；缺失时生成并写入会话。 */
    public static function csrf(): array
    {
        return ['csrf_token' => self::ensureCsrf()];
    }

    private static function ensureCsrf(): string
    {
        $token = (string) Session::get('csrf_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set('csrf_token', $token);
        }

        return $token;
    }
}
