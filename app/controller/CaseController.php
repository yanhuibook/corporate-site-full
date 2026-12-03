<?php
declare(strict_types=1);

namespace app\controller;

use app\model\CaseStudy;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 公开案例列表与详情：只读已发布案例
 */
class CaseController extends \app\BaseController
{
    public function index()
    {
        return response(PublicView::fetch('case/index', [
            'settings' => SettingService::publicSettings(),
            'list' => CaseStudy::published()->paginate(['list_rows' => 12])
        ]));
    }

    public function read($id)
    {
        $case = CaseStudy::where('status', 'published')->find((int) $id);
        if (!$case) {
            abort(404, '案例不存在');
        }
        return response(PublicView::fetch('case/detail', [
            'settings' => SettingService::publicSettings(),
            'case' => $case
        ]));
    }
}
