<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use app\model\Admin;
use think\facade\Db;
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
     * @return array{admin: array{id:int,username:string,menus:array,is_super:bool}, csrf_token:string}
     */
    public static function me(): array
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            throw new ApiException(401, '未登录');
        }

        $permission = new PermissionService();
        $roleIds    = $permission->roleIds($adminId);
        $isSuper    = $permission->hasSuper($roleIds);
        $menuQuery  = Db::name('rule')->where('type', 'menu')->where('status', 'enabled')->whereNull('deleted_at');
        if ($isSuper) {
            $menus = array_values($menuQuery->column('node'));
        } else {
            $ruleIds = $roleIds ? Db::name('role_rule')->where('role_id', 'in', $roleIds)->column('rule_id') : [];
            $menus   = $ruleIds ? array_values($menuQuery->where('id', 'in', $ruleIds)->column('node')) : [];
        }

        return [
            'admin' => [
                'id'        => $adminId,
                'username'  => (string) Session::get('admin_username', ''),
                'menus'     => $menus,
                'is_super'  => $isSuper,
            ],
            'csrf_token' => self::ensureCsrf(),
        ];
    }

    /** CSRF 令牌；缺失时生成并写入会话。 */
    public static function csrf(): array
    {
        return ['csrf_token' => self::ensureCsrf()];
    }

    /**
     * 当前登录管理员自助修改密码。
     *
     * 校验顺序：已登录 → 当前密码正确 → 新密码≥10 位 → 两次一致 → 不得与旧密码相同。
     * 日志只记账号 id，绝不记录任何密码明文或哈希。
     */
    public static function changePassword($data): array
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            throw new ApiException(401, '未登录');
        }

        $admin = Admin::find($adminId);
        if (!$admin) {
            throw new ApiException(401, '账号不存在');
        }

        $old    = (string) ($data['old_password'] ?? '');
        $new    = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');
        $hash   = (string) $admin->getAttr('password_hash');

        if (!password_verify($old, $hash)) {
            throw new ApiException(422, '当前密码不正确');
        }
        if (strlen($new) < 10) {
            throw new ApiException(422, '新密码至少 10 位');
        }
        if ($new !== $confirm) {
            throw new ApiException(422, '两次输入的新密码不一致');
        }
        if (password_verify($new, $hash)) {
            throw new ApiException(422, '新密码不能与当前密码相同');
        }

        $admin->save([
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        OperationLogger::log(request(), 'user.password.change', 'admin', $adminId, ['id' => $adminId]);

        return ['message' => '密码已修改'];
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
