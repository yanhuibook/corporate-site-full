<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\PermissionService;
use app\support\RuleNode;
use Closure;
use think\facade\Session;
use think\Request;
use think\Response;

class AdminAuth
{
    public function __construct(private PermissionService $permission)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $adminId = (int) Session::get('admin_id', 0);
        if ($adminId <= 0) {
            return json(['code' => 401, 'message' => '未登录或会话已过期'], 401);
        }

        if (in_array($request->method(), ['POST', 'PUT', 'DELETE', 'PATCH'], true)) {
            $token = (string) $request->header('X-CSRF-Token', '');
            $sessionToken = (string) Session::get('csrf_token', '');
            if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
                return json(['code' => 419, 'message' => 'CSRF 校验失败'], 419);
            }
        }

        $controller = (string) $request->controller();
        $action     = (string) $request->action();
        if ($controller !== '' && $action !== '' && !RuleNode::isExempt($controller, $action)) {
            $node = RuleNode::node($controller, $action);
            if (!$this->permission->can($adminId, $node)) {
                return json(['code' => 403, 'message' => '没有操作权限'], 403);
            }
        }

        return $next($request);
    }
}
