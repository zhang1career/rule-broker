<?php

namespace App\Utils;

use Paganini\Exceptions\IllegalArgumentException;

class ParamUtil
{

    /**
     * @param mixed $val
     * @return int
     * @throws IllegalArgumentException
     */
    public static function getIntValue(mixed $val): int
    {
        if (!is_numeric($val)) {
            throw new IllegalArgumentException('Invalid userId: must be a number');
        }
        return (int)$val;
    }
}
