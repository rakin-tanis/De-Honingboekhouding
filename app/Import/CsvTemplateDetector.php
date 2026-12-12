<?php

declare(strict_types=1);

namespace App\Import;

use App\Import\CsvTemplate;
use App\Import\HeaderSignatureGenerator;
use App\Models\CsvMapping;

final class CsvTemplateDetector
{

  public function __construct(private HeaderSignatureGenerator $signatureGenerator) {}

  /**
   * @param list<string> $headers
   */
  public function detect(array $headers): ?CsvTemplate
  {
    $signature = $this->signatureGenerator->fromHeaders($headers);
    return CsvMapping::where('signature', $signature)->first()?->toTemplate();
  }
}
