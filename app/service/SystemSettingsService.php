<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

/**
 * 系统设置：文件上传限制、运行维护策略。
 * 复用 yc_settings 键值表，JSON 值统一存 setting_value。
 */
class SystemSettingsService extends BaseService
{
    public const KEY_UPLOAD_GLOBAL = 'system.upload.global';
    public const KEY_UPLOAD_CATEGORIES = 'system.upload.categories';
    public const KEY_MAINTENANCE = 'system.maintenance';

    public const CATEGORY_META = [
        'image' => [
            'label' => '图片',
            'dir' => 'images',
            'formats' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'max_size_mb' => 5,
            'mime' => [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
            ],
        ],
        'video' => [
            'label' => '视频',
            'dir' => 'videos',
            'formats' => ['mp4'],
            'max_size_mb' => 100,
            'mime' => ['mp4' => 'video/mp4'],
        ],
        'audio' => [
            'label' => '音频',
            'dir' => 'audios',
            'formats' => ['mp3'],
            'max_size_mb' => 20,
            'mime' => ['mp3' => 'audio/mpeg', 'mpeg' => 'audio/mpeg'],
        ],
        'document' => [
            'label' => '文档',
            'dir' => 'documents',
            'formats' => ['txt', 'docx', 'xlsx', 'pdf'],
            'max_size_mb' => 20,
            'mime' => [
                'txt' => 'text/plain',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'pdf' => 'application/pdf',
            ],
        ],
    ];

    public static function defaults(): array
    {
        $categories = [];
        foreach (self::CATEGORY_META as $value => $meta) {
            $categories[$value] = [
                'enabled' => true,
                'formats' => $meta['formats'],
                'max_size_mb' => $meta['max_size_mb'],
            ];
        }

        return [
            self::KEY_UPLOAD_GLOBAL => [
                'enabled' => true,
                'max_file_size_mb' => 100,
                'max_files' => 5,
                'hash_dedupe' => true,
            ],
            self::KEY_UPLOAD_CATEGORIES => $categories,
            self::KEY_MAINTENANCE => [
                'log_retention_days' => 180,
                'log_settings_changes' => true,
            ],
        ];
    }

    public static function all(): array
    {
        $result = self::defaults();
        $rows = Db::name('settings')
            ->whereIn('setting_key', array_keys($result))
            ->whereNull('deleted_at')
            ->select();

        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if (!array_key_exists($key, $result)) {
                continue;
            }
            $decoded = json_decode((string) ($row['setting_value'] ?? ''), true);
            if (is_array($decoded)) {
                $result[$key] = array_replace_recursive($result[$key], $decoded);
            }
        }

        return $result;
    }

    public static function uploadConfig(): array
    {
        $all = self::all();

        return [
            'global' => $all[self::KEY_UPLOAD_GLOBAL],
            'categories' => self::categoryOptions(),
        ];
    }

    public static function categoryOptions(): array
    {
        $all = self::all();
        $configured = $all[self::KEY_UPLOAD_CATEGORIES];
        $options = [];

        foreach (self::CATEGORY_META as $value => $meta) {
            $setting = $configured[$value] ?? [];
            $enabled = (bool) ($setting['enabled'] ?? true);
            if (!$enabled) {
                continue;
            }

            $formats = array_values(array_intersect(
                (array) ($setting['formats'] ?? $meta['formats']),
                $meta['formats']
            ));
            if (empty($formats)) {
                $formats = $meta['formats'];
            }

            $maxMb = max(1, (int) ($setting['max_size_mb'] ?? $meta['max_size_mb']));
            $options[] = [
                'value' => $value,
                'label' => $meta['label'],
                'dir' => $meta['dir'],
                'enabled' => true,
                'formats' => $formats,
                'ext' => $formats,
                'mime' => array_values(array_unique(array_map(function ($ext) use ($meta) {
                    return $meta['mime'][$ext] ?? 'application/octet-stream';
                }, $formats))),
                'accept' => '.' . implode(',.', $formats),
                'max_size' => $maxMb * 1048576,
                'max_size_mb' => $maxMb,
            ];
        }

        return $options;
    }

    public static function categoryConfig(string $category): ?array
    {
        foreach (self::categoryOptions() as $option) {
            if ($option['value'] === $category) {
                return $option;
            }
        }

        return null;
    }

    public static function mimeForExt(string $category, string $ext): string
    {
        $ext = strtolower($ext);

        return (string) (self::CATEGORY_META[$category]['mime'][$ext] ?? '');
    }

    public static function save(array $payload): array
    {
        foreach ($payload as $key => $value) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE);
            $existing = Db::name('settings')->where('setting_key', $key)->whereNull('deleted_at')->find();
            if ($existing) {
                Db::name('settings')->where('id', (int) $existing['id'])->update([
                    'setting_value' => $json,
                    'updated_at' => now(),
                ]);
            } else {
                Db::name('settings')->insert([
                    'setting_key' => $key,
                    'setting_value' => $json,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return self::all();
    }
}
