<?php
declare(strict_types=1);

namespace app\controller;

use app\service\PageService;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 联系我们：联系方式来自 settings，补充正文与章节来自单页 contact
 */
class Contact extends \app\BaseController
{
    public function index()
    {
        $page = (new PageService())->publicRoot('contact');
        return response(PublicView::fetch('page/contact', [
            'settings' => SettingService::publicSettings(),
            'page' => $page ?? [],
        ]));
    }

    public function section($code)
    {
        $page = (new PageService())->publicChild('contact', (string) $code);
        return response(PublicView::fetch('page/section', [
            'settings' => SettingService::publicSettings(),
            'page' => $page ?? [],
        ]), $page ? 200 : 404);
    }
}
