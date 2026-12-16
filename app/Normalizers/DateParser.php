<?php

declare(strict_types=1);

namespace App\Normalizers;

use DateTimeImmutable;
use InvalidArgumentException;

final class DateParser
{
    private const MONTHS = [
        'jan' => 1,
        'januari' => 1,
        'feb' => 2,
        'februari' => 2,
        'mrt' => 3,
        'maart' => 3,
        'apr' => 4,
        'april' => 4,
        'mei' => 5,
        'jun' => 6,
        'juni' => 6,
        'jul' => 7,
        'juli' => 7,
        'aug' => 8,
        'augustus' => 8,
        'sep' => 9,
        'sept' => 9,
        'september' => 9,
        'okt' => 10,
        'oktober' => 10,
        'nov' => 11,
        'november' => 11,
        'dec' => 12,
        'december' => 12,
    ];

    private const PATTERN1 = '/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/';   // 2025-05-28 | 2025/07/05 | 2025.07.05

    private const PATTERN2 = '/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/';   // 02-07-2025 | 20/07/2025 | 6.07.2025

    private const PATTERN3 = '/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/i';      // 7 jul 2025 | 14 september 2025 | 10 mei 2025

    public function parse(string $value): DateTimeImmutable
    {
        $value = mb_strtolower(trim($value));

        if ($value === '') {
            throw new InvalidArgumentException('Date value cannot be empty.');
        }

        if (preg_match(self::PATTERN1, $value, $matches)) {
            $year = $matches[1];
            $month = $matches[2];
            $day = $matches[3];

            if (! checkdate((int) $month, (int) $day, (int) $year)) {
                throw new InvalidArgumentException('Invalid date');
            }

            return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
        }

        if (preg_match(self::PATTERN2, $value, $matches)) {
            $year = $matches[3];
            $month = $matches[2];
            $day = $matches[1];

            if (! checkdate((int) $month, (int) $day, (int) $year)) {
                throw new InvalidArgumentException('Invalid date');
            }

            return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
        }

        if (preg_match(self::PATTERN3, $value, $matches)) {
            $day = $matches[1];
            $monthName = $matches[2];
            $year = $matches[3];

            if (! isset(self::MONTHS[$monthName])) {
                throw new InvalidArgumentException("Unknown month: '{$monthName}'");
            }
            $month = self::MONTHS[$monthName];

            if (! checkdate((int) $month, (int) $day, (int) $year)) {
                throw new InvalidArgumentException('Invalid date');
            }

            return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
        }

        throw new InvalidArgumentException('Invalid date input');
    }
}
