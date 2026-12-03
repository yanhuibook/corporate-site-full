<?php
declare(strict_types=1);

namespace app\controller\api;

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

        return $this->success(null, 'ok');
    }
}
