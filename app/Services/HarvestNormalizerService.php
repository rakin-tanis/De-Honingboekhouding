<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use App\Normalizers\WeightParser;
use App\Normalizers\DateParser;
use App\Services\ApiaryAliasService;
use App\Dto\HarvestDto;
use App\Utils\Utils;

final class HarvestNormalizerService
{

  public function __construct(
    private WeightParser $weightParser,
    private DateParser $dateParser,
    private ApiaryAliasService $apiaryAliasService
  ) {}

  public function normalize(array $row): HarvestDto
  {
    $date = $this->dateParser->parse($row['date']);
    $member = Utils::normalizeStr($row['member']);
    $apiary = $this->apiaryAliasService->resolveApiary($row['apiary']);
    $colony = trim($row['colony']);
    try {
      $weightInGrams = $this->weightParser->parse($row['weight'], $row['unit']);
    } catch (InvalidArgumentException $e) {
      throw new InvalidArgumentException($e->getMessage(), previous: $e);
    }
    $nectar = isset($row['nectar']) ? Utils::normalizeStr($row['nectar']) : null;
    $quality = isset($row['quality']) ? Utils::normalizeStr($row['quality']) : null;
    $notes = isset($row['notes']) ? Utils::normalizeStr($row['notes']) : null;

    return new HarvestDto(
      date: $date,
      member: $member,
      apiary: $apiary,
      colony: $colony,
      weightInGrams: $weightInGrams,
      nectar: $nectar,
      quality: $quality,
      notes: $notes
    );
  }
}
