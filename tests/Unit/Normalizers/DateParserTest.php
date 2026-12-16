<?php

declare(strict_types=1);

namespace Tests\Unit\Normalizers;

use App\Normalizers\DateParser;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DateParserTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, int}>
     */
    public static function validDates(): array
    {
        return [
            '2025-05-28' => ['2025-05-28', '2025-05-28'],
            '2025/07/05' => ['2025/07/05', '2025-07-05'],
            '2025.07.26' => ['2025.07.26', '2025-07-26'],
            '02-07-2025' => ['02-07-2025', '2025-07-02'],
            '20/07/2025' => ['20/07/2025', '2025-07-20'],
            '26.07.2025' => ['26.07.2025', '2025-07-26'],
            '7 jul 2025' => ['7 jul 2025', '2025-07-07'],
            '14 september 2025' => ['14 september 2025', '2025-09-14'],
            '10 mei 2025' => ['10 mei 2025', '2025-05-10'],
            ' 2025-05-28' => [' 2025-05-28', '2025-05-28'],

        ];
    }

    #[DataProvider('validDates')]
    public function test_it_converts_to_date(string $value, string $expected): void
    {
        $parser = new DateParser;
        echo $parser->parse($value)->format('Y-m-d').PHP_EOL;
        $this->assertSame($expected, $parser->parse($value)->format('Y-m-d'));
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function invalidDates(): array
    {
        return [
            'empty' => ['', null],
            'gisteren' => ['gisteren', null],
            '31-02-2025' => ['31-02-2025', null],
            '2025-13-01' => ['2025-13-01', null],
            '07/2025' => ['07/2025', null],
            '27 asd 2025' => ['27 asd 2025', null],
        ];
    }

    #[DataProvider('invalidDates')]
    public function test_it_rejects_invalid_inputs(string $value, ?string $expected): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DateParser)->parse($value);
    }
}
