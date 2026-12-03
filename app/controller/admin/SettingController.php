<?php

namespace app\controller\admin;

use app\model\Setting;
use think\Request;

class SettingController
{
    private const ALLOWED_KEYS = [
        'site_name', 'site_logo', 'contact_address', 'contact_phone',
        'contact_email', 'seo_title', 'seo_description', 'company_intro',
    ];

    public function index()
    {
        return json(['code' => 0, 'data' => Setting::allAsMap()]);
    }

    public function save(Request $request)
    {
        $input = $request->post();
        foreach (self::ALLOWED_KEYS as $key) {
            if (array_key_exists($key, $input)) {
                $value = (string) $input[$key];
                $existing = Setting::where('setting_key', $key)->find();
                if ($existing) {
                    $existing->save(['setting_value' => $value]);
                } else {
                    Setting::create(['setting_key' => $key, 'setting_value' => $value]);
                }
            }
        }
        return json(['code' => 0, 'data' => Setting::allAsMap()]);
    }
}
