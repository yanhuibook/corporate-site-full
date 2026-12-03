<?php
declare(strict_types=1);

namespace app\validate;

use app\exception\ApiException;

abstract class BaseValidate
{
    protected function fail(string $message): void
    {
        throw new ApiException(422, $message, 422);
    }

    protected function text($value): string
    {
        if (is_array($value) || is_object($value)) {
            return '';
        }
        return trim((string) $value);
    }

    protected function intValue($value): int
    {
        if (is_array($value) || is_object($value)) {
            return 0;
        }
        return (int) $value;
    }

    protected function floatValue($value): float
    {
        if (is_array($value) || is_object($value)) {
            return 0.0;
        }
        return (float) $value;
    }

    protected function requireText($value, string $message): string
    {
        $text = $this->text($value);
        if ($text === '') {
            $this->fail($message);
        }
        return $text;
    }

    protected function requireInList(string $value, array $allowed, string $message): string
    {
        if (!in_array($value, $allowed, true)) {
            $this->fail($message);
        }
        return $value;
    }

    protected function requireNonNegativeInt($value, string $message): int
    {
        $int = $this->intValue($value);
        if ($int < 0) {
            $this->fail($message);
        }
        return $int;
    }

    protected function requireNonNegativeFloat($value, string $message): float
    {
        $float = $this->floatValue($value);
        if ($float < 0) {
            $this->fail($message);
        }
        return $float;
    }

    /** 通用校验入口：控制器统一调用 (new XxxValidate())->goCheck($data)。 */
    public function goCheck(array $data): void
    {
        $rules = property_exists($this, 'rule') && is_array($this->rule) ? $this->rule : [];
        $messages = property_exists($this, 'message') && is_array($this->message) ? $this->message : [];

        foreach ($rules as $field => $definition) {
            $value = $data[$field] ?? null;
            foreach (explode('|', (string) $definition) as $rule) {
                $key = $field . '.' . $rule;
                $message = $messages[$key] ?? $messages[$field] ?? $field . ' 校验失败';
                if ($rule === 'require') {
                    if (is_array($value) || is_object($value) || trim((string) $value) === '') {
                        $this->fail($message);
                    }
                } elseif (str_starts_with($rule, 'max:')) {
                    if (mb_strlen((string) $value) > (int) substr($rule, 4)) {
                        $this->fail($message);
                    }
                } elseif ($rule === 'number') {
                    if ($value !== null && $value !== '' && !is_numeric($value)) {
                        $this->fail($message);
                    }
                } elseif (str_starts_with($rule, 'in:')) {
                    if (!in_array((string) $value, explode(',', substr($rule, 3)), true)) {
                        $this->fail($message);
                    }
                }
            }
        }
    }
}
