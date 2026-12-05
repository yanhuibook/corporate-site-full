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
        'category_id' => 'require|number|gt:0',
        'status' => 'in:on_sale,off_sale',
        'featured' => 'number'
    ];

    protected $message = [
        'name.require' => '产品名称不能为空',
        'category_id.require' => '请选择产品分类',
        'category_id.gt' => '请选择产品分类'
    ];
}
