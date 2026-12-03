<?php
declare(strict_types=1);

namespace app\validate;



/**
 * 新闻字段校验
 */
class NewsValidate extends BaseValidate
{
    protected $rule = [
        'title' => 'require|max:200',
        'category_id' => 'number',
        'status' => 'in:published,draft'
    ];

    protected $message = [
        'title.require' => '标题不能为空',
        'title.max' => '标题不能超过200字符'
    ];
}
