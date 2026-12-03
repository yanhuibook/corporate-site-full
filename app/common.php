<?php
declare(strict_types=1);

/**
 * 全局辅助函数。
 *
 * 约束（保持极简，别把这里变成工具箱）：
 *   1. 只放与业务无关的通用函数：时间、字符串、数组
 *   2. 业务相关的一律放 app/service/ 或对应领域的类
 *   3. 函数名必须 if (!function_exists()) 保护，避免与框架/扩展冲突
 *
 * 加载方式：ThinkPHP 8 的 App::load() 会自动 include app/common.php，
 * 新增函数后无需 composer dump-autoload 即可直接调用。
 */

if (!function_exists('now')) {
    /**
     * 当前时间字符串。
     *
     * @param int|null $timestamp 指定时刻；不传则取当前时间
     */
    function now(?int $timestamp = null): string
    {
        return date('Y-m-d H:i:s', $timestamp ?? time());
    }
}

if (!function_exists('is_blank')) {
    /**
     * 是否为「空白」：null、空串、纯空白串。
     *
     * 注意 0 与 '0' 不算空白（与 empty() 的区别）。
     *
     * @param mixed $value
     */
    function is_blank($value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}

if (!function_exists('format_date')) {
    /**
     * 安全格式化可空日期：null/空串返回空串，非法日期不进 strtotime(null) 的 PHP 8.2 警告。
     *
     * @param mixed $value 日期字符串或时间戳
     */
    function format_date($value, string $format = 'Y-m-d'): string
    {
        if (is_blank($value)) {
            return '';
        }
        $timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);

        return $timestamp === false ? '' : date($format, $timestamp);
    }
}
