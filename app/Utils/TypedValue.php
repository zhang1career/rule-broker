<?php

namespace App\Utils;

class TypedValue
{
    const TYPE_BOOLEAN = 'BOOLEAN';
    const TYPE_INTEGER = 'INTEGER';
    const TYPE_DECIMAL = 'DECIMAL';
    const TYPE_STRING = 'STRING';
    const TYPE_OBJECT = 'OBJECT';

    /**
     * 检测值的类型
     *
     * @param mixed $value
     * @return string
     */
    public static function detectValueType(mixed $value): string
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return self::TYPE_INTEGER;
        }

        if (is_float($value) || (is_string($value) && is_numeric($value) && str_contains($value, '.'))) {
            return self::TYPE_DECIMAL;
        }

        // 默认返回 STRING
        return self::TYPE_STRING;
    }

    /**
     * 转换值的类型
     *
     * @param mixed $value
     * @param string $type
     * @return int|float
     */
    public static function convertValue(mixed $value, string $type): float|int
    {
        if ($type === self::TYPE_INTEGER) {
            return (int)$value;
        }
        return (float)$value;
    }
}
