<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\CsvTemplateDto;
use App\Models\CsvTemplateMapping;

class TemplateService
{

    /**
     * @param list<string> $headers
     * @return CsvTemplateDto
     */
    public function detectTemplate(array $headers): ?CsvTemplateDto
    {
        $signature = $this->generateSignature($headers);
        return CsvTemplateMapping::where('signature', $signature)->first()?->toTemplate();
    }

    /**
     * @param list<string> $headers
     * @return string
     */
    public function generateSignature(array $headers): string
    {
        $lowerCaseHeaders = array_map('mb_strtolower', $headers);
        sort($lowerCaseHeaders);
        return hash('sha256', json_encode($lowerCaseHeaders, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  CsvTemplateDto $csvTemplateDto
     * @param  array<string, string> $row   [column name in file => value]
     * @return array<string, string>        [canonical field => value]
     */
    public function map(CsvTemplateDto $csvTemplateDto, array $row): array
    {
        $mapped = [];

        foreach ($csvTemplateDto->columns as $templateColumnKey => $templateColumnValue) {
            $mapped[$templateColumnKey] = $row[$templateColumnValue] ?? null;
        }

        if (!array_key_exists('unit', $mapped) || $mapped['unit'] === null) {
            $mapped['unit'] = $csvTemplateDto->defaultUnit;
        }

        return $mapped;
    }
}
