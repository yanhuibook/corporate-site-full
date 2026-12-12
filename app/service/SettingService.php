<?php
declare(strict_types=1);

namespace app\service;

use app\model\Setting;

/**
 * 站点设置：公开只读聚合视图，后台全量读写
 */
class SettingService extends BaseService
{
    private static function all(): array
    {
        $rows = Setting::select();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row['setting_value'];
        }
        return $map;
    }

    public static function allSettings(): array
    {
        return self::all();
    }

    public static function publicSettings(): array
    {
        $all = self::all();
        $keys = ['site_name', 'site_logo', 'contact_address', 'contact_phone', 'contact_email', 'seo_title', 'seo_description', 'company_intro'];
        $public = [];
        foreach ($keys as $key) {
            $public[$key] = $all[$key] ?? '';
        }
        return $public;
    }

    public static function saveAll($data): void
    {
        if (!is_array($data)) {
            return;
        }
        foreach ($data as $key => $value) {
            if (!is_string($key) || !is_scalar($value)) {
                continue;
            }
            $existing = Setting::withTrashed()->where('setting_key', $key)->find();
            if ($existing) {
                if ($existing['deleted_at'] !== null) {
                    $existing->restore();
                }
                $existing->save(['setting_value' => (string) $value]);
            } else {
                Setting::create(['setting_key' => $key, 'setting_value' => (string) $value]);
            }
        }
    }
}
