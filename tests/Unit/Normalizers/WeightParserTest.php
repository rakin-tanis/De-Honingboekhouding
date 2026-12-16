<?php

declare(strict_types=1);

namespace Tests\Unit\Normalizers;

use App\Normalizers\WeightParser;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WeightParserTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, int}>
     */
    public static function validWeights(): array
    {
        return [
            'kg with dot' => ['21.9', null, 21900],
            'kg whole number' => ['16', null, 16000],
            'gram via unit column' => ['19509', 'gram', 19509],
            'kg via unit column' => ['11.0', 'kg', 11000],
            'gram suffix no space' => ['217000g', null, 217000],
            'gram suffix with space' => ['605 g', null, 605],
            'kg suffix' => ['13 kg', null, 13000],
            'decimal comma' => ['14,4', null, 14400],
            'surrounding whitespace' => ['  7 kg', null, 7000],
            'uppercase unit' => ['13 KG', null, 13000],
            'inner unit has priority' => ['500g', 'kg', 500],
        ];
    }

    #[DataProvider('validWeights')]
    public function test_it_converts_to_grams(string $value, ?string $unit, int $expected): void
    {
        $parser = new WeightParser;
        $this->assertSame($expected, $parser->parse($value, $unit));
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function invalidWeights(): array
    {
        return [
            'empty' => ['', null],
            'text' => ['abc', null],
            'negative' => ['-5', null],
            'unknown suffix' => ['12 lb', null],
            'unknown unit' => ['12', 'pound'],
            'two decimals' => ['1.2.3', null],
            'dot' => ['.', null],
            '0kg' => ['0', null],
        ];
    }

    #[DataProvider('invalidWeights')]
    public function test_it_rejects_invalid_inputs(string $value, ?string $unit): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WeightParser)->parse($value, $unit);
    }
}
