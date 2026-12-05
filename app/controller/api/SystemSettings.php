<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\OperationLogger;
use app\service\SystemSettingsService;
use app\validate\SystemSettingsValidate;
use think\Request;

class SystemSettings extends \app\BaseController
{
    public function index()
    {
        return $this->success(SystemSettingsService::all());
    }

    public function upload()
    {
        return $this->success(SystemSettingsService::uploadConfig());
    }

    public function save()
    {
        $before = SystemSettingsService::all();
        /** @var Request $request */
        $request = request();
        $payload = (new SystemSettingsValidate())->forSave($request->param());
        $settings = SystemSettingsService::save($payload);
        if (!empty($before[SystemSettingsService::KEY_MAINTENANCE]['log_settings_changes'])) {
            OperationLogger::log($request, 'system_settings.update', 'settings', 0, ['keys' => array_keys($payload)]);
        }

        return $this->success($settings, '已保存');
    }
}
