<?php
declare(strict_types=1);

namespace app\controller;

use app\model\Product as ProductModel;
use app\service\SettingService;
use app\service\PublicView;

/**
 * 公开产品列表与详情：只读上架产品
 */
class Product extends \app\BaseController
{
    public function index()
    {
        return response(PublicView::fetch('product/index', [
            'settings' => SettingService::publicSettings(),
            'list' => ProductModel::onSale()->paginate(['list_rows' => 12])
        ]));
    }

    public function read($id)
    {
        $product = ProductModel::where('status', 'on_sale')->find((int) $id);
        if (!$product) {
            abort(404, '产品不存在');
        }
        return response(PublicView::fetch('product/detail', [
            'settings' => SettingService::publicSettings(),
            'product' => $product
        ]));
    }
}
