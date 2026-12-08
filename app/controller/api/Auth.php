<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\AuthService;
use think\Request;
use think\Response;

/**
 * 后台认证：登录/登出/CSRF/当前用户。
 *
 * 会话生命周期由本控制器编排，业务规则在 AuthService；响应统一走 success()。
 */
class Auth extends \app\BaseController
{
    public function login(Request $request): Response
    {
        return $this->success(AuthService::login($request->param()));
    }

    public function logout(Request $request): Response
    {
        AuthService::logout();

        return $this->success(null, '已退出登录');
    }

    public function csrf(Request $request): Response
    {
        return $this->success(AuthService::csrf());
    }

    /**
     * 当前登录身份。
     *
     * @auth false 已登录即可读取自己的信息，不要求权限节点
     */
    public function me(Request $request): Response
    {
        return $this->success(AuthService::me());
    }

    /**
     * 当前登录用户自助修改密码。
     *
     * @auth false 已登录即可修改自己的密码，不要求权限节点
     */
    public function changePassword(Request $request): Response
    {
        return $this->success(AuthService::changePassword($request->param()));
    }
}
