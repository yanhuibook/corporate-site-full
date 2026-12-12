<?php
declare(strict_types=1);

namespace app\controller;

use app\service\PageService;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 关于我们：正文来自单页 about，联系方式/Logo 仍来自 settings
 */
class About extends \app\BaseController
{
    public function index()
    {
        $page = (new PageService())->publicRoot('about');
        return response(PublicView::fetch('page/about', [
            'settings' => SettingService::publicSettings(),
            'page' => $page ?? [],
        ]));
    }

    public function section($code)
    {
        $page = (new PageService())->publicChild('about', (string) $code);
        return response(PublicView::fetch('page/section', [
            'settings' => SettingService::publicSettings(),
            'page' => $page ?? [],
        ]), $page ? 200 : 404);
    }
}
