<?php

namespace App\Import;

final class HeaderSignatureGenerator
{

  public function fromHeaders(array $headers): string
  {
    sort($headers);
    $headers = array_map('strtolower', $headers);
    return json_encode($headers, JSON_THROW_ON_ERROR);
  }
}
