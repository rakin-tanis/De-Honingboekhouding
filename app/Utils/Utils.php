<?php

declare(strict_types=1);

namespace App\Utils;

final class Utils
{
    public static function normalizeStr(string $alias): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim($alias)));
    }

    public static function formatName(string $name): string
    {
        $lowercaseWords = ['de', 'van', 'der', 'den', 'ter', 'te', 'het', 'ten', 'op'];

        return collect(explode(' ', mb_strtolower(trim($name))))
            ->map(
                fn (string $word, int $index) => $index === 0 || ! in_array($word, $lowercaseWords, true)
                    ? mb_convert_case($word, MB_CASE_TITLE, 'UTF-8')
                    : $word
            )
            ->implode(' ');
    }

    public static function capitalize(string $word)
    {
        return mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
    }

    public static function convertKg(int $gram)
    {
        return number_format($gram / 1000, 3, ',', '');
    }
}
