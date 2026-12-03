<?php
declare(strict_types=1);

namespace app\service;

use think\facade\App;
use think\facade\Db;

/**
 * 后台仪表盘系统信息采集。
 *
 * 只返回运维可感知的非敏感信息：版本、数据库类型/库名、组件支持与业务能力。
 * 不返回账号、密码、主机、端口、绝对路径或 phpinfo 内容。
 */
class SystemInfoService
{
    /** 组件白名单：只检测已知能力，不做全量扩展枚举。 */
    private const COMPONENTS = [
        ['key' => 'pdo_mysql', 'name' => 'MySQL PDO 驱动', 'required' => true, 'note' => '数据库连接必需'],
        ['key' => 'mbstring',  'name' => 'mbstring 多字节支持', 'required' => true, 'note' => '中文内容处理必需'],
        ['key' => 'fileinfo',  'name' => 'fileinfo 文件类型识别', 'required' => true, 'note' => '上传 MIME 校验必需'],
        ['key' => 'session',   'name' => 'Session 支持', 'required' => true, 'note' => '后台登录态必需'],
        ['key' => 'openssl',   'name' => 'OpenSSL', 'required' => true, 'note' => '安全通信与哈希支持'],
        ['key' => 'gd',        'name' => 'GD 图像处理', 'required' => false, 'note' => '可选：图片缩略图增强'],
        ['key' => 'curl',      'name' => 'cURL', 'required' => false, 'note' => '可选：外部接口调用'],
        ['key' => 'zip',       'name' => 'Zip', 'required' => false, 'note' => '可选：压缩包处理'],
    ];

    public static function detect(): array
    {
        $notices = [];

        $database     = self::database($notices);
        $runtime      = self::runtime();
        $components   = self::components();
        $capabilities = self::capabilities($notices);

        $missingRequired = array_filter($components, static function (array $item): bool {
            return $item['required'] && !$item['supported'];
        });

        $healthy = $database['connection'] === 'ok'
            && $capabilities['upload_directory_writable']
            && count($missingRequired) === 0;

        return [
            'checked_at'  => date('Y-m-d H:i:s'),
            'status'      => $healthy ? 'healthy' : 'degraded',
            'runtime'     => $runtime,
            'database'    => $database,
            'components'  => $components,
            'capabilities' => $capabilities,
            'notices'     => array_values(array_unique($notices)),
        ];
    }

    private static function runtime(): array
    {
        try {
            $version = (string) App::version();
        } catch (\Throwable $e) {
            $version = \think\App::VERSION;
        }

        return [
            'php_version' => PHP_VERSION,
            'framework'   => 'ThinkPHP ' . ($version !== '' ? $version : \think\App::VERSION),
            'app_env'     => config('app.app_debug') ? 'dev' : 'prod',
            'timezone'    => (string) config('app.default_timezone', date_default_timezone_get()),
        ];
    }

    /**
     * @param array<int, string> $notices
     * @return array<string, mixed>
     */
    private static function database(array &$notices): array
    {
        $config    = config('database') ?: [];
        $default   = (string) ($config['default'] ?? 'mysql');
        $conn      = $config['connections'][$default] ?? [];
        $version   = '';
        $connected = false;

        try {
            $rows    = Db::query('SELECT VERSION() AS version');
            $version = (string) ($rows[0]['version'] ?? '');
            $connected = true;
        } catch (\Throwable $e) {
            $notices[] = '数据库连接失败，请检查数据库配置与服务状态。';
        }

        return [
            'type'       => (string) ($conn['type'] ?? $default),
            'name'       => (string) ($conn['database'] ?? ''),
            'version'    => $version,
            'charset'    => (string) ($conn['charset'] ?? ''),
            'prefix'     => (string) ($conn['prefix'] ?? ''),
            'connection' => $connected ? 'ok' : 'error',
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function components(): array
    {
        $result = [];
        foreach (self::COMPONENTS as $component) {
            $result[] = [
                'key'       => $component['key'],
                'name'      => $component['name'],
                'required'  => $component['required'],
                'supported' => extension_loaded($component['key']),
                'note'      => $component['note'],
            ];
        }

        return $result;
    }

    /**
     * @param array<int, string> $notices
     * @return array<string, mixed>
     */
    private static function capabilities(array &$notices): array
    {
        try {
            $all       = SystemSettingsService::all();
            $global    = $all[SystemSettingsService::KEY_UPLOAD_GLOBAL];
            $maintain  = $all[SystemSettingsService::KEY_MAINTENANCE];
            $categories = SystemSettingsService::categoryOptions();
            $enabledCategories = count(array_filter($categories, static function (array $item): bool {
                return !empty($item['enabled']);
            }));
        } catch (\Throwable $e) {
            $global = ['enabled' => false];
            $maintain = ['log_retention_days' => 0];
            $enabledCategories = 0;
            $notices[] = '系统设置读取失败，上传与日志配置显示为默认值。';
        }

        $uploadDir = App::getRootPath() . 'public' . DIRECTORY_SEPARATOR . 'uploads';
        $writable  = (is_dir($uploadDir) && is_writable($uploadDir))
            || (!is_dir($uploadDir) && is_writable(dirname($uploadDir)));

        if (!empty($global['enabled']) && !$writable) {
            $notices[] = '上传目录不可写，文件上传将无法保存。';
        }

        $commands = config('console.commands') ?: [];

        return [
            'upload_enabled'           => !empty($global['enabled']),
            'enabled_file_categories'  => $enabledCategories,
            'log_retention_days'       => (int) ($maintain['log_retention_days'] ?? 0),
            'log_cleanup_registered'   => isset($commands['log:cleanup']),
            'richeditor_enabled'       => is_file(App::getRootPath() . 'resources/admin/src/components/RichTextEditor.vue'),
            'upload_directory_writable' => $writable,
        ];
    }
}
