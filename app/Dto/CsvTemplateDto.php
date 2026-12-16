<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class CsvTemplateDto
{
    /**
     * @param  array<string, string>  $columns  canonical field => column name in file
     */
    public function __construct(
        public string $name,
        public array $columns,
        public ?string $defaultUnit,
    ) {}
}
