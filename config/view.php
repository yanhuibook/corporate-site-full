<?php
// 视图配置。公开站由 app\service\PublicView 独立实例化 think\Template 渲染 {extend}/{block}/{volist} 模板；
// 此处保持 php 驱动供其它 view() 调用使用。
return [
    'type'          => 'php',
    'view_dir_name' => 'view',
    'view_path'     => app()->getRootPath() . 'view' . DIRECTORY_SEPARATOR,
    'view_suffix'   => 'html',
    'view_depr'     => DIRECTORY_SEPARATOR,
];
