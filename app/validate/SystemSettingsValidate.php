<?php
declare(strict_types=1);

namespace app\validate;

use app\service\SystemSettingsService;

class SystemSettingsValidate extends BaseValidate
{
    public function forSave(array $input): array
    {
        $globalInput = is_array($input['global'] ?? null) ? $input['global'] : [];
        $maxFileMb = $this->boundInt($globalInput['max_file_size_mb'] ?? 100, 1, 1024, '全局单文件上限需在 1-1024MB 之间');

        $global = [
            'enabled' => $this->boolValue($globalInput['enabled'] ?? true),
            'max_file_size_mb' => $maxFileMb,
            'max_files' => $this->boundInt($globalInput['max_files'] ?? 5, 1, 20, '单次上传数量需在 1-20 之间'),
            'hash_dedupe' => $this->boolValue($globalInput['hash_dedupe'] ?? true),
        ];

        $categories = [];
        $categoriesInput = is_array($input['categories'] ?? null) ? $input['categories'] : [];
        foreach (SystemSettingsService::CATEGORY_META as $value => $meta) {
            $item = is_array($categoriesInput[$value] ?? null) ? $categoriesInput[$value] : [];
            $formatsInput = is_array($item['formats'] ?? null) ? $item['formats'] : $meta['formats'];
            $formats = [];
            foreach ($formatsInput as $format) {
                $format = strtolower(trim((string) $format));
                if (in_array($format, $meta['formats'], true) && !in_array($format, $formats, true)) {
                    $formats[] = $format;
                }
            }
            if (empty($formats)) {
                $this->fail($meta['label'] . '至少保留一种允许格式');
            }

            $maxMb = $this->boundInt($item['max_size_mb'] ?? $meta['max_size_mb'], 1, $maxFileMb, $meta['label'] . '单文件大小不能超过全局上限');
            $categories[$value] = [
                'enabled' => $this->boolValue($item['enabled'] ?? true),
                'formats' => $formats,
                'max_size_mb' => $maxMb,
            ];
        }

        $maintenanceInput = is_array($input['maintenance'] ?? null) ? $input['maintenance'] : [];
        $maintenance = [
            'log_retention_days' => $this->boundInt($maintenanceInput['log_retention_days'] ?? 180, 1, 3650, '日志保留天数需在 1-3650 之间'),
            'log_settings_changes' => $this->boolValue($maintenanceInput['log_settings_changes'] ?? true),
        ];

        return [
            SystemSettingsService::KEY_UPLOAD_GLOBAL => $global,
            SystemSettingsService::KEY_UPLOAD_CATEGORIES => $categories,
            SystemSettingsService::KEY_MAINTENANCE => $maintenance,
        ];
    }

    private function boolValue($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    private function boundInt($value, int $min, int $max, string $message): int
    {
        $int = $this->intValue($value);
        if ($int < $min || $int > $max) {
            $this->fail($message);
        }
        return $int;
    }
}
