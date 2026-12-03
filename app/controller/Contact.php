<?php
declare(strict_types=1);

namespace app\controller;

use app\service\SettingService;
use app\service\PublicView;

/**
 * 联系我们：只读 settings 联系方式，无表单提交
 */
class Contact extends \app\BaseController
{
    public function index()
    {
        return response(PublicView::fetch('page/contact', ['settings' => SettingService::publicSettings()]));
    }
}
