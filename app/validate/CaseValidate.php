<?php
declare(strict_types=1);

namespace app\validate;



/**
 * 案例字段校验
 */
class CaseValidate extends BaseValidate
{
    protected $rule = [
        'title' => 'require|max:200',
        'status' => 'in:published,draft',
        'featured' => 'number'
    ];

    protected $message = [
        'title.require' => '案例标题不能为空'
    ];
}
