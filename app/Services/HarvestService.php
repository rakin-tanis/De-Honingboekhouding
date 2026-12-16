<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\CsvTemplateDto;
use App\Dto\ErrorDetailDto;
use App\Dto\HarvestDto;
use App\Normalizers\DateParser;
use App\Normalizers\WeightParser;
use App\Utils\Utils;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;
use RuntimeException;

final class HarvestService
{
    public function __construct(
        private WeightParser $weightParser,
        private DateParser $dateParser,
        private ApiaryService $apiaryService,
        private TemplateService $templateService,
        private MemberService $memberService
    ) {}

    public function normalize(array $row): HarvestDto
    {
        foreach (['date', 'member', 'apiary', 'colony', 'weight'] as $field) {
            if (($row[$field] ?? '') === '') {
                throw new InvalidArgumentException("Missing required field: {$field}");
            }
        }

        try {
            $date = $this->dateParser->parse($row['date']);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException("date: {$e->getMessage()}", previous: $e);
        }
        try {
            $weightInGrams = $this->weightParser->parse($row['weight'], $row['unit']);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException("weight: {$e->getMessage()}", previous: $e);
        }
        $colony = trim($row['colony']);
        $apiary = $this->apiaryService->resolveApiary($row['apiary']);
        $member = Utils::cleanStr($row['member']);
        $nectar = isset($row['nectar']) ? Utils::cleanStr($row['nectar']) : null;
        $quality = isset($row['quality']) ? Utils::cleanStr($row['quality']) : null;
        $notes = isset($row['notes']) ? Utils::cleanStr($row['notes']) : null;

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
     * @param  Generator<int, array<string, string>>  $content
     * @param  array<string, array{file: string, line: int}>  &$seen
     * @return array{total: int, inserted: int, errors: array<ErrorDetailDto>}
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
                'date' => $harvestDto->date->format('Y-m-d'),
                'member_id' => $this->memberService->idFor($harvestDto->member),
                'apiary_id' => $harvestDto->apiary->id,
                'colony' => $harvestDto->colony,
                'weight_in_grams' => $harvestDto->weightInGrams,
                'nectar' => $harvestDto->nectar,
                'notes' => $harvestDto->notes,
                'quality' => $harvestDto->quality,
                'source_file' => $fileName,
                'signature' => $signature,
            ];

            if (count($buffer) >= 500) {
                [$inserted, $dbDuplicates] = $this->save($buffer, $bufferLines, $fileName);
                $totalInserted += $inserted;
                $errors = [...$errors, ...$dbDuplicates];
                $buffer = [];
                $bufferLines = [];
            }
        }

        if (! empty($buffer)) {
            [$inserted, $dbDuplicates] = $this->save($buffer, $bufferLines, $fileName);
            $totalInserted += $inserted;
            $errors = [...$errors, ...$dbDuplicates];
            $buffer = [];
            $bufferLines = [];
        }

        return [
            'total' => $total,
            'inserted' => $totalInserted,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $buffer
     * @param  array<string, int>  $bufferLines
     * @return array{0: int, 1: array<ErrorDetailDto>}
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

    /**
     * @return LazyCollection<int, \stdClass>
     */
    public function export(): LazyCollection
    {
        return DB::table('harvests')
            ->join('apiaries', 'apiaries.id', '=', 'harvests.apiary_id')
            ->join('members', 'members.id', '=', 'harvests.member_id')
            ->select(
                'harvests.date',
                'members.name as member',
                'apiaries.name as apiary',
                'harvests.colony',
                'harvests.weight_in_grams',
                'harvests.nectar',
                'harvests.quality',
                'harvests.notes'
            )
            ->orderBy('harvests.date')
            ->orderBy('apiaries.name')
            ->orderBy('members.name')
            ->orderBy('harvests.colony')
            ->orderBy('harvests.id')
            ->lazy(1000);
    }
}
