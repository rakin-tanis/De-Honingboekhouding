<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\CsvTemplate;
use App\Models\CsvTemplateMapping;

class TemplateService
{

    /**
     * @param list<string> $headers
     */
    public function detectTemplate(array $headers): ?CsvTemplate
    {
        $signature = $this->generateSignature($headers);
        return CsvTemplateMapping::where('signature', $signature)->first()?->toTemplate();
    }

    public function generateSignature(array $headers): string
    {
        $lowerCaseHeaders = array_map('mb_strtolower', $headers);
        sort($lowerCaseHeaders);
        return hash('sha256', json_encode($lowerCaseHeaders, JSON_THROW_ON_ERROR));
    }
}
