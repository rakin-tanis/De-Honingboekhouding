<?php

declare(strict_types=1);

namespace App\Utils;

final class Utils
{

    public static function normalizeStr(string $alias): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($alias)));
    }
}
