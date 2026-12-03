<?php
declare(strict_types=1);

namespace app\validate;



/**
 * 产品字段校验
 */
class ProductValidate extends BaseValidate
{
    protected $rule = [
        'name' => 'require|max:200',
        'status' => 'in:on_sale,off_sale',
        'featured' => 'number'
    ];

    protected $message = [
        'name.require' => '产品名称不能为空'
    ];
}
