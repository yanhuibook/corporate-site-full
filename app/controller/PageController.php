<?php

namespace app\controller;

use app\model\Setting;
use think\facade\View;

class PageController
{
    public function about()
    {
        $settings = Setting::allAsMap();
        return View::fetch('page/about', ['settings' => $settings]);
    }

    public function contact()
    {
        $settings = Setting::allAsMap();
        return View::fetch('page/contact', ['settings' => $settings]);
    }
}
