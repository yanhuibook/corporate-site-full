<?php
declare(strict_types=1);

namespace app\controller;

use app\service\SettingService;
use app\service\PublicView;

/**
 * 关于我们：公司简介来自 settings
 */
class About extends \app\BaseController
{
    public function index()
    {
        return response(PublicView::fetch('page/about', ['settings' => SettingService::publicSettings()]));
    }
}
