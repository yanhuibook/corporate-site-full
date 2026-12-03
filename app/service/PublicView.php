<?php
declare(strict_types=1);

namespace app\service;



/**
 * 公开站模板渲染：think-template 的 Template 不接入 view.type，独立实例化并捕获输出。
 */
class PublicView extends BaseService
{
    public static function fetch(string $template, array $vars = []): string
    {
        $tpl = new \think\Template([
            'view_path' => app()->getRootPath() . 'view' . DIRECTORY_SEPARATOR,
            'cache_path' => app()->getRootPath() . 'runtime' . DIRECTORY_SEPARATOR . 'template' . DIRECTORY_SEPARATOR,
            'view_suffix' => 'html'
        ]);
        ob_start();
        try {
            $tpl->fetch($template, $vars);
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
