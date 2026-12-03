<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\OperationLogger;
use app\service\SettingService;

/**
 * 后台站点设置读写
 */
class Settings extends \app\BaseController
{
    public function index()
    {
        return $this->success(SettingService::allSettings());
    }

    public function save()
    {
        SettingService::saveAll(request()->param());
        OperationLogger::log(request(), 'settings.update', 'settings', 0, ['keys' => array_keys(request()->param())]);

        return $this->success(null, 'ok');
    }
}
