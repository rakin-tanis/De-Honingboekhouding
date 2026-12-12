<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class CsvTemplate
{
    /**
     * @param array<string, string> $columns  canonical field => column name in file
     */
    public function __construct(
        public string $name,
        public array $columns,
        public ?string $defaultUnit,
    ) {}

    /**
     * @param  array<string, string> $row  [column name in file => value]
     * @return array<string, ?string>      [canonical field => value]
     */
    public function map(array $row): array
    {
        $mapped = [];

        foreach ($this->columns as $templateColumnKey => $templateColumnValue) {
            $mapped[$templateColumnKey] = $row[$templateColumnValue] ?? null;
        }

        if (!array_key_exists('unit', $mapped) || !$mapped['unit'] === null) {
            $mapped['unit'] = $this->defaultUnit;
        }

        return $mapped;
    }
}
