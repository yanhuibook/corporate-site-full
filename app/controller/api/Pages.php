<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\OperationLogger;
use app\service\PageService;

/**
 * 后台单页内容读写
 */
class Pages extends \app\BaseController
{
    private PageService $service;

    public function __construct()
    {
        $this->service = new PageService();
    }

    public function index()
    {
        return $this->success(['list' => $this->service->adminTree()]);
    }

    public function save()
    {
        $payload = request()->param();
        $this->service->saveTree($payload);
        OperationLogger::log(request(), 'pages.update', 'page', 0, ['roots' => array_keys($payload)]);

        return $this->success(null, 'ok');
    }
}
