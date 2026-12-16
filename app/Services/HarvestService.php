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
use App\Dto\ErrorDetailDto;
use RuntimeException;

final class HarvestService
{

    /** @var array<string, array<int, array{file: string, line: int}>> */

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
    public function import(Generator $content, CsvTemplateDto $template, string $fileName, array &$seen): array
    {
        $total = 0;
        $errors = [];
        $totalInserted = 0;
        $buffer = [];
        $bufferLines = [];

        foreach ($content as $line => $row) {
            $total++;
            $mappedRow = $this->templateService->map($template, $row);

            try {
                $harvestDto = $this->normalize($mappedRow);
            } catch (InvalidArgumentException $e) {
                $errors[] = new ErrorDetailDto($fileName, $line, $e->getMessage());

                continue;
            }

            $signature = $harvestDto->getSignature();

            if (isset($seen[$signature])) {
                $errors[] = new ErrorDetailDto($fileName, $line, "Duplicate of {$seen[$signature]['file']}:{$seen[$signature]['line']}");
                continue;
            }
            $seen[$signature] = ['file' => $fileName, 'line' => $line];


            $bufferLines[$signature] = $line;
            $buffer[$signature] = [
                'date'            => $harvestDto->date->format('Y-m-d'),
                'member'          => $harvestDto->member,
                'apiary_id'       => $harvestDto->apiary->id,
                'colony'          => $harvestDto->colony,
                'weight_in_grams' => $harvestDto->weightInGrams,
                'nectar'          => $harvestDto->nectar,
                'notes'           => $harvestDto->notes,
                'quality'         => $harvestDto->quality,
                'source_file'     => $fileName,
                'signature'       => $signature,
            ];

            if (count($buffer) >= 500) {
                [$inserted, $dbDuplicates] = $this->save($buffer, $bufferLines, $fileName);
                $totalInserted += $inserted;
                $errors = [...$errors, ...$dbDuplicates];
                $buffer = [];
            }
        }

        if (!empty($buffer)) {
            [$inserted, $dbDuplicates] = $this->save($buffer, $bufferLines, $fileName);
            $totalInserted += $inserted;
            $errors = [...$errors, ...$dbDuplicates];
            $buffer = [];
        }

        return [
            'total' => $total,
            'inserted' => $totalInserted,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $buffer
     * @param array<string, int> $bufferLines
     * 
     * @return array<int, array<ErrorDetailDto>>
     */
    private function save(array $buffer, array $bufferLines, string $fileName): array
    {
        $duplicates = [];
        $existing = DB::table('harvests')
            ->whereIn('signature', array_keys($buffer))
            ->pluck('signature');

        foreach ($existing as $signature) {
            $duplicates[] = new ErrorDetailDto($fileName, $bufferLines[$signature], 'Already in database');
            unset($buffer[$signature]);
        }

        $expected = count($buffer);
        $inserted = DB::table('harvests')->insertOrIgnore(array_values($buffer));

        if ($inserted !== $expected) {
            throw new RuntimeException("Expected {$expected} inserts, got {$inserted}.");
        }

        return [$inserted, $duplicates];
    }
}
