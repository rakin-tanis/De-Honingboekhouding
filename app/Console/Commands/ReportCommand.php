<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ReportService;
use App\Utils\Utils;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('honey:report {--year= : Year for top colonies and missing members (default: latest year in data)}')]
#[Description('Reports the total annual yield per apiary; the top 5 highest-performing colonies for a selected year; members who have not yet submitted any data this season.')]
class ReportCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReportService $reportService): int
    {
        $option = $this->option('year');

        if ($option === null) {
            $latest = $reportService->latestYear();
            if ($latest === null) {
                $this->error('Er zijn geen gegevens. Importeer eerst een CSV-bestand..');

                return Command::FAILURE;
            }
            $year = $latest;
        } else {
            if (! ctype_digit($option) || strlen($option) !== 4) {
                $this->error('Voer een geldig jaartal in (bijv. 2025).');

                return Command::FAILURE;
            }
            $year = (int) $option;
        }

        $totalHarvestWeightPerApiaryPerYear = collect($reportService->getTotalHarvestWeightPerApiaryPerYear($year))
            ->map(
                fn ($record) => [
                    ...collect($record)->except('total_grams')->all(),
                    'total_weight_in_kg' => Utils::convertKg($record['total_grams']),
                ]
            )
            ->all();
        $this->info('De totale opbrengst per bijenstand van 2025');
        $this->table(['Jaar', 'Bijenstand', 'Gewicht(kg)'], $totalHarvestWeightPerApiaryPerYear);

        $this->newLine();

        $topColonies = collect($reportService->getTopColonies($year))
            ->map(
                fn ($record) => [
                    ...collect($record)->except('total_grams')->all(),
                    'total_weight_in_kg' => Utils::convertKg($record['total_grams']),
                ]
            )
            ->all();
        $this->info("De top 5 best presterende volken van {$year}");
        $this->table(['Member', 'Volk', 'Aantal Oogsten', 'Gewicht(kg)'], $topColonies);

        $this->newLine();

        $membersWithoutHarvests = collect($reportService->getMembersWithoutHarvests($year))
            ->map(fn ($record) => [$record])
            ->all();
        $count = count($membersWithoutHarvests);
        $this->info('Leden die dit seizoen nog niets hebben aangeleverd');
        if ($count > 0) {
            $this->table(["Member ({$count} personen)"], $membersWithoutHarvests);
        } else {
            $this->info("\t-Alle leden hebben dit seizoen aangeleverd.");
        }

        return Command::SUCCESS;
    }
}
