<?php

declare(strict_types=1);

namespace App\Utils;

final class Utils
{
    public static function normalizeStr(string $alias): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($alias)));
    }

    public static function cleanStr(string $str): string
    {
        return preg_replace('/\s+/', ' ', trim($str));
    }

    public static function convertKg(int $gram): string
    {
        return number_format($gram / 1000, 3, '.', '');
    }
}
