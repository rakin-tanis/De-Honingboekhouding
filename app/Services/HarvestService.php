<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use App\Normalizers\WeightParser;
use App\Normalizers\DateParser;
use App\Services\ApiaryAliasService;
use App\Dto\HarvestDto;
use App\Utils\Utils;
use Generator;
use App\Dto\CsvTemplateDto;

final class HarvestService
{

  public function __construct(
    private WeightParser $weightParser,
    private DateParser $dateParser,
    private ApiaryAliasService $apiaryAliasService,
    private TemplateService $templateService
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

  /**
   * @param Generator<int, array<string, string>> $content
   * @param CsvTemplateDto csvTemplateDto
   * @param string fileName
   * 
   * @return array
   */
  public function import(Generator $content, CsvTemplateDto $template, string $fileName): array
  {
    $ok = 0;
    $inserted = 0;
    $rejected = 0;
    $errors = [];
    $data = [];
    $buffer = [];

    foreach ($content as $line => $row) {
      $mappedRow = $this->templateService->map($template, $row);

      try {
        $harvestDto = $this->normalize($mappedRow);
        $ok++;
      } catch (InvalidArgumentException $e) {
        $rejected++;

        $errors[] = [
          'line' => $line - 1,
          'msg' => $e->getMessage(),
        ];

        continue;
      }

      $data[] = $harvestDto->toArray();

      $buffer[] = [
        'date'            => $harvestDto->date->format('Y-m-d'),
        'member'          => $harvestDto->member,
        'apiary_id'       => $harvestDto->apiary->id,
        'colony'          => $harvestDto->colony,
        'weight_in_grams' => $harvestDto->weightInGrams,
        'nectar'          => $harvestDto->nectar,
        'notes'           => $harvestDto->notes,
        'quality'         => $harvestDto->quality,
        'source_file'     => $fileName,
      ];

      if (count($buffer) >= 500) {
        $inserted += DB::table('harvests')->insertOrIgnore($buffer);
        $buffer = [];
      }
    }

    if (!empty($buffer)) {
      $inserted += DB::table('harvests')->insertOrIgnore($buffer);
    }

    return [
      'data' => $data,
      'total' => $ok + $rejected,
      'ok' => $ok,
      'inserted' => $inserted,
      'ignored' => $ok - $inserted,
      'rejected' => $rejected,
      'errors' => $errors,
    ];
  }
}
