<?php

declare(strict_types=1);

namespace App\Normalizers;

use InvalidArgumentException;

final class WeightParser
{
    public function parse(string $value, ?string $unit = null): int
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException('Weight value cannot be empty.');
        }

        // Handle decimal comma
        $value = str_replace(',', '.', $value);

        // Extract unit from value if present
        if (preg_match('/^([\d.]+)\s*(gram|g|kg)?$/i', $value, $matches)) {
            if (count(explode('.', $matches[1])) > 2) {
                throw new InvalidArgumentException('Invalid weight format, too many decimal points: '.$value);
            }

            $numericValue = (float) $matches[1];
            $unitFromValue = isset($matches[2]) ? strtolower($matches[2]) : null;
        } else {
            throw new InvalidArgumentException('Invalid weight format: '.$value);
        }

        // Determine the unit to use
        $unitToUse = $unitFromValue ?? $unit;

        if ($unitToUse === 'g' || $unitToUse === 'gram') {
            $grams = (int) round($numericValue);
        } elseif ($unitToUse === 'kg') {
            $grams = (int) round($numericValue * 1000);
        } elseif ($unitToUse === null) {
            // If no unit is provided, assume kg
            $grams = (int) round($numericValue * 1000);
        } else {
            throw new InvalidArgumentException('Unknown weight unit: '.$value);
        }

        if ($grams <= 0) {
            throw new InvalidArgumentException("Weight must be greater than zero: {$value}");
        }

        return $grams;
    }
}
